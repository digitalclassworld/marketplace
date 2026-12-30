<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessListing;
use App\Models\Course;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use Illuminate\View\View;

class AdminApprovalPreviewController extends Controller
{
    /**
     * Render a dedicated full-page Super Admin preview for a pending or catalog item.
     */
    public function show(string $type, int $id): View
    {
        $normalized = strtolower(trim($type));

        $data = match ($normalized) {
            'seller', 'sellers'               => $this->buildSellerPayload($id),
            'course', 'courses'               => $this->buildCoursePayload($id),
            'service', 'services'             => $this->buildServicePayload($id),
            'business', 'businesses', 'listing', 'listings' => $this->buildBusinessPayload($id),
            'product', 'products'             => $this->buildProductPayload($id),
            default                           => abort(404),
        };

        return view('admin.approvals.preview', $data);
    }

    protected function resolveSellerAvatar(?Seller $seller, string $fallbackName): string
    {
        $bizLogo = trim((string) ($seller?->businessDetail?->logo ?? ''));
        if ($bizLogo !== '' && !str_contains($bizLogo, 'camera_placeholder')) {
            if (str_starts_with($bizLogo, 'http://') || str_starts_with($bizLogo, 'https://')) {
                return $bizLogo;
            }
            return '/' . ltrim($bizLogo, '/');
        }

        if ($seller?->user && !empty($seller->user->avatar)) {
            return $seller->user->avatar_url;
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($fallbackName ?: 'Seller') . '&background=0066ff&color=fff&size=256&bold=true';
    }

    protected function normalizeMediaUrl(?string $raw, string $fallback): string
    {
        $val = trim((string) ($raw ?? ''));
        if ($val === '' || str_contains($val, 'camera_placeholder')) {
            return $fallback;
        }
        if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://') || str_starts_with($val, 'data:image/')) {
            return $val;
        }
        return '/' . ltrim($val, '/');
    }

