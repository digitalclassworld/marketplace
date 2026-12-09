<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Seller;
use App\Services\SellerLegacyDataService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SellerReviewController extends Controller
{
    protected function getSeller(): ?Seller
    {
        return SellerLegacyDataService::resolveSellerForUser(Auth::user());
    }

    protected function ensureReplyColumnsExist(): void
    {
        if (Schema::hasTable('reviews') && !Schema::hasColumn('reviews', 'seller_reply')) {
            try {
                Schema::table('reviews', function (Blueprint $table) {
                    $table->text('seller_reply')->nullable()->after('admin_notes');
                    $table->timestamp('seller_replied_at')->nullable()->after('seller_reply');
                });
            } catch (\Throwable $e) {
            }
        }
    }

    public function index(Request $request): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $this->ensureReplyColumnsExist();

        $typeFilter = $request->query('type', 'all');
        $ratingFilter = $request->query('rating', 'all');
        $search = trim((string) $request->query('search', ''));

        $allReviews = SellerLegacyDataService::getUnifiedReviews($seller);

        $reviews = $allReviews;
        if ($typeFilter !== 'all') {
            $reviews = $reviews->filter(function ($r) use ($typeFilter) {
                $t = strtolower((string) ($r->review_type ?? ''));
                return match ($typeFilter) {
                    'course'  => str_contains($t, 'course'),
                    'service' => str_contains($t, 'service'),
                    'product' => str_contains($t, 'product'),
                    'listing' => str_contains($t, 'listing') || str_contains($t, 'business'),
                    default   => true,
                };
            })->values();
        }
        if ($ratingFilter !== 'all' && is_numeric($ratingFilter)) {
            $star = (int) $ratingFilter;
            $reviews = $reviews->filter(fn($r) => (int) round((float) $r->rating) === $star)->values();
        }
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $reviews = $reviews->filter(function ($r) use ($needle) {
                return str_contains(mb_strtolower(($r->user_name ?? '') . ' ' . ($r->item_title ?? '') . ' ' . ($r->review_text ?? '')), $needle);
            })->values();
        }

        $totalCount = $allReviews->count();
        $avgRating = $totalCount > 0 ? round((float) $allReviews->avg('rating'), 1) : 0.0;
        $fiveStar = $allReviews->filter(fn($r) => (float) $r->rating >= 4.5)->values();
        $replied = $allReviews->filter(fn($r) => !empty($r->seller_reply))->values();
        $pendingReply = $allReviews->filter(fn($r) => empty($r->seller_reply))->values();

        $ratingDistribution = [];
        foreach ([5, 4, 3, 2, 1] as $s) {
            $c = $allReviews->filter(fn($r) => (int) round((float) $r->rating) === $s)->count();
            $ratingDistribution[$s] = [
                'count' => $c,
                'pct'   => $totalCount > 0 ? round(($c / $totalCount) * 100) : 0,
            ];
        }

        $kpis = [
            'avg_rating' => $avgRating,
            'total'      => $totalCount,
            'five_star'  => $fiveStar->count(),
            'pending'    => $pendingReply->count(),
        ];

        $mapRev = static function ($r): array {
            return [
                'id'           => $r->id,
                'user_name'    => $r->user_name ?: 'Customer',
                'review_type'  => ucfirst((string) ($r->review_type ?: 'Item')),
                'item_title'   => $r->item_title ?: '-',
                'rating'       => number_format((float) $r->rating, 1),
                'review_text'  => $r->review_text ?: '',
                'seller_reply' => $r->seller_reply ?: '',
                'date'         => $r->created_at ? $r->created_at->format('d M Y') : '',
            ];
        };

        $kpiPopupsData = [
            'all'       => $allReviews->map($mapRev)->values()->all(),
            'five_star' => $fiveStar->map($mapRev)->values()->all(),
            'replied'   => $replied->map($mapRev)->values()->all(),
            'pending'   => $pendingReply->map($mapRev)->values()->all(),
        ];

        return view('seller.reviews.index', compact(
            'seller',
            'reviews',
            'kpis',
            'kpiPopupsData',
            'ratingDistribution',
            'typeFilter',
            'ratingFilter',
            'search'
        ));
    }

    public function reply(Request $request, int $reviewId): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        $this->ensureReplyColumnsExist();

        $validated = $request->validate([
            'reply' => ['required', 'string', 'max:2000'],
        ]);

        $review = Review::findOrFail($reviewId);
        $review->seller_reply = $validated['reply'];
        $review->seller_replied_at = now();
        $review->save();

        return back()->with('success', 'Your reply to ' . ($review->user_name ?: 'customer') . ' has been saved!');
    }
}
