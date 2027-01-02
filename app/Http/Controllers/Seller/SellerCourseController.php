<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseContent;
use App\Models\ElearnCourse;
use App\Models\InstituteCourse;
use App\Models\Seller;
use App\Services\SellerLegacyDataService;
use App\Traits\HandlesSellerMediaUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerCourseController extends Controller
{
    use HandlesSellerMediaUploads;

    private function getSeller(): ?Seller
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        return SellerLegacyDataService::resolveSellerForUser($user);
    }

    public function index(Request $request): View|\Illuminate\Http\JsonResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $search = trim((string) $request->query('search', ''));
        $statusFilter = strtolower(trim((string) $request->query('status', 'all')));

        $allCourses = SellerLegacyDataService::getUnifiedCourses($seller);

        $approvedTotal = $allCourses->filter(fn ($c) => strtolower((string) ($c->status ?? '')) === 'approved')->count();
        $pendingTotal = $allCourses->filter(fn ($c) => strtolower((string) ($c->status ?? '')) === 'pending')->count();
        $rejectedTotal = $allCourses->filter(fn ($c) => strtolower((string) ($c->status ?? '')) === 'rejected')->count();

        $courseStats = [
            'total'    => $allCourses->count(),
            'live'     => $approvedTotal,
            'approved' => $approvedTotal,
            'pending'  => $pendingTotal,
            'rejected' => $rejectedTotal,
        ];

        $filteredCourses = $allCourses;
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $filteredCourses = $filteredCourses->filter(function ($c) use ($needle) {
                return str_contains(mb_strtolower(($c->title ?? '') . ' ' . ($c->category ?? '') . ' ' . ($c->short_description ?? '') . ' ' . ($c->rejection_reason ?? '')), $needle);
            })->values();
        }
        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $normalizedStatus = in_array($statusFilter, ['live', 'active', 'published'], true) ? 'approved' : $statusFilter;
            $filteredCourses = $filteredCourses->filter(fn ($c) => strtolower((string) ($c->status ?? '')) === $normalizedStatus)->values();
        }

        $perPage = 10;
        $page = max(1, (int) $request->query('page', 1));
        $courses = new LengthAwarePaginator(
            $filteredCourses->forPage($page, $perPage)->values(),
            $filteredCourses->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $buyersMap = SellerLegacyDataService::getCourseBuyersSummaryMap($courses->items());
        foreach ($courses->items() as $courseItem) {
            $bKey = strtolower((string) ($courseItem->source ?? 'catalog')) . ':' . (int) ($courseItem->id ?? 0);
            $courseItem->buyers_summary = $buyersMap[$bKey] ?? [
                'course_title'      => $courseItem->title ?? 'Course',
                'buyers_count'      => 0,
                'completed_count'   => 0,
                'total_business'    => 0,
                'commission_rate'   => 30,
                'commission_amount' => 0,
                'net_earning'       => 0,
                'buyers'            => [],
            ];
        }

        if ($request->query('format') === 'json' || $request->wantsJson()) {
            return response()->json([
                'stats'     => $courseStats,
                'synced_at' => now()->format('d M Y, h:i:s A'),
                'items'     => collect($courses->items())->map(function ($c) {
                    return [
                        'key'               => ($c->source ?? 'catalog') . '-' . ($c->id ?? 0),
                        'status'            => strtolower((string) ($c->status ?? 'pending')),
                        'is_live'           => strtolower((string) ($c->status ?? '')) === 'approved',
                        'rejection_reason'  => (string) ($c->rejection_reason ?? ''),
                        'submitted_at'      => !empty($c->created_at) ? \Carbon\Carbon::parse($c->created_at)->format('d M Y, h:i A') : '—',
                        'approved_at'       => !empty($c->approved_at) ? \Carbon\Carbon::parse($c->approved_at)->format('d M Y, h:i A') : null,
                    ];
                })->values(),
            ]);
        }

        return view('seller.courses.index', compact('seller', 'courses', 'courseStats', 'search', 'statusFilter'));
    }

    public function create(): View
    {
        $seller = $this->getSeller();
        return view('seller.courses.create', compact('seller'));
    }

    public function store(Request $request): RedirectResponse
    {
        $seller = $this->getSeller();

        $validated = $request->validate([
            'title'                => ['required', 'string', 'max:255'],
            'category'             => ['required', 'string', 'max:100'],
            'language'             => ['required', 'string', 'max:50'],
            'level'                => ['required', 'string', 'max:50'],
            'short_description'    => ['nullable', 'string', 'max:500'],
            'description'          => ['nullable', 'string'],
            'thumbnail'            => ['nullable', 'string', 'max:255'],
            'is_free'              => ['nullable', 'boolean'],
            'price'                => ['nullable', 'numeric', 'min:0'],
            'discount_price'       => ['nullable', 'numeric', 'min:0'],
            'access_type'          => ['required', 'string', 'max:50'],
            'certificate_included' => ['nullable', 'boolean'],
            'qa_enabled'           => ['nullable', 'boolean'],
            'sections'             => ['nullable', 'array'],
            // Contact & Campus Location fields
            'business_name'        => ['nullable', 'string', 'max:255'],
            'phone'                => ['nullable', 'string', 'max:30'],
            'whatsapp_number'      => ['nullable', 'string', 'max:30'],
            'email'                => ['nullable', 'string', 'max:100'],
            'website'              => ['nullable', 'string', 'max:255'],
            'address'              => ['nullable', 'string', 'max:500'],
            'area'                 => ['nullable', 'string', 'max:150'],
            'landmark'             => ['nullable', 'string', 'max:255'],
            'city'                 => ['nullable', 'string', 'max:100'],
            'state'                => ['nullable', 'string', 'max:100'],
            'pincode'              => ['nullable', 'string', 'max:20'],
        ]);

        $isFree = $request->boolean('is_free');
        $price = $isFree ? 0.00 : (float) ($validated['price'] ?? 0.00);

        // Process media uploads (badge/thumbnail, cover banner, promo video, gallery)
        $media = $this->processMediaUploads($request, 'course');

        $course = $seller->courses()->create([
            'title'                => $validated['title'],
            'slug'                 => Str::slug($validated['title']) . '-' . Str::random(5),
            'category'             => $validated['category'],
            'language'             => $validated['language'],
            'level'                => $validated['level'],
            'short_description'    => $validated['short_description'] ?? null,
            'description'          => $validated['description'] ?? null,
            'thumbnail'            => $media['thumbnail'],
            'cover_image'          => $media['cover_image'],
            'video_url'            => $media['video_url'],
            'gallery'              => $media['gallery'],
            'is_free'              => $isFree,
            'price'                => $price,
            'discount_price'       => $validated['discount_price'] ?? null,
            'access_type'          => $validated['access_type'],
            'certificate_included' => $request->boolean('certificate_included', true),
            'qa_enabled'           => $request->boolean('qa_enabled', true),
            'status'               => 'pending',
        ]);

        // Save sections / lectures if provided
        if (!empty($validated['sections']) && is_array($validated['sections'])) {
            $order = 1;
            foreach ($validated['sections'] as $item) {
                if (!empty($item['lecture_title'])) {
                    CourseContent::create([
                        'course_id'     => $course->id,
                        'section_title' => $item['section_title'] ?? '1. Introduction',
                        'lecture_title' => $item['lecture_title'],
                        'duration'      => $item['duration'] ?? '10:00',
                        'video_url'     => $item['video_url'] ?? null,
                        'sort_order'    => $order++,
                    ]);
                }
            }
        }

        // Sync Instructor Campus Location to Seller's Business Profile & Directory Listing
        try {
            if ($seller && ($request->filled('business_name') || $request->filled('address') || $request->filled('city') || $request->filled('phone') || $request->filled('area'))) {
                $bName = trim($request->input('business_name')) ?: ($seller->businessDetail?->business_name ?: ($seller->user?->name . ' Academy'));

                $detailData = [
                    'business_name'   => $bName,
                    'business_phone'  => $request->input('phone', $seller->businessDetail?->business_phone),
                    'business_email'  => $request->input('email', $seller->businessDetail?->business_email),
                    'website'         => $request->input('website', $seller->businessDetail?->website),
                    'address'         => $request->input('address', $seller->businessDetail?->address),
                    'city'            => $request->input('city', $seller->businessDetail?->city),
                    'state'           => $request->input('state', $seller->businessDetail?->state),
                    'pincode'         => $request->input('pincode', $seller->businessDetail?->pincode),
                ];
                if (\Illuminate\Support\Facades\Schema::hasColumn('seller_business_details', 'area')) {
                    $detailData['area'] = $request->input('area', $seller->businessDetail?->area);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('seller_business_details', 'landmark')) {
                    $detailData['landmark'] = $request->input('landmark', $seller->businessDetail?->landmark);
                }

                $seller->businessDetail()->updateOrCreate(
                    ['seller_id' => $seller->id],
                    $detailData
                );

                // Update or create active business listing for this seller
                $listing = $seller->businessListings()->first();
                $listingData = [
                    'business_name'   => $bName,
                    'phone'           => $request->input('phone', $listing?->phone),
                    'whatsapp_number' => $request->input('whatsapp_number', $listing?->whatsapp_number),
                    'email'           => $request->input('email', $listing?->email),
                    'website'         => $request->input('website', $listing?->website),
                    'address'         => $request->input('address', $listing?->address),
                    'city'            => $request->input('city', $listing?->city),
                    'state'           => $request->input('state', $listing?->state),
                    'pincode'         => $request->input('pincode', $listing?->pincode),
                    'status'          => 'approved',
                ];

                if (\Illuminate\Support\Facades\Schema::hasColumn('business_listings', 'area')) {
                    $listingData['area'] = $request->input('area', $listing?->area);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('business_listings', 'landmark')) {
                    $listingData['landmark'] = $request->input('landmark', $listing?->landmark);
                }

                if (\Illuminate\Support\Facades\Schema::hasColumn('business_listings', 'latitude')) {
                    $listingData['latitude'] = $request->input('latitude', $listing?->latitude);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn('business_listings', 'longitude')) {
                    $listingData['longitude'] = $request->input('longitude', $listing?->longitude);
                }

                if ($listing) {
                    $listing->update($listingData);
                } else {
                    $listingData['slug'] = Str::slug($bName) . '-' . Str::random(5);
                    $listingData['category'] = 'Educational Institute';
                    $listingData['listing_type'] = 'Coaching & Academy';
                    $listingData['tagline'] = 'Certified coaching & courses institute';
                    $listingData['description'] = 'Offering practical offline and online education courses.';
                    $seller->businessListings()->create($listingData);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Course business location sync skipped: ' . $e->getMessage());
        }

        return redirect()->route('seller.courses.index')->with('success', 'Course submitted successfully! It has been submitted for admin approval and will appear on the marketplace once approved.');
    }

    private function resolveOwnedCourse(Seller $seller, int $id, string $source = 'catalog'): ?object
    {
        $source = strtolower(trim($source));

        if ($source === 'elearn' && \Illuminate\Support\Facades\Schema::hasTable('dc_elearn_course')) {
            $ec = ElearnCourse::find($id);
            if ($ec && in_array((int) $ec->tutor_id, SellerLegacyDataService::relatedTutorIds($seller), true)) {
                return (object) ['source' => 'elearn', 'model' => $ec];
            }
            return null;
        }

        if ($source === 'institute' && \Illuminate\Support\Facades\Schema::hasTable('dc_affiliate_institute_course')) {
            $ic = InstituteCourse::find($id);
            if ($ic) {
                $affIds = SellerLegacyDataService::relatedAffiliateIds($seller);
                $emails = SellerLegacyDataService::sellerEmails($seller);
                $names = SellerLegacyDataService::sellerNames($seller);
                $owns = in_array((int) $ic->affiliate_id, $affIds, true)
                    || (!empty($ic->email) && in_array(strtolower(trim((string) $ic->email)), $emails, true))
                    || (!empty($ic->course_by) && in_array(strtolower(trim((string) $ic->course_by)), $names, true));
                if ($owns) {
                    return (object) ['source' => 'institute', 'model' => $ic];
                }
            }
            return null;
        }

        $sellerIds = SellerLegacyDataService::relatedSellerIds($seller);
        $course = Course::with('contents')->whereIn('seller_id', $sellerIds)->find($id);
        if ($course) {
            return (object) ['source' => 'catalog', 'model' => $course];
        }

        return null;
    }

    public function edit(Request $request, int $id): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $source = strtolower(trim((string) $request->query('source', 'catalog')));
        $resolved = $this->resolveOwnedCourse($seller, $id, $source);
        if (!$resolved) {
            abort(404, 'Course not found.');
        }

        $model = $resolved->model;
        $actualSource = $resolved->source;

        if ($actualSource === 'elearn') {
            $courseForm = (object) [
                'id'                   => $model->id,
                'source'               => 'elearn',
                'title'                => $model->course_name,
                'category'             => $model->category ?: 'General Education',
                'level'                => $model->course_level ?? 'All Levels',
                'language'             => $model->course_language ?? 'English, Hindi',
                'short_description'    => $model->short_desc ?? '',
                'description'          => $model->course_desc ?? '',
                'thumbnail'            => $model->thumbnail_url,
                'cover_image'          => $model->thumbnail_url,
                'video_url'            => $model->promo_video ?? ($model->video_url ?? ''),
                'is_free'              => (float) ($model->price ?? 0) <= 0,
                'price'                => (float) ($model->original_price > 0 ? $model->original_price : ($model->price ?? 0)),
                'discount_price'       => ($model->original_price > $model->price && $model->price > 0) ? (float) $model->price : null,
                'access_type'          => 'lifetime',
                'certificate_included' => true,
                'qa_enabled'           => true,
                'status'               => in_array(strtolower((string) $model->status), ['active', 'approved'], true) ? 'approved' : (string) ($model->status ?: 'pending'),
                'rejection_reason'     => $model->rejection_reason ?? null,
            ];
            $contents = collect();
        } elseif ($actualSource === 'institute') {
            $courseForm = (object) [
                'id'                   => $model->id,
                'source'               => 'institute',
                'title'                => $model->course_name,
                'category'             => 'Institute Training',
                'level'                => $model->duration ?: 'All Levels',
                'language'             => $model->course_language ?: 'English, Hindi',
                'short_description'    => strip_tags((string) ($model->course_desc ?? '')),
                'description'          => $model->course_desc ?? '',
                'thumbnail'            => $model->thumbnail_url,
                'cover_image'          => $model->thumbnail_url,
                'video_url'            => '',
                'is_free'              => (float) ($model->price ?? 0) <= 0,
                'price'                => (float) ($model->course_price ?: ($model->price ?? 0)),
                'discount_price'       => ($model->course_discount_price > 0) ? (float) $model->course_discount_price : null,
                'access_type'          => 'lifetime',
                'certificate_included' => true,
                'qa_enabled'           => true,
                'status'               => 'approved',
                'rejection_reason'     => null,
            ];
            $contents = collect();
        } else {
            $courseForm = $model;
            $contents = $model->contents ?? collect();
        }

        return view('seller.courses.edit', [
            'seller'     => $seller,
            'course'     => $courseForm,
            'source'     => $actualSource,
            'contents'   => $contents,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $source = strtolower(trim((string) $request->input('source', 'catalog')));
        $resolved = $this->resolveOwnedCourse($seller, $id, $source);
        if (!$resolved) {
            abort(404, 'Course not found.');
        }

        $validated = $request->validate([
            'title'                => ['required', 'string', 'max:255'],
            'category'             => ['required', 'string', 'max:100'],
            'language'             => ['required', 'string', 'max:50'],
            'level'                => ['required', 'string', 'max:50'],
            'short_description'    => ['nullable', 'string', 'max:500'],
            'description'          => ['nullable', 'string'],
            'thumbnail'            => ['nullable', 'string', 'max:500'],
            'cover_image'          => ['nullable', 'string', 'max:500'],
            'video_url'            => ['nullable', 'string', 'max:500'],
            'is_free'              => ['nullable', 'boolean'],
            'price'                => ['nullable', 'numeric', 'min:0'],
            'discount_price'       => ['nullable', 'numeric', 'min:0'],
            'access_type'          => ['required', 'string', 'max:50'],
            'certificate_included' => ['nullable', 'boolean'],
            'qa_enabled'           => ['nullable', 'boolean'],
            'sections'             => ['nullable', 'array'],
        ]);

        $isFree = $request->boolean('is_free');
        $price = $isFree ? 0.00 : (float) ($validated['price'] ?? 0.00);
        $model = $resolved->model;

        if ($resolved->source === 'elearn') {
            $update = [
                'course_name'     => $validated['title'],
                'course_level'    => $validated['level'],
                'course_language' => $validated['language'],
                'short_desc'      => $validated['short_description'] ?? '',
                'course_desc'     => $validated['description'] ?? ($validated['short_description'] ?? ''),
                'original_price'  => $price,
                'price'           => (!$isFree && !empty($validated['discount_price'])) ? (float) $validated['discount_price'] : $price,
            ];
            if ($request->boolean('resubmit_for_approval') || strtolower((string) $model->status) === 'rejected') {
                $update['status'] = 'pending';
            }
            $model->update($update);

            return redirect()->route('seller.courses.index')->with('success', "Course '{$validated['title']}' updated successfully!");
        }

        if ($resolved->source === 'institute') {
            $model->update([
                'course_name'           => $validated['title'],
                'course_language'       => $validated['language'],
                'course_desc'           => $validated['description'] ?? ($validated['short_description'] ?? ''),
                'course_price'          => $price,
                'course_discount_price' => (!$isFree && !empty($validated['discount_price'])) ? (float) $validated['discount_price'] : 0,
                'course_final_amount'   => (!$isFree && !empty($validated['discount_price'])) ? (float) $validated['discount_price'] : $price,
            ]);

            return redirect()->route('seller.courses.index')->with('success', "Course '{$validated['title']}' updated successfully!");
        }

        // Modern Catalog Course update
        $media = $this->processMediaUploads($request, 'course');
        $rawThumb = trim((string) ($validated['thumbnail'] ?? ''));
        $rawCover = trim((string) ($validated['cover_image'] ?? ''));
        $rawVideo = trim((string) ($validated['video_url'] ?? ''));

        $finalThumbnail = $media['thumbnail'] ?: ($rawThumb !== '' ? $rawThumb : $model->getRawOriginal('thumbnail'));
        $finalCover = $media['cover_image'] ?: ($rawCover !== '' ? $rawCover : ($model->getRawOriginal('cover_image') ?: $finalThumbnail));
        $finalVideo = $media['video_url'] ?: ($rawVideo !== '' ? $rawVideo : $model->getRawOriginal('video_url'));

        $newStatus = $model->status ?: 'pending';
        $approvedAt = $model->approved_at;
        $approvedBy = $model->approved_by;
        $rejectionReason = $model->rejection_reason;

        if ($request->boolean('resubmit_for_approval') || strtolower((string) $model->status) === 'rejected') {
            $newStatus = 'pending';
            $approvedAt = null;
            $approvedBy = null;
            $rejectionReason = null;
        }

        $model->update([
            'title'                => $validated['title'],
            'category'             => $validated['category'],
            'language'             => $validated['language'],
            'level'                => $validated['level'],
            'short_description'    => $validated['short_description'] ?? null,
            'description'          => $validated['description'] ?? null,
            'thumbnail'            => $finalThumbnail,
            'cover_image'          => $finalCover,
            'video_url'            => $finalVideo,
            'gallery'              => !empty($media['gallery']) ? $media['gallery'] : $model->gallery,
            'is_free'              => $isFree,
            'price'                => $price,
            'discount_price'       => $isFree ? null : ($validated['discount_price'] ?? null),
            'access_type'          => $validated['access_type'],
            'certificate_included' => $request->boolean('certificate_included'),
            'qa_enabled'           => $request->boolean('qa_enabled'),
            'status'               => $newStatus,
            'approved_at'          => $approvedAt,
            'approved_by'          => $approvedBy,
            'rejection_reason'     => $rejectionReason,
        ]);

        if ($request->has('sections_submitted')) {
            CourseContent::where('course_id', $model->id)->delete();
            $sections = $request->input('sections', []);
            if (is_array($sections)) {
                $order = 1;
                foreach ($sections as $item) {
                    $lecTitle = trim((string) ($item['lecture_title'] ?? ''));
                    if ($lecTitle !== '') {
                        CourseContent::create([
                            'course_id'     => $model->id,
                            'section_title' => trim((string) ($item['section_title'] ?? '')) ?: '1. Course Module',
                            'lecture_title' => $lecTitle,
                            'duration'      => trim((string) ($item['duration'] ?? '')) ?: '10:00',
                            'video_url'     => trim((string) ($item['video_url'] ?? '')) ?: null,
                            'sort_order'    => $order++,
                        ]);
                    }
                }
            }
        }

        $msg = $newStatus === 'pending' && $request->boolean('resubmit_for_approval')
            ? "Course '{$validated['title']}' updated and resubmitted for Super Admin approval!"
            : "Course '{$validated['title']}' updated successfully!";

        return redirect()->route('seller.courses.index')->with('success', $msg);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $source = strtolower(trim((string) $request->input('source', 'catalog')));
        $resolved = $this->resolveOwnedCourse($seller, $id, $source);
        if (!$resolved) {
            abort(404, 'Course not found.');
        }

        $model = $resolved->model;
        $title = $resolved->source === 'catalog'
            ? ($model->title ?? 'Course')
            : ($model->course_name ?? 'Course');

        if ($resolved->source === 'catalog') {
            CourseContent::where('course_id', $model->id)->delete();
        }
        $model->delete();

        return redirect()->route('seller.courses.index')->with('success', "Course '{$title}' deleted successfully.");
    }
}

