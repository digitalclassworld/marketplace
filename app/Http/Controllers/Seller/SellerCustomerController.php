<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Seller;
use App\Services\SellerLegacyDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SellerCustomerController extends Controller
{
    protected function getSeller(): ?Seller
    {
        return SellerLegacyDataService::resolveSellerForUser(Auth::user());
    }

    public function index(Request $request): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $search = trim((string) $request->query('search', ''));
        $sortBy = $request->query('sort', 'recent');

        $sellerIds = SellerLegacyDataService::relatedSellerIds($seller);
        $orders = SellerLegacyDataService::getUnifiedOrders($seller);
        $enrollments = SellerLegacyDataService::getSellerEnrollments($seller);

        $conversations = collect();
        if (Schema::hasTable('conversations')) {
            $demoEmails = [
                'rimsha.khan@gmail.com', 'amit.patel@gmail.com', 'neha.desai@gmail.com',
                'pooja.patel@gmail.com', 'vikas.mehta@eduhub.in', 'sneha.shah@gmail.com',
                'rahul.joshi@gmail.com', 'priya.singh@gmail.com', 'karan.mehta@studio.com',
                'sunita.sharma@gmail.com', 'rohit.verma@techsolutions.in', 'raj.malhotra@gmail.com',
            ];
            $conversations = Conversation::whereIn('seller_id', $sellerIds)
                ->whereNotIn('customer_email', $demoEmails)
                ->orderByDesc('last_message_at')
                ->get();
        }

        // Aggregate unified customer records keyed by normalized email or slug name
        $map = [];

        foreach ($orders as $o) {
            $email = strtolower(trim((string) ($o->customer_email ?? '')));
            $key = $email !== '' ? $email : 'name:' . strtolower(trim((string) ($o->customer_name ?? 'customer')));
            if (!isset($map[$key])) {
                $map[$key] = [
                    'name'            => $o->customer_name ?: 'Customer',
                    'email'           => $o->customer_email ?: '-',
                    'phone'           => $o->customer_phone ?: '-',
                    'city'            => $o->customer_city ?: '-',
                    'orders_count'    => 0,
                    'total_spent'     => 0.0,
                    'last_item'       => $o->item_title ?: '-',
                    'last_activity_ts'=> 0,
                    'last_activity'   => '',
                    'first_seen_ts'   => PHP_INT_MAX,
                    'conversation_id' => null,
                    'orders'          => [],
                ];
            }
            $ts = ($o->placed_at ?? $o->created_at)?->timestamp ?? 0;
            if ($o->status !== 'cancelled') {
                $map[$key]['total_spent'] += (float) $o->amount;
            }
            $map[$key]['orders_count']++;
            if ($ts > $map[$key]['last_activity_ts']) {
                $map[$key]['last_activity_ts'] = $ts;
                $map[$key]['last_activity'] = ($o->placed_at ?? $o->created_at)?->format('d M Y') ?? '';
                $map[$key]['last_item'] = $o->item_title ?: '-';
            }
            if ($ts > 0 && $ts < $map[$key]['first_seen_ts']) {
                $map[$key]['first_seen_ts'] = $ts;
            }
            $map[$key]['orders'][] = [
                'order_number' => $o->order_number,
                'item_title'   => $o->item_title,
                'order_type'   => $o->order_type,
                'amount'       => (float) $o->amount,
                'status'       => $o->status,
                'date'         => $o->placed_at ? $o->placed_at->format('d M Y') : '',
            ];
        }

        foreach ($conversations as $conv) {
            $email = strtolower(trim((string) ($conv->customer_email ?? '')));
            $key = $email !== '' ? $email : 'name:' . strtolower(trim((string) ($conv->customer_name ?? 'customer')));
            if (!isset($map[$key])) {
                $map[$key] = [
                    'name'            => $conv->customer_name ?: 'Customer',
                    'email'           => $conv->customer_email ?: '-',
                    'phone'           => $conv->customer_phone ?: '-',
                    'city'            => '-',
                    'orders_count'    => 0,
                    'total_spent'     => 0.0,
                    'last_item'       => $conv->subject_title ?: 'Chat Inquiry',
                    'last_activity_ts'=> 0,
                    'last_activity'   => '',
                    'first_seen_ts'   => PHP_INT_MAX,
                    'conversation_id' => $conv->id,
                    'orders'          => [],
                ];
            } else {
                $map[$key]['conversation_id'] = $map[$key]['conversation_id'] ?? $conv->id;
            }
            $ts = ($conv->last_message_at ?? $conv->created_at)?->timestamp ?? 0;
            if ($ts > $map[$key]['last_activity_ts']) {
                $map[$key]['last_activity_ts'] = $ts;
                $map[$key]['last_activity'] = ($conv->last_message_at ?? $conv->created_at)?->format('d M Y') ?? '';
            }
            if ($conv->created_at && $conv->created_at->timestamp < $map[$key]['first_seen_ts']) {
                $map[$key]['first_seen_ts'] = $conv->created_at->timestamp;
            }
        }

        foreach ($enrollments as $enr) {
            $u = $enr->user;
            if (!$u) {
                continue;
            }
            $email = strtolower(trim((string) ($u->email ?? '')));
            $key = $email !== '' ? $email : 'name:' . strtolower(trim((string) ($u->name ?? 'learner')));
            $courseTitle = $enr->resolved_course_title ?? 'Enrolled Course';
            if (!isset($map[$key])) {
                $map[$key] = [
                    'name'            => $u->name ?: 'Learner',
                    'email'           => $u->email ?: '-',
                    'phone'           => $u->phone ?: '-',
                    'city'            => $u->city ?: '-',
                    'orders_count'    => 1,
                    'total_spent'     => (float) ($enr->order?->amount ?? 0),
                    'last_item'       => $courseTitle,
                    'last_activity_ts'=> 0,
                    'last_activity'   => '',
                    'first_seen_ts'   => PHP_INT_MAX,
                    'conversation_id' => null,
                    'orders'          => [],
                ];
            }
            $ts = ($enr->enrolled_at ?? $enr->created_at)?->timestamp ?? 0;
            if ($ts > $map[$key]['last_activity_ts']) {
                $map[$key]['last_activity_ts'] = $ts;
                $map[$key]['last_activity'] = ($enr->enrolled_at ?? $enr->created_at)?->format('d M Y') ?? '';
                if ($map[$key]['last_item'] === '-') {
                    $map[$key]['last_item'] = $courseTitle;
                }
            }
            if ($ts > 0 && $ts < $map[$key]['first_seen_ts']) {
                $map[$key]['first_seen_ts'] = $ts;
            }
        }

        $allCustomers = collect(array_values($map));
        $monthStart = now()->startOfMonth()->timestamp;

        $sorted = match ($sortBy) {
            'spent'  => $allCustomers->sortByDesc('total_spent')->values(),
            'orders' => $allCustomers->sortByDesc('orders_count')->values(),
            default  => $allCustomers->sortByDesc('last_activity_ts')->values(),
        };

        $customers = $sorted;
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $customers = $customers->filter(function ($c) use ($needle) {
                return str_contains(mb_strtolower($c['name'] . ' ' . $c['email'] . ' ' . $c['phone'] . ' ' . $c['city'] . ' ' . $c['last_item']), $needle);
            })->values();
        }

        $repeatBuyers = $allCustomers->filter(fn($c) => $c['orders_count'] >= 2)->values();
        $newThisMonth = $allCustomers->filter(fn($c) => $c['first_seen_ts'] >= $monthStart && $c['first_seen_ts'] < PHP_INT_MAX)->values();
        $totalSpentAll = (float) $allCustomers->sum('total_spent');
        $avgSpent = $allCustomers->count() > 0 ? round($totalSpentAll / $allCustomers->count(), 2) : 0.0;

        $kpis = [
            'total_customers' => $allCustomers->count(),
            'repeat_buyers'   => $repeatBuyers->count(),
            'new_this_month'  => $newThisMonth->count(),
            'avg_value'       => $avgSpent,
        ];

        $kpiPopupsData = [
            'all'           => $allCustomers->sortByDesc('total_spent')->values()->all(),
            'repeat'        => $repeatBuyers->sortByDesc('orders_count')->values()->all(),
            'new_month'     => $newThisMonth->sortByDesc('last_activity_ts')->values()->all(),
            'top_spenders'  => $allCustomers->sortByDesc('total_spent')->take(25)->values()->all(),
        ];

        return view('seller.customers.index', compact(
            'seller',
            'customers',
            'kpis',
            'kpiPopupsData',
            'search',
            'sortBy'
        ));
    }

    public function openChat(Request $request): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        $conv = SellerMessageController::findOrCreateCustomerConversation($seller, [
            'name'    => $request->query('name', 'Customer'),
            'email'   => $request->query('email'),
            'phone'   => $request->query('phone'),
            'city'    => $request->query('city'),
            'subject' => $request->query('subject'),
        ]);

        return redirect()->route('seller.messages.index', [
            'conversation_id' => $conv->id,
            'tab'             => 'all',
        ]);
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        $validated = $request->validate([
            'customer_name'  => ['required', 'string', 'max:150'],
            'customer_email' => ['nullable', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'subject'        => ['required', 'string', 'max:255'],
            'message'        => ['required', 'string'],
        ]);

        $rawEmail = trim((string) ($validated['customer_email'] ?? ''));
        $email = ($rawEmail !== '' && $rawEmail !== '-')
            ? $rawEmail
            : \Illuminate\Support\Str::slug($validated['customer_name']) . '@customer.local';
        $rawPhone = trim((string) ($validated['customer_phone'] ?? ''));

        $conv = Conversation::firstOrCreate(
            [
                'seller_id'      => $seller->id,
                'customer_email' => $email,
                'subject_title'  => $validated['subject'],
            ],
            [
                'customer_name'   => $validated['customer_name'],
                'customer_phone'  => ($rawPhone !== '' && $rawPhone !== '-') ? $rawPhone : null,
                'category'        => 'support',
                'status'          => 'Active',
                'last_message'    => $validated['message'],
                'last_message_at' => now(),
                'unread_count'    => 0,
                'total_messages'  => 0,
            ]
        );

        Message::create([
            'conversation_id' => $conv->id,
            'sender_type'     => 'seller',
            'sender_id'       => Auth::id(),
            'sender_name'     => $seller->businessDetail?->business_name ?: Auth::user()->name,
            'message'         => $validated['message'],
            'is_read'         => true,
        ]);

        $conv->update([
            'last_message'    => $validated['message'],
            'last_message_at' => now(),
            'total_messages'  => $conv->messages()->count(),
        ]);

        return redirect()->route('seller.messages.index', [
            'conversation_id' => $conv->id,
            'tab'             => 'all',
        ])->with('success', 'Message sent to ' . $validated['customer_name'] . '!');
    }
}
