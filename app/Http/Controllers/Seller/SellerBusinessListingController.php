<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\BusinessListing;
use App\Models\Conversation;
use App\Models\DiscountCoupon;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Order;
use App\Models\Review;
use App\Models\Seller;
use App\Services\SellerLegacyDataService;
use App\Traits\HandlesSellerMediaUploads;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerBusinessListingController extends Controller
{
    use HandlesSellerMediaUploads;

    private function getSeller(): ?Seller
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        return SellerLegacyDataService::resolveSellerForUser($user);
    }

    public function index(Request $request): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $search = trim((string) $request->query('search', ''));
        $allListings = SellerLegacyDataService::getUnifiedBusinessListings($seller);
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $allListings = $allListings->filter(function ($l) use ($needle) {
                return str_contains(mb_strtolower(($l->business_name ?? '') . ' ' . ($l->category ?? '') . ' ' . ($l->city ?? '') . ' ' . ($l->tagline ?? '')), $needle);
            })->values();
        }
        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));
        $listings = new LengthAwarePaginator(
            $allListings->forPage($page, $perPage)->values(),
            $allListings->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('seller.listings.index', compact('seller', 'listings', 'search'));
    }

    public function create(): View
    {
        $seller = $this->getSeller();
        $availableCoupons = DiscountCoupon::where('status', 'Active')
            ->where(function ($q) {
                $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()->startOfDay());
            })
            ->latest('id')
            ->get();

        return view('seller.listings.create', compact('seller', 'availableCoupons'));
    }

    public function store(Request $request): RedirectResponse
    {
        $seller = $this->getSeller();

        $validated = $request->validate([
            'business_name'    => ['required', 'string', 'max:255'],
            'category'         => ['required', 'string', 'max:100'],
            'listing_type'     => ['nullable', 'string', 'max:100'],
            'sub_category'     => ['nullable', 'string', 'max:100'],
            'established_year' => ['nullable', 'string', 'max:20'],
            'employees_count'  => ['nullable', 'string', 'max:50'],
            'tagline'          => ['nullable', 'string', 'max:300'],
            'description'      => ['nullable', 'string'],
            'features'         => ['nullable'],
            'services'         => ['nullable'],
            'awards'           => ['nullable'],
            'phone'            => ['nullable', 'string', 'max:20'],
            'whatsapp_number'  => ['nullable', 'string', 'max:20'],
            'email'            => ['nullable', 'email', 'max:100'],
            'website'          => ['nullable', 'url', 'max:255'],
            'address'          => ['nullable', 'string'],
            'area'             => ['nullable', 'string', 'max:150'],
            'landmark'         => ['nullable', 'string', 'max:255'],
            'city'             => ['nullable', 'string', 'max:100'],
            'state'            => ['nullable', 'string', 'max:100'],
            'pincode'          => ['nullable', 'string', 'max:20'],
            'map_location'     => ['nullable', 'string', 'max:255'],
            'latitude'         => ['nullable', 'numeric'],
            'longitude'        => ['nullable', 'numeric'],
            'logo'             => ['nullable', 'string', 'max:255'],
            'cover_image'      => ['nullable', 'string', 'max:255'],
            'video_url'        => ['nullable', 'string', 'max:255'],
            'plan_name'        => ['nullable', 'string', 'max:50'],
            'plan_price'       => ['nullable', 'numeric'],
            'coupon_code'      => ['nullable', 'string', 'max:50'],
            'discount_amount'  => ['nullable', 'numeric'],
            'add_ons'          => ['nullable'],
        ]);

        $features = is_array($request->features) ? $request->features : (is_string($request->features) ? json_decode($request->features, true) : null);
        $rawServices = is_array($request->services) ? $request->services : (is_string($request->services) ? json_decode($request->services, true) : []);
        $rawAwards = is_array($request->awards) ? $request->awards : (is_string($request->awards) ? json_decode($request->awards, true) : []);
        $cleanList = static function ($items): array {
            if (!is_array($items)) {
                return [];
            }

            return array_values(array_filter(
                array_map(static fn($val) => is_scalar($val) ? trim((string) $val) : '', $items),
                static fn(string $val): bool => $val !== ''
            ));
        };
        $highlights = $cleanList($features);
        $servicesList = $cleanList($rawServices);
        $awardsList = $cleanList($rawAwards);

        $addOns = is_array($request->add_ons) ? $request->add_ons : (is_string($request->add_ons) ? json_decode($request->add_ons, true) : []);
        $addOns = is_array($addOns) ? $addOns : [];

        $rawPrice = floatval($validated['plan_price'] ?? 1499.00);
        $couponCode = strtoupper(trim($request->input('coupon_code') ?: ($request->input('applied_coupon_code') ?: '')));
        $discountAmount = 0.00;

        if ($couponCode) {
            $coupon = DiscountCoupon::where('coupon_code', $couponCode)->first();
            if ($coupon && strtolower($coupon->status) === 'active') {
                $minOrder = floatval($coupon->min_order_amount ?? 0);
                if ($rawPrice >= $minOrder) {
                    if (strtolower($coupon->discount_type) === 'percentage') {
                        $discountAmount = round(($rawPrice * floatval($coupon->discount_value)) / 100, 2);
                    } else {
                        $discountAmount = min($rawPrice, floatval($coupon->discount_value));
                    }
                    $coupon->increment('used_count');
                }
            } else {
                $discountAmount = floatval($request->input('discount_amount', 0));
            }
        }

        $finalPrice = max(0, round($rawPrice - $discountAmount, 2));

        if ($couponCode && $discountAmount > 0) {
            $addOns['coupon_details'] = [
                'code'            => $couponCode,
                'discount_amount' => $discountAmount,
                'original_price'  => $rawPrice,
                'final_price'     => $finalPrice,
            ];
        }

        $media = $this->processMediaUploads($request, 'listing');

        $planName = $validated['plan_name'] ?? 'Premium Listing';
        $listingType = $validated['listing_type'] ?? 'Business Profile';

        // Map listing_type and badges based on paid plan selected
        if (str_contains(strtolower($planName), 'featured') || $rawPrice >= 2999) {
            $listingType = 'Featured';
        } elseif (str_contains(strtolower($planName), 'premium') || $rawPrice >= 1499) {
            $listingType = 'Premium';
        }

        $features = $highlights;
        if (!empty($servicesList)) {
            $features['services'] = $servicesList;
        }
        if (!empty($awardsList)) {
            $features['awards'] = $awardsList;
        }
        if ($listingType === 'Featured') {
            $features['badge'] = 'Featured';
            $features['high_support'] = true;
            $features['suggestion_first'] = true;
        } elseif ($listingType === 'Premium') {
            $features['badge'] = 'Premium';
            $features['high_support'] = true;
            $features['suggestion_first'] = true;
        }

        $seller->businessListings()->create([
            'business_name'    => $validated['business_name'],
            'slug'             => Str::slug($validated['business_name']) . '-' . Str::random(5),
            'category'         => $validated['category'],
            'listing_type'     => $listingType,
            'sub_category'     => !empty($validated['sub_category']) ? $validated['sub_category'] : null,
            'established_year' => !empty($validated['established_year']) ? $validated['established_year'] : null,
            'employees_count'  => !empty($validated['employees_count']) ? $validated['employees_count'] : null,
            'tagline'          => $validated['tagline'] ?? null,
            'description'      => $validated['description'] ?? null,
            'features'         => $features,
            'phone'            => $validated['phone'] ?? null,
            'whatsapp_number'  => $validated['whatsapp_number'] ?? null,
            'email'            => $validated['email'] ?? null,
            'website'          => $validated['website'] ?? null,
            'address'          => $validated['address'] ?? null,
            'area'             => $validated['area'] ?? null,
            'landmark'         => $validated['landmark'] ?? null,
            'city'             => $validated['city'] ?? null,
            'state'            => $validated['state'] ?? null,
            'pincode'          => $validated['pincode'] ?? null,
            'map_location'     => $validated['map_location'] ?? null,
            'latitude'         => $request->input('latitude') ?: (BusinessListing::$cityCoordinates[strtolower(trim($validated['city'] ?? ''))]['lat'] ?? null),
            'longitude'        => $request->input('longitude') ?: (BusinessListing::$cityCoordinates[strtolower(trim($validated['city'] ?? ''))]['lng'] ?? null),
            'logo'             => $media['logo'] ?: ($media['thumbnail'] ?: ($validated['logo'] ?? null)),
            'cover_image'      => $media['cover_image'] ?: ($validated['cover_image'] ?? null),
            'video_url'        => $media['video_url'] ?: ($validated['video_url'] ?? null),
            'gallery'          => $media['gallery'],
            'plan_name'        => $planName,
            'plan_price'       => $finalPrice,
            'add_ons'          => $addOns,
            'status'           => 'pending',
        ]);

        try {
            $sellerDetailData = [
                'business_name'   => $validated['business_name'],
                'business_phone'  => $validated['phone'] ?? $seller->businessDetail?->business_phone,
                'business_email'  => $validated['email'] ?? $seller->businessDetail?->business_email,
                'website'         => $validated['website'] ?? $seller->businessDetail?->website,
                'address'         => $validated['address'] ?? $seller->businessDetail?->address,
                'city'            => $validated['city'] ?? $seller->businessDetail?->city,
                'state'           => $validated['state'] ?? $seller->businessDetail?->state,
                'pincode'         => $validated['pincode'] ?? $seller->businessDetail?->pincode,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('seller_business_details', 'area')) {
                $sellerDetailData['area'] = $validated['area'] ?? $seller->businessDetail?->area;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('seller_business_details', 'landmark')) {
                $sellerDetailData['landmark'] = $validated['landmark'] ?? $seller->businessDetail?->landmark;
            }
            $seller->businessDetail()->updateOrCreate(['seller_id' => $seller->id], $sellerDetailData);
        } catch (\Throwable $e) {
            // Ignore if business detail table doesn't match
        }

        return redirect()->route('seller.listings.index')->with('success', 'Business Directory listing submitted successfully! It has been submitted for admin approval and will appear on the marketplace once approved.');
    }

    /**
     * Business Listing Inquiries dashboard with clickable KPI popups and direct messenger reply.
     */
    public function inquiries(Request $request): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $search = trim((string) $request->query('search', ''));
        $statusFilter = $request->query('status', 'all');

        $listings = SellerLegacyDataService::getUnifiedBusinessListings($seller);
        $listingTitles = $listings->pluck('business_name')->filter()->values();
        $sellerIds = SellerLegacyDataService::relatedSellerIds($seller);

        $businessOrders = SellerLegacyDataService::getUnifiedOrders($seller)
            ->where('order_type', 'Business')
            ->values();

        $conversations = collect();
        if (Schema::hasTable('conversations')) {
            $demoEmails = [
                'rimsha.khan@gmail.com', 'amit.patel@gmail.com', 'neha.desai@gmail.com',
                'pooja.patel@gmail.com', 'vikas.mehta@eduhub.in', 'sneha.shah@gmail.com',
                'rahul.joshi@gmail.com', 'priya.singh@gmail.com', 'karan.mehta@studio.com',
                'sunita.sharma@gmail.com', 'rohit.verma@techsolutions.in', 'raj.malhotra@gmail.com',
            ];
            $conversations = Conversation::with('messages')
                ->whereIn('seller_id', $sellerIds)
                ->whereNotIn('customer_email', $demoEmails)
                ->where(function ($q) use ($listingTitles) {
                    $q->whereIn('category', ['business', 'listing', 'inquiries', 'inquiry'])
                      ->orWhere('subject_title', 'like', '%Business%')
                      ->orWhere('subject_title', 'like', '%Listing%');
                    foreach ($listingTitles as $title) {
                        $q->orWhere('subject_title', 'like', '%' . $title . '%');
                    }
                })
                ->orderByDesc('last_message_at')
                ->get();
        }

        $leads = collect();
        if (Schema::hasTable('leads') && $listingTitles->isNotEmpty()) {
            $leads = Lead::where(function ($q) use ($listingTitles) {
                foreach ($listingTitles as $title) {
                    $q->orWhere('interested_in', 'like', '%' . $title . '%')
                      ->orWhere('campaign', 'like', '%' . $title . '%');
                }
            })->latest()->get();
        }

        // Unified inquiry rows
        $inquiries = collect();

        foreach ($conversations as $conv) {
            $inquiries->push([
                'uid'             => 'conv-' . $conv->id,
                'source_type'     => 'Chat Inquiry',
                'source_badge'    => 'bg-primary-subtle text-primary',
                'customer_name'   => $conv->customer_name,
                'customer_email'  => $conv->customer_email,
                'customer_phone'  => $conv->customer_phone ?? '-',
                'subject'         => $conv->subject_title,
                'message'         => trim(preg_replace('/\*\*(.*?)\*\*/', '$1', (string) $conv->last_message)),
                'amount'          => 0,
                'status'          => $conv->status ?: 'Active',
                'date_human'      => $conv->last_message_at ? $conv->last_message_at->diffForHumans() : ($conv->created_at?->diffForHumans() ?? ''),
                'sort_ts'         => ($conv->last_message_at ?? $conv->created_at)?->timestamp ?? 0,
                'conversation_id' => $conv->id,
                'chat_url'        => route('seller.messages.index', ['conversation_id' => $conv->id, 'tab' => 'all']),
            ]);
        }

        foreach ($businessOrders as $ord) {
            $st = in_array(strtolower((string) $ord->status), ['completed', 'delivered']) ? 'Converted' : 'Pending';
            $inquiries->push([
                'uid'             => 'ord-' . $ord->id,
                'source_type'     => 'Business Order',
                'source_badge'    => 'bg-success-subtle text-success',
                'customer_name'   => $ord->customer_name,
                'customer_email'  => $ord->customer_email ?: '-',
                'customer_phone'  => $ord->customer_phone ?: '-',
                'subject'         => $ord->item_title . ' (' . $ord->order_number . ')',
                'message'         => $ord->item_subtext ?: 'Business service / listing inquiry order',
                'amount'          => (float) $ord->amount,
                'status'          => $st,
                'date_human'      => $ord->placed_at ? $ord->placed_at->diffForHumans() : ($ord->created_at?->diffForHumans() ?? ''),
                'sort_ts'         => ($ord->placed_at ?? $ord->created_at)?->timestamp ?? 0,
                'conversation_id' => null,
                'chat_url'        => null,
            ]);
        }

        foreach ($leads as $lead) {
            $inquiries->push([
                'uid'             => 'lead-' . $lead->id,
                'source_type'     => 'Directory Lead',
                'source_badge'    => 'bg-warning-subtle text-warning-emphasis',
                'customer_name'   => $lead->name,
                'customer_email'  => $lead->email ?: '-',
                'customer_phone'  => $lead->phone ?: '-',
                'subject'         => $lead->interested_in ?: 'Business Inquiry',
                'message'         => $lead->remarks ?: 'Submitted listing callback inquiry',
                'amount'          => (float) ($lead->budget ?? 0),
                'status'          => $lead->status ?: 'Active',
                'date_human'      => $lead->created_at?->diffForHumans() ?? '',
                'sort_ts'         => $lead->created_at?->timestamp ?? 0,
                'conversation_id' => null,
                'chat_url'        => null,
            ]);
        }

        $allInquiries = $inquiries->sortByDesc('sort_ts')->values();

        $filtered = $allInquiries;
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filtered = $filtered->filter(function ($item) use ($needle) {
                return str_contains(mb_strtolower($item['customer_name'] . ' ' . $item['customer_email'] . ' ' . $item['subject'] . ' ' . $item['message']), $needle);
            })->values();
        }
        if ($statusFilter !== 'all') {
            $filtered = $filtered->filter(fn($i) => strcasecmp($i['status'], $statusFilter) === 0)->values();
        }

        $activeItems = $allInquiries->filter(fn($i) => in_array(strtolower($i['status']), ['active', 'in progress', 'pending', 'new']))->values();
        $convertedItems = $allInquiries->filter(fn($i) => strtolower($i['status']) === 'converted')->values();
        $chatItems = $allInquiries->whereNotNull('conversation_id')->values();

        $kpis = [
            'total'     => $allInquiries->count(),
            'active'    => $activeItems->count(),
            'converted' => $convertedItems->count(),
            'revenue'   => (float) $businessOrders->where('status', '!=', 'cancelled')->sum('amount'),
        ];

        $kpiPopupsData = [
            'total'     => $allInquiries->all(),
            'active'    => $activeItems->all(),
            'converted' => $convertedItems->all(),
            'chats'     => $chatItems->all(),
        ];

        return view('seller.listings.inquiries', compact(
            'seller',
            'listings',
            'filtered',
            'kpis',
            'kpiPopupsData',
            'search',
            'statusFilter'
        ));
    }

    /**
     * Start or open a direct Seller Messenger conversation from a business inquiry.
     */
    public function startInquiryChat(Request $request): RedirectResponse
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
            : Str::slug($validated['customer_name']) . '@inquiry.local';
        $rawPhone = trim((string) ($validated['customer_phone'] ?? ''));

        $conversation = Conversation::firstOrCreate(
            [
                'seller_id'      => $seller->id,
                'customer_email' => $email,
                'subject_title'  => $validated['subject'],
            ],
            [
                'customer_name'   => $validated['customer_name'],
                'customer_phone'  => ($rawPhone !== '' && $rawPhone !== '-') ? $rawPhone : null,
                'category'        => 'inquiries',
                'status'          => 'Active',
                'last_message'    => $validated['message'],
                'last_message_at' => now(),
                'unread_count'    => 0,
                'total_messages'  => 0,
            ]
        );

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_type'     => 'seller',
            'sender_id'       => Auth::id(),
            'sender_name'     => $seller->businessDetail?->business_name ?: Auth::user()->name,
            'message'         => $validated['message'],
            'is_read'         => true,
        ]);

        $conversation->update([
            'last_message'    => $validated['message'],
            'last_message_at' => now(),
            'total_messages'  => $conversation->messages()->count(),
        ]);

        return redirect()->route('seller.messages.index', [
            'conversation_id' => $conversation->id,
            'tab'             => 'all',
        ])->with('success', 'Reply sent! Conversation opened in Seller Messenger.');
    }

    /**
     * Business Listing Reviews management page.
     */
    public function reviews(Request $request): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        if (Schema::hasTable('reviews') && !Schema::hasColumn('reviews', 'seller_reply')) {
            try {
                Schema::table('reviews', function (Blueprint $table) {
                    $table->text('seller_reply')->nullable()->after('admin_notes');
                    $table->timestamp('seller_replied_at')->nullable()->after('seller_reply');
                });
            } catch (\Throwable $e) {
            }
        }

        $listings = SellerLegacyDataService::getUnifiedBusinessListings($seller);
        $listingIds = $listings->pluck('id')->all();
        $listingTitles = $listings->pluck('business_name')->filter()->values()->all();
        $sellerIds = SellerLegacyDataService::relatedSellerIds($seller);

        $ratingFilter = $request->query('rating', 'all');
        $search = trim((string) $request->query('search', ''));

        $baseReviews = Review::query()
            ->where(function ($q) use ($sellerIds, $listingIds, $listingTitles) {
                $q->where(function ($sub) use ($sellerIds) {
                    $sub->whereIn('seller_id', $sellerIds)
                        ->whereIn('review_type', ['listing', 'business', 'Business Listing', 'Business']);
                });
                if (!empty($listingIds)) {
                    $q->orWhere(function ($sub) use ($listingIds) {
                        $sub->whereIn('review_type', ['listing', 'business', 'Business Listing', 'Business'])
                            ->whereIn('item_id', $listingIds);
                    });
                }
                if (!empty($listingTitles)) {
                    $q->orWhereIn('item_title', $listingTitles);
                }
            })
            ->latest('id')
            ->get();

        $reviews = $baseReviews;
        if ($ratingFilter !== 'all' && is_numeric($ratingFilter)) {
            $rInt = (int) $ratingFilter;
            $reviews = $reviews->filter(fn($r) => (int) round((float) $r->rating) === $rInt)->values();
        }
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $reviews = $reviews->filter(function ($r) use ($needle) {
                return str_contains(mb_strtolower(($r->user_name ?? '') . ' ' . ($r->item_title ?? '') . ' ' . ($r->review_text ?? '')), $needle);
            })->values();
        }

        $fiveStar = $baseReviews->filter(fn($r) => (float) $r->rating >= 4.5)->values();
        $replied = $baseReviews->filter(fn($r) => !empty($r->seller_reply))->values();
        $unreplied = $baseReviews->filter(fn($r) => empty($r->seller_reply))->values();

        $kpis = [
            'total'      => $baseReviews->count(),
            'avg_rating' => $baseReviews->count() > 0 ? round((float) $baseReviews->avg('rating'), 1) : 0.0,
            'five_star'  => $fiveStar->count(),
            'replied'    => $replied->count(),
        ];

        $mapReview = static function ($r): array {
            return [
                'id'           => $r->id,
                'user_name'    => $r->user_name ?: 'Customer',
                'user_city'    => $r->user_city ?: '-',
                'item_title'   => $r->item_title ?: 'Business Listing',
                'rating'       => number_format((float) $r->rating, 1),
                'review_text'  => $r->review_text ?: '',
                'seller_reply' => $r->seller_reply ?: '',
                'date'         => $r->created_at ? $r->created_at->format('d M Y') : '',
            ];
        };

        $kpiPopupsData = [
            'all'       => $baseReviews->map($mapReview)->values()->all(),
            'five_star' => $fiveStar->map($mapReview)->values()->all(),
            'replied'   => $replied->map($mapReview)->values()->all(),
            'pending'   => $unreplied->map($mapReview)->values()->all(),
        ];

        return view('seller.listings.reviews', compact(
            'seller',
            'listings',
            'reviews',
            'kpis',
            'kpiPopupsData',
            'ratingFilter',
            'search'
        ));
    }
}