    protected function buildSellerPayload(int $id): array
    {
        $seller = Seller::with(['user', 'businessDetail'])
            ->withCount(['courses', 'services', 'products', 'businessListings'])
            ->findOrFail($id);

        $biz = $seller->businessDetail;
        $user = $seller->user;
        $name = $user?->name ?? 'Applicant';
        $businessName = $biz?->business_name ?: $name;
        $avatar = $this->resolveSellerAvatar($seller, $businessName);
        $code = $seller->seller_code ?: ('DC-SELL-' . str_pad((string) $seller->id, 6, '0', STR_PAD_LEFT));
        $statusText = (string) ($seller->seller_status ?: 'Pending Approval');
        $isApproved = in_array(strtolower($statusText), ['active', 'approved'], true);
        $isRejected = str_contains(strtolower($statusText), 'reject');

        return [
            'entity'         => 'seller',
            'entityLabel'    => 'Seller Application',
            'title'          => $businessName,
            'subtitle'       => 'Applicant: ' . $name . ($biz?->business_category ? ' · ' . $biz->business_category : ''),
            'code'           => $code,
            'statusLabel'    => $statusText,
            'isPending'      => !$isApproved && !$isRejected,
            'isApproved'     => $isApproved,
            'isRejected'     => $isRejected,
            'rejectionNote'  => null,
            'badgePrimary'   => $seller->account_type ?: 'Seller',
            'badgeSecondary' => $biz?->business_category ?: 'Marketplace Seller',
            'badgesExtra'    => array_values(array_filter([
                'Verification: ' . ($seller->verification_status ?: 'Pending'),
                $user?->profession ?: null,
            ])),
            'bannerImage'    => $avatar,
            'priceLabel'     => 'Verification Status',
            'priceValue'     => $seller->verification_status ?: 'Pending Review',
            'origPriceValue' => '',
            'submittedAt'    => ($seller->registration_date ?: $seller->created_at)?->format('d M Y, h:i A') ?? '-',
            'approvedAt'     => $seller->approved_at ? $seller->approved_at->format('d M Y, h:i A') : null,
            'shortSummary'   => $biz?->business_description ?: 'Registered seller application awaiting Super Admin verification.',
            'fullDescription'=> $biz?->business_description ?: 'Applicant "' . $name . '" registered under account type "' . ($seller->account_type ?: 'Seller') . '". Review business and contact details on this page before approving.',
            'videoUrl'       => '',
            'gallery'        => [],
            'curriculum'     => [],
            'highlightsTitle'=> 'Seller Catalog Inventory Summary',
            'highlights'     => [
                'Submitted Courses: ' . (int) ($seller->courses_count ?? 0),
                'Submitted Services: ' . (int) ($seller->services_count ?? 0),
                'Submitted Products: ' . (int) ($seller->products_count ?? 0),
                'Submitted Business Listings: ' . (int) ($seller->business_listings_count ?? 0),
            ],
            'detailsGrid'    => [
                ['label' => 'Applicant Full Name', 'value' => $name],
                ['label' => 'Unique Seller ID', 'value' => $code],
                ['label' => 'Login Email', 'value' => $user?->email ?: '-'],
                ['label' => 'Mobile / Phone', 'value' => $biz?->business_phone ?: ($user?->phone ?: '-')],
                ['label' => 'Business Name', 'value' => $biz?->business_name ?: '-'],
                ['label' => 'Business Email', 'value' => $biz?->business_email ?: ($user?->email ?: '-')],
                ['label' => 'Account Type', 'value' => $seller->account_type ?: '-'],
                ['label' => 'Business Category', 'value' => $biz?->business_category ?: '-'],
                ['label' => 'Website', 'value' => $biz?->website ?: '-'],
                ['label' => 'City & State', 'value' => trim(($biz?->city ?: ($user?->city ?: '-')) . ', ' . ($biz?->state ?: ($user?->state ?: '')), ', ')],
                ['label' => 'Full Address', 'value' => $biz?->full_address ?: ($biz?->address ?: '-')],
                ['label' => 'Country', 'value' => $biz?->country ?: 'India'],
            ],
            'sellerCard'     => [
                'id'     => $seller->id,
                'name'   => $name,
                'code'   => $code,
                'email'  => $user?->email ?: '-',
                'phone'  => $biz?->business_phone ?: ($user?->phone ?: '-'),
                'city'   => $biz?->city ?: ($user?->city ?: 'India'),
                'avatar' => $avatar,
                'url'    => route('admin.sellers.show', $seller->id),
            ],
            'approveUrl'     => route('admin.sellers.approve', $seller->id),
            'rejectUrl'      => route('admin.sellers.reject', $seller->id),
            'rejectNeedsReason' => false,
            'catalogUrl'     => route('admin.sellers.index', ['status' => 'pending']),
            'catalogLabel'   => 'Open Sellers Management',
        ];
    }

