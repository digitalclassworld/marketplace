<?php

namespace App\Services;

use App\Models\BusinessListing;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\ElearnCourse;
use App\Models\ElearnTutor;
use App\Models\InstituteCourse;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SellerLegacyDataService
{
    private static array $tableExistsCache = [];

    private static function tableExists(string $table): bool
    {
        if (!array_key_exists($table, self::$tableExistsCache)) {
            self::$tableExistsCache[$table] = Schema::hasTable($table);
        }
        return self::$tableExistsCache[$table];
    }

    /**
     * Resolve the active Seller record for an authenticated User across
     * direct relation, matching email/business_email, or Super Admin fallback.
     */
    public static function resolveSellerForUser(?User $user, bool $allowSuperAdminFallback = true): ?Seller
    {
        if (!$user) {
            return null;
        }

        $seller = $user->seller;
        if (!$seller && static::tableExists('sellers')) {
            $seller = Seller::where('user_id', $user->id)->first();
        }

        if (!$seller && static::tableExists('sellers') && !empty($user->email)) {
            $emailLower = strtolower(trim((string) $user->email));
            $seller = Seller::whereHas('user', fn ($q) => $q->whereRaw('LOWER(TRIM(email)) = ?', [$emailLower]))
                ->orWhereHas('businessDetail', fn ($q) => $q->whereRaw('LOWER(TRIM(business_email)) = ?', [$emailLower]))
                ->first();
        }

        if (!$seller && $allowSuperAdminFallback && $user->isSuperAdmin() && static::tableExists('sellers')) {
            $seller = Seller::first();
        }

        if ($seller) {
            $seller->loadMissing(['businessDetail', 'user']);
        }

        return $seller;
    }

    /**
     * Normalized non-empty emails associated with this seller.
     *
     * @return array<int, string>
     */
    public static function sellerEmails(Seller $seller): array
    {
        $seller->loadMissing(['user', 'businessDetail']);

        return array_values(array_unique(array_filter([
            strtolower(trim((string) ($seller->user?->email ?? ''))),
            strtolower(trim((string) ($seller->businessDetail?->business_email ?? ''))),
        ], fn (string $v) => $v !== '')));
    }

    /**
     * Normalized non-empty display/business names for exact matching.
     *
     * @return array<int, string>
     */
    public static function sellerNames(Seller $seller): array
    {
        $seller->loadMissing(['user', 'businessDetail']);

        return array_values(array_unique(array_filter([
            strtolower(trim((string) ($seller->businessDetail?->business_name ?? ''))),
            strtolower(trim((string) ($seller->user?->name ?? ''))),
        ], fn (string $v) => $v !== '')));
    }

    /**
     * All Seller IDs linked to this account (handles split tutor + affiliate migrations).
     *
     * @return array<int, int>
     */
    public static function relatedSellerIds(Seller $seller): array
    {
        $ids = [(int) $seller->id];
        $emails = static::sellerEmails($seller);

        if (!empty($emails) && static::tableExists('sellers')) {
            try {
                $extra = Seller::query()
                    ->whereHas('user', function ($q) use ($emails) {
                        $placeholders = implode(',', array_fill(0, count($emails), '?'));
                        $q->whereRaw("LOWER(TRIM(email)) IN ({$placeholders})", $emails);
                    })
                    ->orWhereHas('businessDetail', function ($q) use ($emails) {
                        $placeholders = implode(',', array_fill(0, count($emails), '?'));
                        $q->whereRaw("LOWER(TRIM(business_email)) IN ({$placeholders})", $emails);
                    })
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                $ids = array_merge($ids, $extra);
            } catch (\Throwable $e) {
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * Resolve legacy dc_elearn_tutor IDs owned by this seller.
     *
     * @return array<int, int>
     */
    public static function relatedTutorIds(Seller $seller): array
    {
        $tutorIds = [];
        $sellerIds = static::relatedSellerIds($seller);
        $emails = static::sellerEmails($seller);
        $names = static::sellerNames($seller);

        // 1. Extract from seller_code convention: DC-SELL-T000117 -> 117
        $codes = [$seller->seller_code];
        if (count($sellerIds) > 1 && static::tableExists('sellers')) {
            $codes = array_merge($codes, Seller::whereIn('id', $sellerIds)->pluck('seller_code')->all());
        }
        foreach (array_filter($codes) as $code) {
            if (preg_match('/^DC-SELL-T0*(\d+)$/i', trim((string) $code), $m)) {
                $tutorIds[] = (int) $m[1];
            }
        }

        // 2. Query migration_id_mappings
        if (static::tableExists('migration_id_mappings')) {
            try {
                $mapped = DB::table('migration_id_mappings')
                    ->whereIn('entity_type', ['seller_tutor', 'tutor'])
                    ->where(function ($q) use ($sellerIds, $emails) {
                        $q->whereIn('new_id', $sellerIds);
                        if (!empty($emails)) {
                            $placeholders = implode(',', array_fill(0, count($emails), '?'));
                            $q->orWhereRaw("LOWER(TRIM(unique_key)) IN ({$placeholders})", $emails);
                        }
                    })
                    ->pluck('old_id')
                    ->all();

                foreach ($mapped as $oldId) {
                    if (is_numeric($oldId)) {
                        $tutorIds[] = (int) $oldId;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // 3. Direct match on dc_elearn_tutor by email or exact name/company_name
        if (static::tableExists('dc_elearn_tutor') && (!empty($emails) || !empty($names))) {
            try {
                $cols = Schema::getColumnListing('dc_elearn_tutor');
                $q = DB::table('dc_elearn_tutor')->where(function ($sub) use ($cols, $emails, $names) {
                    $applied = false;
                    if (!empty($emails) && in_array('email', $cols, true)) {
                        $placeholders = implode(',', array_fill(0, count($emails), '?'));
                        $sub->whereRaw("LOWER(TRIM(COALESCE(email, ''))) IN ({$placeholders})", $emails);
                        $applied = true;
                    }
                    if (!empty($names)) {
                        $placeholders = implode(',', array_fill(0, count($names), '?'));
                        if (in_array('name', $cols, true)) {
                            $method = $applied ? 'orWhereRaw' : 'whereRaw';
                            $sub->{$method}("LOWER(TRIM(COALESCE(name, ''))) IN ({$placeholders})", $names);
                            $applied = true;
                        }
                        if (in_array('company_name', $cols, true)) {
                            $method = $applied ? 'orWhereRaw' : 'whereRaw';
                            $sub->{$method}("LOWER(TRIM(COALESCE(company_name, ''))) IN ({$placeholders})", $names);
                            $applied = true;
                        }
                    }
                    if (!$applied) {
                        $sub->whereRaw('1 = 0');
                    }
                });

                $directIds = $q->pluck('id')->map(fn ($id) => (int) $id)->all();
                $tutorIds = array_merge($tutorIds, $directIds);
            } catch (\Throwable $e) {
            }
        }

        return array_values(array_unique(array_filter($tutorIds, fn ($id) => $id > 0)));
    }

    /**
     * Resolve legacy dc_affiliate IDs owned by this seller.
     *
     * @return array<int, int>
     */
    public static function relatedAffiliateIds(Seller $seller): array
    {
        $affiliateIds = [];
        $sellerIds = static::relatedSellerIds($seller);
        $emails = static::sellerEmails($seller);
        $names = static::sellerNames($seller);

        // 1. From seller's business listings slugs (e.g. "slug-427" -> 427)
        $listings = static::getUnifiedBusinessListings($seller);
        foreach ($listings as $listing) {
            if ($listing->affiliate_id) {
                $affiliateIds[] = (int) $listing->affiliate_id;
            }
        }

        // 2. From seller_code DC-SELL-A000427
        if (preg_match('/^DC-SELL-A0*(\d+)$/i', trim((string) ($seller->seller_code ?? '')), $m)) {
            $affiliateIds[] = (int) $m[1];
        }

        // 3. From migration_id_mappings
        if (static::tableExists('migration_id_mappings')) {
            try {
                $listingIds = $listings->pluck('id')->filter()->all();
                $mapped = DB::table('migration_id_mappings')
                    ->whereIn('entity_type', ['seller_affiliate', 'listing', 'affiliate'])
                    ->where(function ($q) use ($sellerIds, $listingIds, $emails) {
                        $q->whereIn('new_id', $sellerIds);
                        if (!empty($listingIds)) {
                            $q->orWhereIn('new_id', $listingIds);
                        }
                        if (!empty($emails)) {
                            $placeholders = implode(',', array_fill(0, count($emails), '?'));
                            $q->orWhereRaw("LOWER(TRIM(unique_key)) IN ({$placeholders})", $emails);
                        }
                    })
                    ->pluck('old_id')
                    ->all();

                foreach ($mapped as $oldId) {
                    if (is_numeric($oldId)) {
                        $affiliateIds[] = (int) $oldId;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // 4. Direct match on dc_affiliate table by email or exact name
        if (static::tableExists('dc_affiliate') && (!empty($emails) || !empty($names))) {
            try {
                $cols = Schema::getColumnListing('dc_affiliate');
                $q = DB::table('dc_affiliate')->where(function ($sub) use ($cols, $emails, $names) {
                    $applied = false;
                    if (!empty($emails) && in_array('email', $cols, true)) {
                        $placeholders = implode(',', array_fill(0, count($emails), '?'));
                        $sub->whereRaw("LOWER(TRIM(COALESCE(email, ''))) IN ({$placeholders})", $emails);
                        $applied = true;
                    }
                    if (!empty($names)) {
                        $placeholders = implode(',', array_fill(0, count($names), '?'));
                        foreach (['school_name', 'company_name', 'name'] as $col) {
                            if (in_array($col, $cols, true)) {
                                $method = $applied ? 'orWhereRaw' : 'whereRaw';
                                $sub->{$method}("LOWER(TRIM(COALESCE({$col}, ''))) IN ({$placeholders})", $names);
                                $applied = true;
                            }
                        }
                    }
                    if (!$applied) {
                        $sub->whereRaw('1 = 0');
                    }
                });

                $direct = $q->pluck('id')->map(fn ($id) => (int) $id)->all();
                $affiliateIds = array_merge($affiliateIds, $direct);
            } catch (\Throwable $e) {
            }
        }

        return array_values(array_unique(array_filter($affiliateIds, fn ($id) => $id > 0)));
    }

    /**
     * Fetch unified Business Listings owned directly or matched via verified email.
     */
    public static function getUnifiedBusinessListings(Seller $seller): Collection
    {
        if (!static::tableExists('business_listings')) {
            return collect();
        }

        $sellerIds = static::relatedSellerIds($seller);
        $emails = static::sellerEmails($seller);

        return BusinessListing::query()
            ->where(function ($q) use ($sellerIds, $emails) {
                $q->whereIn('seller_id', $sellerIds);
                if (!empty($emails)) {
                    $placeholders = implode(',', array_fill(0, count($emails), '?'));
                    $q->orWhereRaw("LOWER(TRIM(COALESCE(email, ''))) IN ({$placeholders})", $emails);
                }
            })
            ->latest('id')
            ->get()
            ->unique('id')
            ->values();
    }

    /**
     * Resolve legacy ElearnCourse rows belonging to this seller.
     */
    public static function getLegacyElearnCourses(Seller $seller): Collection
    {
        if (!static::tableExists('dc_elearn_course')) {
            return collect();
        }

        $tutorIds = static::relatedTutorIds($seller);
        if (empty($tutorIds)) {
            return collect();
        }

        return ElearnCourse::query()
            ->whereIn('tutor_id', $tutorIds)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Resolve legacy InstituteCourse rows belonging to this seller.
     */
    public static function getLegacyInstituteCourses(Seller $seller): Collection
    {
        if (!static::tableExists('dc_affiliate_institute_course')) {
            return collect();
        }

        $affiliateIds = static::relatedAffiliateIds($seller);
        $emails = static::sellerEmails($seller);
        $names = static::sellerNames($seller);

        if (empty($affiliateIds) && empty($emails) && empty($names)) {
            return collect();
        }

        return InstituteCourse::query()
            ->where(function ($q) use ($affiliateIds, $emails, $names) {
                $applied = false;
                if (!empty($affiliateIds)) {
                    $q->whereIn('affiliate_id', $affiliateIds);
                    $applied = true;
                }
                if (!empty($emails)) {
                    $placeholders = implode(',', array_fill(0, count($emails), '?'));
                    $method = $applied ? 'orWhereRaw' : 'whereRaw';
                    $q->{$method}("LOWER(TRIM(COALESCE(email, ''))) IN ({$placeholders})", $emails);
                    $applied = true;
                }
                if (!empty($names)) {
                    $placeholders = implode(',', array_fill(0, count($names), '?'));
                    $method = $applied ? 'orWhereRaw' : 'whereRaw';
                    $q->{$method}("LOWER(TRIM(COALESCE(course_by, ''))) IN ({$placeholders})", $names);
                    $applied = true;
                }
                if (!$applied) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Unified course list combining modern `courses`, legacy `dc_elearn_course`,
     * and legacy `dc_affiliate_institute_course` rows owned by this seller.
     *
     * @return Collection<int, object>
     */
    public static function getUnifiedCourses(Seller $seller): Collection
    {
        $sellerIds = static::relatedSellerIds($seller);
        $items = collect();
        $seenTitles = [];

        // 1. Modern catalog courses
        if (static::tableExists('courses')) {
            $catalogCourses = Course::with('contents')
                ->whereIn('seller_id', $sellerIds)
                ->latest('id')
                ->get();

            foreach ($catalogCourses as $c) {
                $norm = strtolower(trim((string) $c->title));
                if ($norm !== '') {
                    $seenTitles[$norm] = true;
                }
                $curriculum = $c->contents->map(fn ($ct) => [
                    'section_title' => $ct->section_title ?: 'Course Curriculum',
                    'lecture_title' => $ct->lecture_title ?: 'Lecture',
                    'duration'      => $ct->duration ?: 'Self-paced',
                    'video_url'     => $ct->video_url ?: '',
                ])->values()->all();

                $items->push((object) [
                    'id'                   => $c->id,
                    'source'               => 'catalog',
                    'source_label'         => 'Marketplace Course',
                    'title'                => $c->title,
                    'slug'                 => $c->slug,
                    'category'             => $c->category ?: 'General',
                    'level'                => $c->level ?: 'All Levels',
                    'language'             => $c->language ?: 'English, Hindi',
                    'short_description'    => $c->short_description ?: strip_tags((string) ($c->description ?? '')),
                    'description'          => (string) ($c->description ?? ''),
                    'thumbnail'            => $c->thumbnail,
                    'cover_image'          => $c->cover_image ?: $c->thumbnail,
                    'video_url'            => (string) ($c->video_url ?? ''),
                    'access_type'          => $c->access_type ?: 'Lifetime Access',
                    'certificate_included' => $c->certificate_included !== false,
                    'qa_enabled'           => $c->qa_enabled !== false,
                    'is_free'              => (bool) $c->is_free || ((float) $c->price <= 0),
                    'price'                => (float) $c->price,
                    'discount_price'       => $c->discount_price ? (float) $c->discount_price : null,
                    'contents_count'       => $c->contents->count(),
                    'curriculum'           => $curriculum,
                    'status'               => $c->status ?: 'approved',
                    'is_live'              => strtolower((string) ($c->status ?: 'approved')) === 'approved',
                    'rejection_reason'     => $c->rejection_reason ?? null,
                    'created_at'           => $c->created_at ?: now(),
                    'approved_at'          => !empty($c->approved_at) ? Carbon::parse($c->approved_at) : null,
                    'updated_at'           => !empty($c->updated_at) ? Carbon::parse($c->updated_at) : null,
                    'public_url'           => route('course.show', $c->slug),
                    'views'                => 0,
                ]);
            }
        }

        // 2. Legacy dc_elearn_course rows linked via tutor_id / migration mappings / email
        $elearnCourses = static::getLegacyElearnCourses($seller);
        if ($elearnCourses->isNotEmpty()) {
            $eIds = $elearnCourses->pluck('id')->all();
            $curriculumCounts = [];
            if (static::tableExists('dc_elearn_course_curriculam')) {
                try {
                    $curriculumCounts = DB::table('dc_elearn_course_curriculam')
                        ->selectRaw('course_id, COUNT(*) as cnt')
                        ->whereIn('course_id', $eIds)
                        ->groupBy('course_id')
                        ->pluck('cnt', 'course_id')
                        ->all();
                } catch (\Throwable $e) {
                }
            }
            $videoCounts = [];
            if (static::tableExists('dc_elearn_course_video')) {
                try {
                    $videoCounts = DB::table('dc_elearn_course_video')
                        ->selectRaw('course_id, COUNT(*) as cnt')
                        ->whereIn('course_id', $eIds)
                        ->groupBy('course_id')
                        ->pluck('cnt', 'course_id')
                        ->all();
                } catch (\Throwable $e) {
                }
            }

            foreach ($elearnCourses as $ec) {
                $title = trim((string) ($ec->course_name ?: 'Course #' . $ec->id));
                $norm = strtolower($title);
                if ($norm !== '' && isset($seenTitles[$norm])) {
                    continue;
                }
                $seenTitles[$norm] = true;

                $selling = (float) ($ec->price ?? 0);
                $original = (float) ($ec->original_price ?? 0);
                $rawStatus = strtolower(trim((string) ($ec->status ?? 'active')));
                $mappedStatus = in_array($rawStatus, ['active', 'approved', 'published', '1', ''], true)
                    ? 'approved'
                    : ($rawStatus === 'rejected' ? 'rejected' : 'pending');

                $createdAt = now();
                try {
                    if (!empty($ec->created_at)) {
                        $createdAt = Carbon::parse($ec->created_at);
                    }
                } catch (\Throwable $e) {
                }

                $lectures = max((int) ($videoCounts[$ec->id] ?? 0), (int) ($curriculumCounts[$ec->id] ?? 0));

                $approvedAt = null;
                try {
                    if (!empty($ec->approved_at)) {
                        $approvedAt = Carbon::parse($ec->approved_at);
                    }
                } catch (\Throwable $e) {
                }

                $items->push((object) [
                    'id'                => $ec->id,
                    'source'            => 'elearn',
                    'source_label'      => 'E-Learning Course',
                    'title'             => $title,
                    'slug'              => $ec->slug,
                    'category'             => $ec->category ?: 'General Education',
                    'level'                => $ec->course_level ?? 'All Levels',
                    'language'             => $ec->course_language ?? 'English, Hindi',
                    'short_description'    => strip_tags((string) ($ec->short_desc ?? ($ec->course_desc ?? ''))),
                    'description'          => (string) ($ec->course_desc ?? ($ec->short_desc ?? '')),
                    'thumbnail'            => $ec->thumbnail_url,
                    'cover_image'          => $ec->thumbnail_url,
                    'video_url'            => (string) ($ec->promo_video ?? ($ec->video_url ?? '')),
                    'access_type'          => 'Lifetime Access',
                    'certificate_included' => true,
                    'qa_enabled'           => true,
                    'is_free'              => $selling <= 0,
                    'price'                => ($original > $selling && $selling > 0) ? $original : $selling,
                    'discount_price'       => ($original > $selling && $selling > 0) ? $selling : null,
                    'contents_count'       => $lectures,
                    'curriculum'           => [],
                    'status'            => $mappedStatus,
                    'is_live'           => $mappedStatus === 'approved',
                    'rejection_reason'  => $ec->rejection_reason ?? null,
                    'created_at'        => $createdAt,
                    'approved_at'       => $approvedAt,
                    'updated_at'        => !empty($ec->updated_at) ? Carbon::parse($ec->updated_at) : $createdAt,
                    'public_url'        => $ec->url,
                    'views'             => (int) ($ec->views ?? ($ec->total_views ?? 0)),
                ]);
            }
        }

        // 3. Legacy dc_affiliate_institute_course rows
        $instCourses = static::getLegacyInstituteCourses($seller);
        foreach ($instCourses as $ic) {
            $title = trim((string) ($ic->course_name ?: 'Institute Course #' . $ic->id));
            $norm = strtolower($title);
            if ($norm !== '' && isset($seenTitles[$norm])) {
                continue;
            }
            $seenTitles[$norm] = true;

            $selling = (float) ($ic->price ?? 0);
            $original = (float) ($ic->original_price ?? 0);
            $rawStatus = strtolower(trim((string) ($ic->status ?? 'active')));
            $mappedStatus = in_array($rawStatus, ['active', 'approved', 'published', '1', ''], true)
                ? 'approved'
                : ($rawStatus === 'rejected' ? 'rejected' : 'pending');

            $createdAt = now();
            try {
                if (!empty($ic->created_at)) {
                    $createdAt = Carbon::parse($ic->created_at);
                }
            } catch (\Throwable $e) {
            }

            $items->push((object) [
                'id'                => $ic->id,
                'source'            => 'institute',
                'source_label'      => 'Institute Course',
                'title'             => $title,
                'slug'              => $ic->slug,
                'category'          => 'Institute Training',
                'level'             => $ic->duration ?: 'Classroom / Online',
                'short_description' => strip_tags((string) ($ic->course_desc ?? '')),
                'thumbnail'         => $ic->thumbnail_url,
                'is_free'           => $selling <= 0,
                'price'             => ($original > $selling && $selling > 0) ? $original : $selling,
                'discount_price'    => ($original > $selling && $selling > 0) ? $selling : null,
                'contents_count'    => (int) ($ic->sessions ?: 0),
                'status'            => $mappedStatus,
                'rejection_reason'  => null,
                'created_at'        => $createdAt,
                'public_url'        => $ic->url,
                'views'             => 0,
            ]);
        }

        return $items->sortByDesc(fn ($c) => $c->created_at?->timestamp ?? 0)->values();
    }

    /**
     * Resolve CourseEnrollment rows pointing to any modern or legacy course owned by this seller.
     */
    public static function getSellerEnrollments(Seller $seller): Collection
    {
        if (!static::tableExists('course_enrollments')) {
            return collect();
        }

        $sellerIds = static::relatedSellerIds($seller);
        $catalogCourseIds = static::tableExists('courses')
            ? Course::whereIn('seller_id', $sellerIds)->pluck('id')->all()
            : [];
        $elearnCourseIds = static::getLegacyElearnCourses($seller)->pluck('id')->all();

        if (empty($catalogCourseIds) && empty($elearnCourseIds)) {
            return collect();
        }

        $enrollments = CourseEnrollment::with(['user', 'order'])
            ->where(function ($q) use ($catalogCourseIds, $elearnCourseIds) {
                if (!empty($catalogCourseIds)) {
                    $q->orWhere(function ($sub) use ($catalogCourseIds) {
                        $sub->where('course_type', 'catalog')
                            ->whereIn('course_id', $catalogCourseIds);
                    });
                }
                if (!empty($elearnCourseIds)) {
                    $q->orWhere(function ($sub) use ($elearnCourseIds) {
                        $sub->where(function ($t) {
                            $t->whereNull('course_type')
                              ->orWhere('course_type', '!=', 'catalog');
                        })->whereIn('course_id', $elearnCourseIds);
                    });
                }
            })
            ->latest('id')
            ->get();

        // Preload lookup titles cleanly
        $elearnTitles = !empty($elearnCourseIds) && static::tableExists('dc_elearn_course')
            ? ElearnCourse::whereIn('id', $elearnCourseIds)->pluck('course_name', 'id')->all()
            : [];
        $catalogTitles = !empty($catalogCourseIds) && static::tableExists('courses')
            ? Course::whereIn('id', $catalogCourseIds)->pluck('title', 'id')->all()
            : [];

        foreach ($enrollments as $enr) {
            $enr->resolved_course_title = ($enr->course_type === 'catalog')
                ? ($catalogTitles[$enr->course_id] ?? 'Course #' . $enr->course_id)
                : ($elearnTitles[$enr->course_id] ?? 'Course #' . $enr->course_id);
        }

        return $enrollments;
    }

    /**
     * Unified Orders collection belonging to this seller:
     * 1. Direct orders (orders.seller_id IN $sellerIds)
     * 2. Orders attached to enrollments in this seller's modern/legacy courses
     * 3. Fallback orders where seller_id was unset/defaulted (#1) and item_title matches this seller's course titles.
     */
    public static function getUnifiedOrders(Seller $seller): Collection
    {
        if (!static::tableExists('orders')) {
            return collect();
        }

        $sellerIds = static::relatedSellerIds($seller);
        $enrollments = static::getSellerEnrollments($seller);
        $enrolledOrderIds = $enrollments->pluck('order_id')->filter()->unique()->values()->all();

        $courseTitlesLower = static::getUnifiedCourses($seller)
            ->pluck('title')
            ->map(fn ($t) => strtolower(trim((string) $t)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $defaultSellerId = Seller::min('id');
        // Exclude titles already owned by an explicit non-default modern Course of another seller
        if (!empty($courseTitlesLower) && static::tableExists('courses')) {
            try {
                $otherCatalogTitles = Course::whereNotIn('seller_id', $sellerIds)
                    ->whereIn(DB::raw('LOWER(TRIM(title))'), $courseTitlesLower)
                    ->pluck('title')
                    ->map(fn ($t) => strtolower(trim((string) $t)))
                    ->all();
                $courseTitlesLower = array_values(array_diff($courseTitlesLower, $otherCatalogTitles));
            } catch (\Throwable $e) {
            }
        }

        return Order::query()
            ->where(function ($q) use ($sellerIds, $enrolledOrderIds, $courseTitlesLower, $defaultSellerId) {
                $q->whereIn('seller_id', $sellerIds);

                if (!empty($enrolledOrderIds)) {
                    $q->orWhereIn('id', $enrolledOrderIds);
                }

                if (!empty($courseTitlesLower)) {
                    $placeholders = implode(',', array_fill(0, count($courseTitlesLower), '?'));
                    $q->orWhere(function ($sub) use ($placeholders, $courseTitlesLower, $defaultSellerId) {
                        $sub->whereRaw("LOWER(TRIM(COALESCE(item_title, ''))) IN ({$placeholders})", $courseTitlesLower)
                            ->where(function ($fallback) use ($defaultSellerId) {
                                $fallback->whereNull('seller_id');
                                if ($defaultSellerId) {
                                    $fallback->orWhere('seller_id', (int) $defaultSellerId);
                                }
                            });
                    });
                }
            })
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->get()
            ->unique('id')
            ->values();
    }

    /**
     * Unified Reviews across seller ID, modern catalog items, legacy ElearnCourse/InstituteCourse IDs, and titles.
     */
    public static function getUnifiedReviews(Seller $seller): Collection
    {
        if (!static::tableExists('reviews')) {
            return collect();
        }

        $sellerIds = static::relatedSellerIds($seller);
        $catalogCourseIds = static::tableExists('courses')
            ? Course::whereIn('seller_id', $sellerIds)->pluck('id')->all()
            : [];
        $elearnCourseIds = static::getLegacyElearnCourses($seller)->pluck('id')->all();
        $courseIds = array_values(array_unique(array_merge($catalogCourseIds, $elearnCourseIds)));

        $serviceIds = static::tableExists('services')
            ? Service::whereIn('seller_id', $sellerIds)->pluck('id')->all()
            : [];
        $productIds = static::tableExists('products')
            ? Product::whereIn('seller_id', $sellerIds)->pluck('id')->all()
            : [];
        $listingIds = static::getUnifiedBusinessListings($seller)->pluck('id')->all();

        $allTitles = static::getUnifiedCourses($seller)->pluck('title')
            ->merge(static::getUnifiedBusinessListings($seller)->pluck('business_name'))
            ->map(fn ($t) => strtolower(trim((string) $t)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return Review::query()
            ->where(function ($q) use ($sellerIds, $courseIds, $serviceIds, $productIds, $listingIds, $allTitles) {
                $q->whereIn('seller_id', $sellerIds);
                if (!empty($courseIds)) {
                    $q->orWhere(fn ($sub) => $sub->whereIn('review_type', ['course', 'Course'])->whereIn('item_id', $courseIds));
                }
                if (!empty($serviceIds)) {
                    $q->orWhere(fn ($sub) => $sub->whereIn('review_type', ['service', 'Service'])->whereIn('item_id', $serviceIds));
                }
                if (!empty($productIds)) {
                    $q->orWhere(fn ($sub) => $sub->whereIn('review_type', ['product', 'Product'])->whereIn('item_id', $productIds));
                }
                if (!empty($listingIds)) {
                    $q->orWhere(fn ($sub) => $sub->whereIn('review_type', ['listing', 'business', 'Business Listing', 'Business'])->whereIn('item_id', $listingIds));
                }
                if (!empty($allTitles)) {
                    $placeholders = implode(',', array_fill(0, count($allTitles), '?'));
                    $q->orWhereRaw("LOWER(TRIM(COALESCE(item_title, ''))) IN ({$placeholders})", $allTitles);
                }
            })
            ->latest('id')
            ->get()
            ->unique('id')
            ->values();
    }

    /**
     * Resolve the public storefront / tutor / business URL for this seller.
     */
    public static function getSellerPublicUrl(Seller $seller): string
    {
        $listings = static::getUnifiedBusinessListings($seller);
        $approvedListing = $listings->firstWhere('status', 'approved') ?: $listings->first();
        if ($approvedListing) {
            return $approvedListing->url;
        }

        $tutorIds = static::relatedTutorIds($seller);
        if (!empty($tutorIds) && static::tableExists('dc_elearn_tutor')) {
            try {
                $tutor = ElearnTutor::whereIn('id', $tutorIds)->first();
                if ($tutor) {
                    return $tutor->url;
                }
            } catch (\Throwable $e) {
            }
        }

        return route('home');
    }

    /**
     * Resolve owning Seller ID for an ElearnCourse (used at Cart checkout & Messaging).
     */
    public static function resolveSellerIdForElearnCourse(ElearnCourse $course): ?int
    {
        $tutorId = (int) ($course->tutor_id ?? 0);
        if ($tutorId > 0) {
            if (static::tableExists('migration_id_mappings')) {
                $mapped = DB::table('migration_id_mappings')
                    ->whereIn('entity_type', ['seller_tutor', 'tutor'])
                    ->where('old_id', (string) $tutorId)
                    ->value('new_id');
                if ($mapped && Seller::where('id', (int) $mapped)->exists()) {
                    return (int) $mapped;
                }
            }

            if ($course->tutor) {
                $tutor = $course->tutor;
                $email = strtolower(trim((string) ($tutor->email ?? '')));
                if ($email !== '') {
                    $byEmail = Seller::whereHas('user', fn ($q) => $q->whereRaw('LOWER(TRIM(email)) = ?', [$email]))
                        ->orWhereHas('businessDetail', fn ($q) => $q->whereRaw('LOWER(TRIM(business_email)) = ?', [$email]))
                        ->value('id');
                    if ($byEmail) {
                        return (int) $byEmail;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Resolve owning Seller ID for an InstituteCourse (used at Cart checkout).
     */
    public static function resolveSellerIdForInstituteCourse(InstituteCourse $course): ?int
    {
        $affiliateId = (int) ($course->affiliate_id ?? 0);
        if ($affiliateId > 0) {
            if (static::tableExists('business_listings')) {
                $listingSeller = BusinessListing::where('slug', 'like', "%-{$affiliateId}")
                    ->whereNotNull('seller_id')
                    ->value('seller_id');
                if ($listingSeller) {
                    return (int) $listingSeller;
                }
            }

            if (static::tableExists('migration_id_mappings')) {
                $mapped = DB::table('migration_id_mappings')
                    ->whereIn('entity_type', ['seller_affiliate', 'affiliate'])
                    ->where('old_id', (string) $affiliateId)
                    ->value('new_id');
                if ($mapped && Seller::where('id', (int) $mapped)->exists()) {
                    return (int) $mapped;
                }
            }
        }

        $email = strtolower(trim((string) ($course->email ?? '')));
        if ($email !== '') {
            $byEmail = Seller::whereHas('user', fn ($q) => $q->whereRaw('LOWER(TRIM(email)) = ?', [$email]))
                ->orWhereHas('businessDetail', fn ($q) => $q->whereRaw('LOWER(TRIM(business_email)) = ?', [$email]))
                ->value('id');
            if ($byEmail) {
                return (int) $byEmail;
            }
        }

        return null;
    }

    /**
     * Build per-course buyers, user-wise completion status, commission, total business, and logs
     * for both Seller Courses and Super Admin Courses views.
     */
    public static function getCourseBuyersSummaryMap(iterable $courses, float $defaultCommissionRate = 30.0): array
    {
        $catalogIds = [];
        $elearnIds = [];
        $courseMeta = [];

        foreach ($courses as $c) {
            $id = (int) (is_array($c) ? ($c['id'] ?? 0) : ($c->id ?? 0));
            $source = strtolower((string) (is_array($c) ? ($c['source'] ?? 'catalog') : ($c->source ?? 'catalog')));
            if ($id <= 0) {
                continue;
            }
            $key = $source . ':' . $id;
            $isFree = (bool) (is_array($c) ? ($c['is_free'] ?? false) : ($c->is_free ?? false));
            $origPrice = (float) (is_array($c) ? ($c['original_price'] ?? ($c['price'] ?? 0)) : ($c->price ?? 0));
            $salePrice = (float) (is_array($c) ? ($c['sale_price'] ?? ($c['discount_price'] ?? 0)) : ($c->discount_price ?? 0));
            $effectivePrice = $isFree ? 0.0 : (($salePrice > 0 && ($origPrice <= 0 || $salePrice < $origPrice)) ? $salePrice : $origPrice);

            $courseMeta[$key] = [
                'id'              => $id,
                'source'          => $source,
                'title'           => (string) (is_array($c) ? ($c['title'] ?? 'Course') : ($c->title ?? 'Course')),
                'effective_price' => $effectivePrice,
            ];

            if ($source === 'elearn') {
                $elearnIds[] = $id;
            } elseif ($source === 'catalog') {
                $catalogIds[] = $id;
            }
        }

        $catalogIds = array_values(array_unique($catalogIds));
        $elearnIds = array_values(array_unique($elearnIds));

        $enrollmentsByKey = [];
        if (static::tableExists('course_enrollments') && (!empty($catalogIds) || !empty($elearnIds))) {
            $enrQuery = \App\Models\CourseEnrollment::with('user')->where(function ($q) use ($catalogIds, $elearnIds) {
                if (!empty($catalogIds)) {
                    $q->orWhere(function ($sub) use ($catalogIds) {
                        $sub->whereIn('course_id', $catalogIds)
                            ->where(function ($t) {
                                $t->where('course_type', 'catalog')->orWhereNull('course_type')->orWhere('course_type', '');
                            });
                    });
                }
                if (!empty($elearnIds)) {
                    $q->orWhere(function ($sub) use ($elearnIds) {
                        $sub->whereIn('course_id', $elearnIds)->where('course_type', 'elearn');
                    });
                }
            })->latest('updated_at');

            foreach ($enrQuery->get() as $enr) {
                $typeKey = ($enr->course_type === 'elearn') ? 'elearn' : 'catalog';
                $key = $typeKey . ':' . (int) $enr->course_id;
                $enrollmentsByKey[$key][] = $enr;
            }
        }

        $ordersByTitleEmail = [];
        if (static::tableExists('orders') && !empty($courseMeta)) {
            $titles = array_values(array_unique(array_filter(array_map(fn ($m) => $m['title'], $courseMeta))));
            if (!empty($titles)) {
                $orders = Order::where('order_type', 'Course')
                    ->where('status', '!=', 'cancelled')
                    ->whereIn('item_title', $titles)
                    ->get();
                foreach ($orders as $ord) {
                    $tKey = mb_strtolower(trim((string) $ord->item_title));
                    $eKey = mb_strtolower(trim((string) ($ord->customer_email ?? '')));
                    $ordersByTitleEmail[$tKey . '|' . $eKey] = $ord;
                }
            }
        }

        $result = [];
        foreach ($courseMeta as $key => $meta) {
            $enrs = $enrollmentsByKey[$key] ?? [];
            $buyers = [];
            $completedCount = 0;
            $totalBusiness = 0.0;
            $totalCommission = 0.0;
            $titleLower = mb_strtolower(trim($meta['title']));

            foreach ($enrs as $enr) {
                $u = $enr->user;
                $name = trim((string) ($u?->name ?? '')) ?: 'Student';
                $email = trim((string) ($u?->email ?? ''));
                $phone = trim((string) ($u?->phone ?? '—')) ?: '—';

                $matchedOrder = $email !== '' ? ($ordersByTitleEmail[$titleLower . '|' . mb_strtolower($email)] ?? null) : null;
                $amount = $matchedOrder ? (float) $matchedOrder->amount : $meta['effective_price'];
                $commAmt = round($amount * ($defaultCommissionRate / 100), 2);
                $netAmt = round($amount - $commAmt, 2);

                $progress = (int) min(100, max(0, (int) ($enr->progress_percent ?? 0)));
                $isDone = $progress >= 100
                    || !empty($enr->completed_at)
                    || strtolower((string) ($enr->status ?? '')) === 'completed';
                if ($isDone) {
                    $progress = 100;
                    $completedCount++;
                }

                $statusLabel = $isDone ? 'Completed' : ($progress > 0 || !empty($enr->last_watched_lesson_id) ? 'In Progress' : 'Not Started');
                $enrolledAt = $enr->enrolled_at ?? $enr->created_at;
                $completedAt = $enr->completed_at;
                $lastActivity = $enr->updated_at ?? $completedAt ?? $enrolledAt;

                $logParts = [];
                if ($enrolledAt) {
                    $logParts[] = 'Enrolled: ' . \Carbon\Carbon::parse($enrolledAt)->format('d M Y');
                }
                if ($matchedOrder) {
                    $logParts[] = 'Order #' . $matchedOrder->order_number;
                }
                if ($isDone && $completedAt) {
                    $logParts[] = 'Completed: ' . \Carbon\Carbon::parse($completedAt)->format('d M Y');
                } else {
                    $logParts[] = 'Progress: ' . $progress . '%';
                }

                $totalBusiness += $amount;
                $totalCommission += $commAmt;

                $buyers[] = [
                    'name'              => $name,
                    'email'             => $email ?: '—',
                    'phone'             => $phone,
                    'amount'            => $amount,
                    'commission_amount' => $commAmt,
                    'net_amount'        => $netAmt,
                    'progress_percent'  => $progress,
                    'status'            => $statusLabel,
                    'enrolled_at'       => $enrolledAt ? \Carbon\Carbon::parse($enrolledAt)->format('d M Y, h:i A') : '—',
                    'completed_at'      => $completedAt ? \Carbon\Carbon::parse($completedAt)->format('d M Y, h:i A') : '—',
                    'last_activity'     => $lastActivity ? \Carbon\Carbon::parse($lastActivity)->format('d M Y, h:i A') : '—',
                    'log'               => implode(' • ', $logParts),
                ];
            }

            $result[$key] = [
                'course_title'      => $meta['title'],
                'buyers_count'      => count($buyers),
                'completed_count'   => $completedCount,
                'total_business'    => round($totalBusiness, 2),
                'commission_rate'   => $defaultCommissionRate,
                'commission_amount' => round($totalCommission, 2),
                'net_earning'       => round($totalBusiness - $totalCommission, 2),
                'buyers'            => $buyers,
            ];
        }

        return $result;
    }
}
