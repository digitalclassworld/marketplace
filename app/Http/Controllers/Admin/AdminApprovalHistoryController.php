<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalHistory;
use App\Models\BusinessListing;
use App\Models\Course;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminApprovalHistoryController extends Controller
{
    public function index(Request $request): View
    {
        ApprovalHistory::ensureTableExists();

        $entityType = strtolower(trim((string) $request->query('entity', 'all')));
        $action = strtolower(trim((string) $request->query('action', 'all')));
        $dateRange = strtolower(trim((string) $request->query('date_range', 'all')));
        $search = trim((string) ($request->query('search') ?: $request->query('q', '')));

        $allRecords = $this->collectCombinedHistory();

        $stats = [
            'total'     => $allRecords->count(),
            'approved'  => $allRecords->where('action', 'approved')->count(),
            'rejected'  => $allRecords->where('action', 'rejected')->count(),
            'courses'   => $allRecords->where('entity_type', 'course')->count(),
            'sellers'   => $allRecords->where('entity_type', 'seller')->count(),
            'services'  => $allRecords->where('entity_type', 'service')->count(),
            'products'  => $allRecords->where('entity_type', 'product')->count(),
            'listings'  => $allRecords->where('entity_type', 'business_listing')->count(),
        ];

        $filtered = $allRecords;

        if ($entityType !== '' && $entityType !== 'all') {
            $filtered = $filtered->where('entity_type', $entityType)->values();
        }
        if ($action !== '' && $action !== 'all') {
            $filtered = $filtered->where('action', $action)->values();
        }
        if ($dateRange !== '' && $dateRange !== 'all') {
            $cutoff = match ($dateRange) {
                'today'      => now()->startOfDay(),
                '7days'      => now()->subDays(7),
                '30days'     => now()->subDays(30),
                'this_month' => now()->startOfMonth(),
                default      => null,
            };
            if ($cutoff) {
                $filtered = $filtered->filter(fn ($r) => $r['action_at_carbon'] && $r['action_at_carbon']->gte($cutoff))->values();
            }
        }
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = $filtered->filter(function ($r) use ($needle) {
                $haystack = mb_strtolower(
                    ($r['entity_title'] ?? '') . ' ' .
                    ($r['entity_code'] ?? '') . ' ' .
                    ($r['seller_name'] ?? '') . ' ' .
                    ($r['seller_code'] ?? '') . ' ' .
                    ($r['reason'] ?? '') . ' ' .
                    ($r['admin_name'] ?? '') . ' ' .
                    ($r['action'] ?? '')
                );
                return str_contains($haystack, $needle);
            })->values();
        }

        $perPage = 20;
        $page = max(1, (int) $request->query('page', 1));
        $histories = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.approvals.history', compact(
            'histories',
            'stats',
            'entityType',
            'action',
            'dateRange',
            'search'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        ApprovalHistory::ensureTableExists();
        $records = $this->collectCombinedHistory();

        $entityType = strtolower(trim((string) $request->query('entity', 'all')));
        $action = strtolower(trim((string) $request->query('action', 'all')));
        if ($entityType !== '' && $entityType !== 'all') {
            $records = $records->where('entity_type', $entityType)->values();
        }
        if ($action !== '' && $action !== 'all') {
            $records = $records->where('action', $action)->values();
        }

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, [
                'Entity Type', 'Code', 'Title / Store', 'Seller Name', 'Seller Code',
                'Decision', 'Rejection Reason / Notes', 'Submitted Date', 'Decision Date', 'Reviewed By',
            ]);

            foreach ($records as $r) {
                fputcsv($out, [
                    ucfirst(str_replace('_', ' ', $r['entity_type'])),
                    $r['entity_code'],
                    $r['entity_title'],
                    $r['seller_name'],
                    $r['seller_code'],
                    ucfirst($r['action']),
                    $r['reason'] ?: '—',
                    $r['submitted_at'],
                    $r['action_at'],
                    $r['admin_name'],
                ]);
            }
            fclose($out);
        }, 'approval-rejection-history-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public static function recentHistory(int $limit = 25): Collection
    {
        ApprovalHistory::ensureTableExists();
        return (new static())->collectCombinedHistory()->take($limit)->values();
    }

    private function collectCombinedHistory(): Collection
    {
        $items = collect();
        $coveredKeys = [];

        if (Schema::hasTable('approval_histories')) {
            ApprovalHistory::orderByDesc('action_at')
                ->orderByDesc('id')
                ->limit(500)
                ->get()
                ->each(function (ApprovalHistory $row) use (&$items, &$coveredKeys) {
                    $key = $row->entity_type . ':' . $row->entity_id . ':' . $row->action;
                    $coveredKeys[$key] = true;
                    $actionCarbon = $row->action_at ?: $row->created_at;
                    $subCarbon = $row->submitted_at;

                    $items->push([
                        'id'               => $row->id,
                        'entity_type'      => $row->entity_type,
                        'entity_id'        => $row->entity_id,
                        'entity_code'      => $row->entity_code ?: strtoupper(substr($row->entity_type, 0, 3)) . str_pad((string) $row->entity_id, 5, '0', STR_PAD_LEFT),
                        'entity_title'     => $row->entity_title,
                        'seller_id'        => $row->seller_id,
                        'seller_name'      => $row->seller_name ?: 'Verified Seller',
                        'seller_code'      => $row->seller_code ?: ($row->seller_id ? ('DC-SELL-' . str_pad((string) $row->seller_id, 6, '0', STR_PAD_LEFT)) : '—'),
                        'action'           => strtolower((string) $row->action),
                        'reason'           => $row->reason,
                        'submitted_at'     => $subCarbon ? $subCarbon->format('d M Y, h:i A') : '—',
                        'action_at'        => $actionCarbon ? $actionCarbon->format('d M Y, h:i A') : '—',
                        'action_at_carbon' => $actionCarbon,
                        'admin_name'       => $row->admin_name ?: 'Super Admin',
                        'inspect_url'      => $this->resolveEntityAdminUrl($row->entity_type, $row->entity_id, $row->entity_code),
                    ]);
                });
        }

        // Also surface existing approved/rejected DB records that pre-date approval_histories
        $pushFallback = function (
            string $type,
            int $id,
            string $code,
            string $title,
            ?Seller $seller,
            string $action,
            ?string $reason,
            $submitted,
            $actedAt,
            ?string $adminName
        ) use (&$items, &$coveredKeys) {
            $key = $type . ':' . $id . ':' . $action;
            if (isset($coveredKeys[$key])) {
                return;
            }
            $coveredKeys[$key] = true;

            $items->push([
                'id'               => 0,
                'entity_type'      => $type,
                'entity_id'        => $id,
                'entity_code'      => $code,
                'entity_title'     => $title,
                'seller_id'        => $seller?->id,
                'seller_name'      => $seller?->businessDetail?->business_name ?? $seller?->user?->name ?? 'Seller',
                'seller_code'      => $seller?->seller_code ?: ($seller ? 'DC-SELL-' . str_pad((string) $seller->id, 6, '0', STR_PAD_LEFT) : '—'),
                'action'           => $action,
                'reason'           => $reason,
                'submitted_at'     => $submitted ? $submitted->format('d M Y, h:i A') : '—',
                'action_at'        => $actedAt ? $actedAt->format('d M Y, h:i A') : '—',
                'action_at_carbon' => $actedAt,
                'admin_name'       => $adminName ?: 'Super Admin',
                'inspect_url'      => $this->resolveEntityAdminUrl($type, $id, $code),
            ]);
        };

        if (Schema::hasTable('courses')) {
            Course::with(['seller.businessDetail', 'seller.user', 'approver'])
                ->whereIn('status', ['approved', 'rejected'])
                ->latest('updated_at')
                ->limit(100)
                ->get()
                ->each(function (Course $c) use ($pushFallback) {
                    $act = strtolower((string) $c->status) === 'approved' ? 'approved' : 'rejected';
                    $pushFallback(
                        'course',
                        $c->id,
                        'CRS' . str_pad((string) $c->id, 5, '0', STR_PAD_LEFT),
                        $c->title,
                        $c->seller,
                        $act,
                        $act === 'rejected' ? $c->rejection_reason : null,
                        $c->created_at,
                        $act === 'approved' ? ($c->approved_at ?: $c->updated_at) : $c->updated_at,
                        $c->approver?->name
                    );
                });
        }

        if (Schema::hasTable('sellers')) {
            Seller::with(['user', 'businessDetail', 'approvedBy', 'rejectedBy'])
                ->whereIn('seller_status', [Seller::STATUS_ACTIVE, 'Active', Seller::STATUS_REJECTED, 'Rejected'])
                ->latest('updated_at')
                ->limit(100)
                ->get()
                ->each(function (Seller $s) use ($pushFallback) {
                    $isApproved = in_array(strtolower((string) $s->seller_status), ['active', 'approved'], true);
                    $act = $isApproved ? 'approved' : 'rejected';
                    $pushFallback(
                        'seller',
                        $s->id,
                        $s->seller_code,
                        $s->businessDetail?->business_name ?? $s->user?->name ?? 'Seller',
                        $s,
                        $act,
                        $act === 'rejected' ? $s->rejection_reason : null,
                        $s->registration_date ?: $s->created_at,
                        $isApproved ? ($s->approved_at ?: $s->updated_at) : ($s->rejected_at ?: $s->updated_at),
                        $isApproved ? $s->approvedBy?->name : $s->rejectedBy?->name
                    );
                });
        }

        if (Schema::hasTable('services')) {
            Service::with(['seller.businessDetail', 'seller.user', 'approver'])
                ->whereIn('status', ['approved', 'rejected'])
                ->latest('updated_at')
                ->limit(80)
                ->get()
                ->each(function (Service $sv) use ($pushFallback) {
                    $act = strtolower((string) $sv->status) === 'approved' ? 'approved' : 'rejected';
                    $pushFallback(
                        'service',
                        $sv->id,
                        'SRV' . str_pad((string) $sv->id, 5, '0', STR_PAD_LEFT),
                        $sv->title,
                        $sv->seller,
                        $act,
                        $act === 'rejected' ? $sv->rejection_reason : null,
                        $sv->created_at,
                        $act === 'approved' ? ($sv->approved_at ?: $sv->updated_at) : $sv->updated_at,
                        $sv->approver?->name
                    );
                });
        }

        if (Schema::hasTable('products')) {
            Product::with(['seller.businessDetail', 'seller.user', 'approver'])
                ->whereIn('status', ['approved', 'rejected'])
                ->latest('updated_at')
                ->limit(80)
                ->get()
                ->each(function (Product $p) use ($pushFallback) {
                    $act = strtolower((string) $p->status) === 'approved' ? 'approved' : 'rejected';
                    $pushFallback(
                        'product',
                        $p->id,
                        'PRD' . str_pad((string) $p->id, 5, '0', STR_PAD_LEFT),
                        $p->title,
                        $p->seller,
                        $act,
                        $act === 'rejected' ? $p->rejection_reason : null,
                        $p->created_at,
                        $act === 'approved' ? ($p->approved_at ?: $p->updated_at) : $p->updated_at,
                        $p->approver?->name
                    );
                });
        }

        if (Schema::hasTable('business_listings')) {
            BusinessListing::with(['seller.businessDetail', 'seller.user', 'approver'])
                ->whereIn('status', ['approved', 'rejected'])
                ->latest('updated_at')
                ->limit(80)
                ->get()
                ->each(function (BusinessListing $b) use ($pushFallback) {
                    $act = strtolower((string) $b->status) === 'approved' ? 'approved' : 'rejected';
                    $pushFallback(
                        'business_listing',
                        $b->id,
                        'BL' . str_pad((string) $b->id, 5, '0', STR_PAD_LEFT),
                        $b->business_name,
                        $b->seller,
                        $act,
                        $act === 'rejected' ? $b->rejection_reason : null,
                        $b->created_at,
                        $act === 'approved' ? ($b->approved_at ?: $b->updated_at) : $b->updated_at,
                        $b->approver?->name
                    );
                });
        }

        return $items->sortByDesc(fn ($r) => $r['action_at_carbon']?->timestamp ?? 0)->values();
    }

    private function resolveEntityAdminUrl(string $type, int $id, ?string $code): string
    {
        return match ($type) {
            'seller'           => route('admin.sellers.show', $id),
            'course'           => route('admin.catalog.courses', ['search' => $code ?: $id]),
            'service'          => route('admin.catalog.services', ['search' => $code ?: $id]),
            'product'          => route('admin.catalog.products', ['search' => $code ?: $id]),
            'business_listing' => route('admin.catalog.listings', ['search' => $code ?: $id]),
            default            => route('admin.dashboard'),
        };
    }
}