    protected function buildCoursePayload(int $id): array
    {
        $course = Course::with(['seller.user', 'seller.businessDetail', 'contents'])->findOrFail($id);
        $seller = $course->seller;
        $sellerName = $seller?->businessDetail?->business_name ?: ($seller?->user?->name ?: 'Seller');
        $sellerCode = $seller?->seller_code ?: ('DC-SELL-' . str_pad((string) $course->seller_id, 6, '0', STR_PAD_LEFT));

        $orig = (float) $course->price;
        $disc = (float) ($course->discount_price ?? 0);
        $sale = $course->is_free ? 0.0 : (($disc > 0 && $disc < $orig) ? $disc : $orig);

        $curriculum = $course->contents->map(fn ($ct) => [
            'section_title' => $ct->section_title ?: 'Course Curriculum',
            'lecture_title' => $ct->lecture_title ?: 'Lecture',
            'duration'      => $ct->duration ?: 'Self-paced',
            'video_url'     => (string) ($ct->video_url ?: ''),
        ])->values()->all();

        $statusLower = strtolower((string) ($course->status ?: 'pending'));
        $fallbackImg = 'https://images.unsplash.com/photo-1533750349088-cd871a92f312?w=800&auto=format&fit=crop&q=80';

        return [
            'entity'         => 'course',
            'entityLabel'    => 'Course Listing',
            'title'          => $course->title,
            'subtitle'       => (string) ($course->short_description ?? ''),
            'code'           => 'CRS' . str_pad((string) $course->id, 5, '0', STR_PAD_LEFT),
            'statusLabel'    => ucfirst($statusLower),
            'isPending'      => $statusLower === 'pending',
            'isApproved'     => in_array($statusLower, ['approved', 'active'], true),
            'isRejected'     => $statusLower === 'rejected',
            'rejectionNote'  => $course->rejection_reason,
            'badgePrimary'   => $course->category ?: 'General',
            'badgeSecondary' => $course->level ?: 'All Levels',
            'badgesExtra'    => array_values(array_filter([
                $course->language ?: 'English, Hindi',
                count($curriculum) . ' Lecture(s)',
            ])),
            'bannerImage'    => $this->normalizeMediaUrl($course->cover_image ?: $course->thumbnail, $fallbackImg),
            'priceLabel'     => 'Course Price',
            'priceValue'     => $sale <= 0 ? 'Free' : ('₹' . number_format($sale)),
            'origPriceValue' => ($orig > $sale) ? ('₹' . number_format($orig)) : '',
            'submittedAt'    => $course->created_at ? $course->created_at->format('d M Y, h:i A') : '-',
            'approvedAt'     => $course->approved_at ? $course->approved_at->format('d M Y, h:i A') : null,
            'shortSummary'   => (string) ($course->short_description ?? ''),
            'fullDescription'=> trim(strip_tags((string) ($course->description ?: ($course->short_description ?: 'No detailed description provided.')))),
            'videoUrl'       => (string) ($course->video_url ?? ''),
            'gallery'        => [],
            'curriculum'     => $curriculum,
            'highlightsTitle'=> 'Course Delivery & Enrollment Settings',
            'highlights'     => [
                'Access Type: ' . ($course->access_type ?: 'Lifetime Access'),
                'Certificate Included: ' . ($course->certificate_included === false ? 'No' : 'Yes'),
                'Q&A / Instructor Support: ' . ($course->qa_enabled === false ? 'Disabled' : 'Enabled'),
                'Course Slug: /course/' . ($course->slug ?: $course->id),
            ],
            'detailsGrid'    => [
                ['label' => 'Category', 'value' => $course->category ?: '-'],
                ['label' => 'Subcategory', 'value' => $course->sub_category ?: '-'],
                ['label' => 'Difficulty Level', 'value' => $course->level ?: 'All Levels'],
                ['label' => 'Language', 'value' => $course->language ?: 'English, Hindi'],
                ['label' => 'Access Type', 'value' => $course->access_type ?: 'Lifetime Access'],
                ['label' => 'Certificate Included', 'value' => $course->certificate_included === false ? 'No' : 'Yes'],
                ['label' => 'Q&A Support', 'value' => $course->qa_enabled === false ? 'No' : 'Yes'],
                ['label' => 'Total Lectures', 'value' => (string) count($curriculum)],
            ],
            'sellerCard'     => [
                'id'     => $seller?->id,
                'name'   => $sellerName,
                'code'   => $sellerCode,
                'email'  => $seller?->user?->email ?: '-',
                'phone'  => $seller?->businessDetail?->business_phone ?: ($seller?->user?->phone ?: '-'),
                'city'   => $seller?->businessDetail?->city ?: ($seller?->user?->city ?: 'India'),
                'avatar' => $this->resolveSellerAvatar($seller, $sellerName),
                'url'    => $seller ? route('admin.sellers.show', $seller->id) : null,
            ],
            'approveUrl'     => route('admin.catalog.courses.approve', $course->id),
            'rejectUrl'      => route('admin.catalog.courses.reject', $course->id),
            'rejectNeedsReason' => true,
            'catalogUrl'     => route('admin.catalog.courses', ['tab' => 'pending']),
            'catalogLabel'   => 'Open Courses Management',
        ];
    }

