<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Seller;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SellerEarningController extends Controller
{
    protected function getSeller(): ?Seller
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (!$user) {
            return null;
        }
        return $user->seller ?: ($user->isSuperAdmin() ? Seller::first() : null);
    }

    protected function ensurePayoutTableExists(): void
    {
        if (!Schema::hasTable('seller_payout_requests')) {
            Schema::create('seller_payout_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('seller_id')->index();
                $table->string('reference_code', 40)->unique();
                $table->decimal('amount', 12, 2);
                $table->string('payout_method', 50)->default('Bank Transfer');
                $table->string('account_details', 255)->nullable();
                $table->string('status', 40)->default('Pending');
                $table->text('notes')->nullable();
                $table->timestamp('requested_at')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('seller_payout_settings')) {
            Schema::create('seller_payout_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('seller_id')->unique();
                $table->string('preferred_method', 50)->default('Bank Transfer');
                $table->string('account_holder', 120)->nullable();
                $table->string('upi_id', 120)->nullable();
                $table->string('bank_name', 120)->nullable();
                $table->string('account_number', 60)->nullable();
                $table->string('ifsc_code', 20)->nullable();
                $table->timestamps();
            });
        }
    }

    protected function getPayoutSettings(Seller $seller): array
    {
        $defaults = [
            'preferred_method' => 'Bank Transfer',
            'account_holder'   => Auth::user()->name,
            'upi_id'           => '',
            'bank_name'        => '',
            'account_number'   => '',
            'ifsc_code'        => '',
        ];

        try {
            if (!Schema::hasTable('seller_payout_settings')) {
                return $defaults;
            }

            $row = DB::table('seller_payout_settings')->where('seller_id', $seller->id)->first();
            if (!$row) {
                return $defaults;
            }

            return array_merge($defaults, [
                'preferred_method' => $row->preferred_method ?: $defaults['preferred_method'],
                'account_holder'   => $row->account_holder ?? $defaults['account_holder'],
                'upi_id'           => $row->upi_id ?? '',
                'bank_name'        => $row->bank_name ?? '',
                'account_number'   => $row->account_number ?? '',
                'ifsc_code'        => $row->ifsc_code ?? '',
            ]);
        } catch (\Throwable $e) {
            return $defaults;
        }
    }

    public function index(Request $request): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $this->ensurePayoutTableExists();
        $settings = $this->getPayoutSettings($seller);

        $orders = Order::where('seller_id', $seller->id)
            ->where('status', '!=', 'cancelled')
            ->latest('placed_at')
            ->latest('id')
            ->get();

        $payoutRequests = DB::table('seller_payout_requests')
            ->where('seller_id', $seller->id)
            ->orderByDesc('id')
            ->get();

        $grossRevenue = (float) $orders->sum('amount');
        $platformFee = round($grossRevenue * 0.15, 2);
        $netEarnings = round($grossRevenue * 0.85, 2);
        $totalWithdrawnOrPending = (float) $payoutRequests->whereIn('status', ['Pending', 'Processing', 'Paid'])->sum('amount');
        $paidPayouts = (float) $payoutRequests->where('status', 'Paid')->sum('amount');
        $availableBalance = max(0, round($netEarnings - $totalWithdrawnOrPending, 2));

        $kpis = [
            'gross_revenue'      => $grossRevenue,
            'net_earnings'       => $netEarnings,
            'platform_fee'       => $platformFee,
            'available_balance'  => $availableBalance,
            'withdrawn_total'    => $totalWithdrawnOrPending,
            'paid_payouts'       => $paidPayouts,
            'orders_count'       => $orders->count(),
            'payouts_count'      => $payoutRequests->count(),
        ];

        $mapOrder = static function ($o): array {
            $gross = (float) $o->amount;
            return [
                'ref'      => $o->order_number,
                'customer' => $o->customer_name,
                'item'     => $o->item_title . ' (' . $o->order_type . ')',
                'gross'    => $gross,
                'fee'      => round($gross * 0.15, 2),
                'net'      => round($gross * 0.85, 2),
                'status'   => $o->status,
                'date'     => $o->placed_at ? $o->placed_at->format('d M Y') : '',
            ];
        };

        $mapPayout = static function ($p): array {
            return [
                'ref'      => $p->reference_code,
                'customer' => $p->payout_method,
                'item'     => $p->account_details ?: 'Configured payout account',
                'gross'    => (float) $p->amount,
                'fee'      => 0,
                'net'      => (float) $p->amount,
                'status'   => $p->status,
                'date'     => $p->requested_at ? date('d M Y', strtotime((string) $p->requested_at)) : '',
            ];
        };

        $kpiPopupsData = [
            'net_earnings'      => $orders->map($mapOrder)->values()->all(),
            'available_balance' => $orders->whereIn('status', ['completed', 'delivered'])->map($mapOrder)->values()->all(),
            'withdrawn'         => $payoutRequests->map($mapPayout)->values()->all(),
            'platform_fee'      => $orders->map($mapOrder)->values()->all(),
        ];

        return view('seller.earnings.index', compact(
            'seller',
            'orders',
            'payoutRequests',
            'settings',
            'kpis',
            'kpiPopupsData'
        ));
    }

    public function requestWithdrawal(Request $request): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        $this->ensurePayoutTableExists();

        $validated = $request->validate([
            'amount'          => ['required', 'numeric', 'min:100'],
            'payout_method'   => ['required', 'string', 'in:Bank Transfer,UPI,RazorpayX'],
            'account_details' => ['required', 'string', 'max:255'],
            'notes'           => ['nullable', 'string', 'max:500'],
        ]);

        $grossRevenue = (float) Order::where('seller_id', $seller->id)->where('status', '!=', 'cancelled')->sum('amount');
        $netEarnings = round($grossRevenue * 0.85, 2);
        $alreadyRequested = (float) DB::table('seller_payout_requests')
            ->where('seller_id', $seller->id)
            ->whereIn('status', ['Pending', 'Processing', 'Paid'])
            ->sum('amount');
        $available = max(0, round($netEarnings - $alreadyRequested, 2));

        if ((float) $validated['amount'] > $available) {
            return back()->withErrors(['amount' => 'Requested amount (₹' . number_format((float) $validated['amount'], 2) . ') exceeds available withdrawable balance (₹' . number_format($available, 2) . ').'])->withInput();
        }

        $ref = 'PAY-' . strtoupper(Str::random(7));
        DB::table('seller_payout_requests')->insert([
            'seller_id'       => $seller->id,
            'reference_code'  => $ref,
            'amount'          => round((float) $validated['amount'], 2),
            'payout_method'   => $validated['payout_method'],
            'account_details' => $validated['account_details'],
            'status'          => 'Pending',
            'notes'           => $validated['notes'] ?? null,
            'requested_at'    => now(),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        return redirect()->route('seller.earnings.index')
            ->with('success', "Payout request {$ref} for ₹" . number_format((float) $validated['amount'], 2) . " submitted successfully!");
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        $this->ensurePayoutTableExists();

        $validated = $request->validate([
            'preferred_method' => ['required', 'string', 'in:Bank Transfer,UPI,RazorpayX'],
            'account_holder'   => ['nullable', 'string', 'max:120'],
            'upi_id'           => ['nullable', 'string', 'max:120'],
            'bank_name'        => ['nullable', 'string', 'max:120'],
            'account_number'   => ['nullable', 'string', 'max:60'],
            'ifsc_code'        => ['nullable', 'string', 'max:20'],
        ]);

        DB::table('seller_payout_settings')->updateOrInsert(
            ['seller_id' => $seller->id],
            [
                'preferred_method' => $validated['preferred_method'],
                'account_holder'   => $validated['account_holder'] ?? null,
                'upi_id'           => $validated['upi_id'] ?? null,
                'bank_name'        => $validated['bank_name'] ?? null,
                'account_number'   => $validated['account_number'] ?? null,
                'ifsc_code'        => $validated['ifsc_code'] ?? null,
                'updated_at'       => now(),
                'created_at'       => now(),
            ]
        );

        return redirect()->route('seller.earnings.index')->with('success', 'Payout bank / UPI settings saved successfully!');
    }

    public function export(): StreamedResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        $orders = Order::where('seller_id', $seller->id)
            ->where('status', '!=', 'cancelled')
            ->latest('placed_at')
            ->get();

        return response()->stream(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order Number', 'Date', 'Customer', 'Item Title', 'Type', 'Gross Amount', 'Platform Fee (15%)', 'Net Seller Earnings (85%)', 'Status']);
            foreach ($orders as $o) {
                $gross = (float) $o->amount;
                fputcsv($out, [
                    $o->order_number,
                    $o->placed_at ? $o->placed_at->format('Y-m-d H:i') : '',
                    $o->customer_name,
                    $o->item_title,
                    $o->order_type,
                    number_format($gross, 2, '.', ''),
                    number_format($gross * 0.15, 2, '.', ''),
                    number_format($gross * 0.85, 2, '.', ''),
                    $o->status,
                ]);
            }
            fclose($out);
        }, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="seller_earnings_' . date('Y-m-d') . '.csv"',
        ]);
    }
}