    protected function buildServicePayload(int $id): array
    {
        $service = Service::with(['seller.user', 'seller.businessDetail'])->findOrFail($id);
        $seller = $service->seller;
        $sellerName = $seller?->businessDetail?->business_name ?: ($seller?->user?->name ?: 'Seller');
        $sellerCode = $seller?->seller_code ?: ('DC-SELL-' . str_pad((string) $service->seller_id, 6, '0', STR_PAD_LEFT));
        $statusLower = strtolower((string) ($service->status ?: 'pending'));
        $fallbackImg = 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=800&auto=format&fit=crop&q=80';

        $features = is_array($service->package_features)
            ? array_values(array_filter($service->package_features))
            : (is_string($service->package_features) ? array_values(array_filter(array_map('trim', explode("\n", $service->package_features)))) : []);

        $tags = is_array($service->tags)
            ? array_values(array_filter($service->tags))
            : (is_string($service->tags) ? array_values(array_filter(array_map('trim', explode(',', $service->tags)))) : []);

        $gallery = collect(is_array($service->gallery) ? $service->gallery : [])
            ->filter()
            ->map(fn ($img) => $this->normalizeMediaUrl((string) $img, $fallbackImg))
            ->values()
            ->all();

        return [
            'entity'         => 'service',
            'entityLabel'    => 'Service Listing',
            'title'          => $service->title,
            'subtitle'       => (string) ($service->short_description ?? ''),
            'code'           => 'SRV' . str_pad((string) $service->id, 5, '0', STR_PAD_LEFT),
            'statusLabel'    => ucfirst($statusLower),
            'isPending'      => $statusLower === 'pending',
            'isApproved'     => in_array($statusLower, ['approved', 'active'], true),
            'isRejected'     => $statusLower === 'rejected',
            'rejectionNote'  => $service->rejection_reason,
            'badgePrimary'   => $service->category ?: 'Professional Service',
            'badgeSecondary' => $service->package_name ?: 'Standard Package',
            'badgesExtra'    => array_values(array_merge([
                'Delivery: ' . ($service->delivery_days ?: 3) . ' day(s)',
            ], array_slice($tags, 0, 4))),
            'bannerImage'    => $this->normalizeMediaUrl($service->cover_image ?: $service->thumbnail, $fallbackImg),
            'priceLabel'     => 'Service Package Price',
            'priceValue'     => '₹' . number_format((float) $service->price),
            'origPriceValue' => '',
            'submittedAt'    => $service->created_at ? $service->created_at->format('d M Y, h:i A') : '-',
            'approvedAt'     => $service->approved_at ? $service->approved_at->format('d M Y, h:i A') : null,
            'shortSummary'   => (string) ($service->short_description ?? ''),
            'fullDescription'=> trim(strip_tags((string) ($service->description ?: ($service->short_description ?: 'No detailed service description provided.')))),
            'videoUrl'       => (string) ($service->video_url ?? ''),
            'gallery'        => $gallery,
            'curriculum'     => [],
            'highlightsTitle'=> 'Included Deliverables & Service Features',
            'highlights'     => $features,
            'detailsGrid'    => [
                ['label' => 'Category', 'value' => $service->category ?: '-'],
                ['label' => 'Package Name', 'value' => $service->package_name ?: 'Standard Package'],
                ['label' => 'Delivery Turnaround', 'value' => ($service->delivery_days ?: 3) . ' day(s)'],
                ['label' => 'Price', 'value' => '₹' . number_format((float) $service->price)],
                ['label' => 'Buyer Requirements', 'value' => $service->buyer_requirements ?: 'None specified'],
                ['label' => 'Tags', 'value' => !empty($tags) ? implode(', ', $tags) : '-'],
                ['label' => 'Featured Status', 'value' => $service->is_featured ? 'Yes' : 'No'],
            ],
            'sellerCard'     => [
                'id'     => $seller?->id,
                'name'   => $sellerName,
                'code'   => $sellerCode,
                'email'  => $seller?->user?->email ?: '-',
                'phone'  => $seller?->businessDetail?->business_phone ?: ($seller?->user?->phone ?: '-'),
                'city'   => $seller?->businessDetail?->city ?: ($seller?->user?->city ?: 'India'),
                'avatar' => $this->resolveSellerAvatar($seller, $sellerName),
                'url'    => $seller ? route('admin.sellers.show', $seller->id) : null,
            ],
            'approveUrl'     => route('admin.catalog.services.approve', $service->id),
            'rejectUrl'      => route('admin.catalog.services.reject', $service->id),
            'rejectNeedsReason' => false,
            'catalogUrl'     => route('admin.catalog.services', ['status' => 'pending']),
            'catalogLabel'   => 'Open Services Management',
        ];
    }

    protected function buildBusinessPayload(int $id): array
    {
        $listing = BusinessListing::with(['seller.user', 'seller.businessDetail'])->findOrFail($id);
        $seller = $listing->seller;
        $ownerName = $seller?->user?->name ?: 'Business Owner';
        $sellerCode = $seller?->seller_code ?: ('DC-SELL-' . str_pad((string) $listing->seller_id, 6, '0', STR_PAD_LEFT));
        $statusLower = strtolower((string) ($listing->status ?: 'pending'));
        $fallbackImg = 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800&auto=format&fit=crop&q=80';

        $features = is_array($listing->features)
            ? array_values(array_filter($listing->features))
            : (is_string($listing->features) ? array_values(array_filter(array_map('trim', explode(',', $listing->features)))) : []);

        $gallery = collect(is_array($listing->gallery) ? $listing->gallery : [])
            ->filter()
            ->map(fn ($img) => $this->normalizeMediaUrl((string) $img, $fallbackImg))
            ->values()
            ->all();

        $fullAddress = implode(', ', array_filter([
            $listing->address,
            $listing->landmark,
            $listing->area,
            $listing->city,
            $listing->state ? ($listing->pincode ? $listing->state . ' - ' . $listing->pincode : $listing->state) : $listing->pincode,
        ]));

        return [
            'entity'         => 'business',
            'entityLabel'    => 'Business Listing',
            'title'          => $listing->business_name,
            'subtitle'       => $listing->tagline ?: ($listing->sub_category ?: ($listing->category ?: '')),
            'code'           => 'BL' . str_pad((string) $listing->id, 5, '0', STR_PAD_LEFT),
            'statusLabel'    => ucfirst($statusLower),
            'isPending'      => $statusLower === 'pending',
            'isApproved'     => in_array($statusLower, ['approved', 'active'], true),
            'isRejected'     => $statusLower === 'rejected',
            'rejectionNote'  => $listing->rejection_reason,
            'badgePrimary'   => $listing->category ?: 'Business Directory',
            'badgeSecondary' => $listing->listing_type ?: ($listing->plan_name ?: 'Standard Listing'),
            'badgesExtra'    => array_values(array_filter([
                $listing->sub_category ?: null,
                $listing->city ?: null,
            ])),
            'bannerImage'    => $this->normalizeMediaUrl($listing->cover_image ?: $listing->logo, $fallbackImg),
            'priceLabel'     => 'Listing Plan / Fee',
            'priceValue'     => (float) ($listing->plan_price ?? 0) > 0 ? ('₹' . number_format((float) $listing->plan_price)) : ($listing->plan_name ?: 'Free Listing'),
            'origPriceValue' => '',
            'submittedAt'    => $listing->created_at ? $listing->created_at->format('d M Y, h:i A') : '-',
            'approvedAt'     => $listing->approved_at ? $listing->approved_at->format('d M Y, h:i A') : null,
            'shortSummary'   => (string) ($listing->tagline ?? ''),
            'fullDescription'=> trim(strip_tags((string) ($listing->description ?: 'No business overview provided.'))),
            'videoUrl'       => (string) ($listing->video_url ?? ''),
            'gallery'        => $gallery,
            'curriculum'     => [],
            'highlightsTitle'=> 'Business Facilities & Key Highlights',
            'highlights'     => $features,
            'detailsGrid'    => [
                ['label' => 'Business Category', 'value' => $listing->category ?: '-'],
                ['label' => 'Sub Category', 'value' => $listing->sub_category ?: '-'],
                ['label' => 'Listing Type', 'value' => $listing->listing_type ?: 'Standard'],
                ['label' => 'Plan Name', 'value' => $listing->plan_name ?: 'Free Listing'],
                ['label' => 'Contact Phone', 'value' => $listing->phone ?: '-'],
                ['label' => 'WhatsApp Number', 'value' => $listing->whatsapp_number ?: '-'],
                ['label' => 'Email Address', 'value' => $listing->email ?: '-'],
                ['label' => 'Website URL', 'value' => $listing->website ?: '-'],
                ['label' => 'Established Year', 'value' => $listing->established_year ? (string) $listing->established_year : '-'],
                ['label' => 'Team Size / Staff', 'value' => $listing->employees_count ? (string) $listing->employees_count : '-'],
                ['label' => 'Full Address', 'value' => $fullAddress ?: ($listing->city ?: 'N/A')],
            ],
            'sellerCard'     => [
                'id'     => $seller?->id,
                'name'   => $ownerName,
                'code'   => $sellerCode,
                'email'  => $listing->email ?: ($seller?->user?->email ?: '-'),
                'phone'  => $listing->phone ?: ($seller?->user?->phone ?: '-'),
                'city'   => $listing->city ?: ($seller?->businessDetail?->city ?: 'India'),
                'avatar' => $this->normalizeMediaUrl($listing->logo, $this->resolveSellerAvatar($seller, $listing->business_name)),
                'url'    => $seller ? route('admin.sellers.show', $seller->id) : null,
            ],
            'approveUrl'     => route('admin.catalog.listings.approve', $listing->id),
            'rejectUrl'      => route('admin.catalog.listings.reject', $listing->id),
            'rejectNeedsReason' => false,
            'catalogUrl'     => route('admin.catalog.listings', ['status' => 'pending']),
            'catalogLabel'   => 'Open Business Listings',
        ];
    }

    protected function buildProductPayload(int $id): array
    {
        $product = Product::with(['seller.user', 'seller.businessDetail'])->findOrFail($id);
        $seller = $product->seller;
        $sellerName = $seller?->businessDetail?->business_name ?: ($seller?->user?->name ?: 'Seller');
        $sellerCode = $seller?->seller_code ?: ('DC-SELL-' . str_pad((string) $product->seller_id, 6, '0', STR_PAD_LEFT));
        $statusLower = strtolower((string) ($product->status ?: 'pending'));
        $fallbackImg = 'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=800&auto=format&fit=crop&q=80';

        $gallery = collect(is_array($product->gallery) ? $product->gallery : [])
            ->filter()
            ->map(fn ($img) => $this->normalizeMediaUrl((string) $img, $fallbackImg))
            ->values()
            ->all();

        $price = (float) $product->price;
        $mrp = (float) ($product->mrp ?? 0);

        return [
            'entity'         => 'product',
            'entityLabel'    => 'Product Listing',
            'title'          => $product->title,
            'subtitle'       => ucfirst((string) ($product->product_type ?: 'Digital')) . ' Product · ' . ($product->category ?: 'General'),
            'code'           => $product->sku ?: ('PRD' . str_pad((string) $product->id, 5, '0', STR_PAD_LEFT)),
            'statusLabel'    => ucfirst($statusLower),
            'isPending'      => $statusLower === 'pending',
            'isApproved'     => in_array($statusLower, ['approved', 'active'], true),
            'isRejected'     => $statusLower === 'rejected',
            'rejectionNote'  => $product->rejection_reason,
            'badgePrimary'   => $product->category ?: 'General',
            'badgeSecondary' => ucfirst((string) ($product->product_type ?: 'Digital')),
            'badgesExtra'    => array_values(array_filter([
                $product->sku ? 'SKU: ' . $product->sku : null,
                $product->stock_quantity !== null ? ('Stock: ' . $product->stock_quantity) : 'Instant Access',
            ])),
            'bannerImage'    => $this->normalizeMediaUrl($product->cover_image ?: $product->thumbnail, $fallbackImg),
            'priceLabel'     => 'Selling Price',
            'priceValue'     => '₹' . number_format($price),
            'origPriceValue' => ($mrp > $price) ? ('₹' . number_format($mrp)) : '',
            'submittedAt'    => $product->created_at ? $product->created_at->format('d M Y, h:i A') : '-',
            'approvedAt'     => $product->approved_at ? $product->approved_at->format('d M Y, h:i A') : null,
            'shortSummary'   => '',
            'fullDescription'=> trim(strip_tags((string) ($product->description ?: 'No detailed product description provided.'))),
            'videoUrl'       => (string) ($product->video_url ?? ''),
            'gallery'        => $gallery,
            'curriculum'     => [],
            'highlightsTitle'=> 'Fulfillment & Shipping Summary',
            'highlights'     => array_values(array_filter([
                'Format: ' . ucfirst((string) ($product->product_type ?: 'Digital')),
                $product->shipping_details ? 'Shipping / Delivery: ' . $product->shipping_details : null,
                $product->weight_grams ? 'Package Weight: ' . $product->weight_grams . 'g' : null,
            ])),
            'detailsGrid'    => [
                ['label' => 'Category', 'value' => $product->category ?: '-'],
                ['label' => 'Product Type', 'value' => ucfirst((string) ($product->product_type ?: 'Digital'))],
                ['label' => 'SKU / Code', 'value' => $product->sku ?: ('PRD' . str_pad((string) $product->id, 5, '0', STR_PAD_LEFT))],
                ['label' => 'Selling Price', 'value' => '₹' . number_format($price)],
                ['label' => 'Original MRP', 'value' => $mrp > 0 ? '₹' . number_format($mrp) : '-'],
                ['label' => 'Stock Quantity', 'value' => $product->stock_quantity !== null ? (string) $product->stock_quantity : 'Unlimited'],
                ['label' => 'Weight (Grams)', 'value' => $product->weight_grams ? $product->weight_grams . ' g' : '-'],
                ['label' => 'Shipping / Delivery', 'value' => $product->shipping_details ?: 'Instant Digital / Standard Delivery'],
                ['label' => 'Featured Status', 'value' => $product->is_featured ? 'Yes' : 'No'],
            ],
            'sellerCard'     => [
                'id'     => $seller?->id,
                'name'   => $sellerName,
                'code'   => $sellerCode,
                'email'  => $seller?->user?->email ?: '-',
                'phone'  => $seller?->businessDetail?->business_phone ?: ($seller?->user?->phone ?: '-'),
                'city'   => $seller?->businessDetail?->city ?: ($seller?->user?->city ?: 'India'),
                'avatar' => $this->resolveSellerAvatar($seller, $sellerName),
                'url'    => $seller ? route('admin.sellers.show', $seller->id) : null,
            ],
            'approveUrl'     => route('admin.catalog.products.approve', $product->id),
            'rejectUrl'      => route('admin.catalog.products.reject', $product->id),
            'rejectNeedsReason' => false,
            'catalogUrl'     => route('admin.catalog.products', ['status' => 'pending']),
            'catalogLabel'   => 'Open Products Management',
        ];
    }
}
