@extends('layouts.app')

@php
    $courseSeo = \App\Services\SeoMetaResolver::forCourse($course);
@endphp

@section('title', $courseSeo['title'])
@section('meta_description', $courseSeo['description'])
@section('meta_keywords', $courseSeo['keywords'])
@section('canonical_url', $courseSeo['canonical'])
@section('og_title', $courseSeo['og_title'])
@section('og_description', $courseSeo['og_description'])
@section('og_image', $courseSeo['og_image'])
@section('og_type', 'article')

@section('styles')
@if($courseSeo['enable_json_ld'])
<!-- Google Schema.org Structured Data for Rich Snippets -->
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@' . 'type' => 'Course',
    'name' => $course->title,
    'description' => $course->short_description ?: $course->description,
    'provider' => [
        '@' . 'type' => 'Organization',
        'name' => 'Digital Class - Educational World',
        'sameAs' => url('/'),
    ],
    'instructor' => [
        '@' . 'type' => 'Person',
        'name' => $course->instructor_name,
    ],
    'offers' => [
        '@' . 'type' => 'Offer',
        'price' => (string)($course->discount_price > 0 ? $course->discount_price : $course->price),
        'priceCurrency' => 'INR',
        'availability' => 'https://schema.org/InStock',
    ],
    'aggregateRating' => [
        '@' . 'type' => 'AggregateRating',
        'ratingValue' => '4.8',
        'reviewCount' => '1250',
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endif

<style>
    /* Udemy-Style Sticky Scroll Top Header */
    .udemy-sticky-topbar {
        position: fixed;
        top: 66px;
        left: 0;
        right: 0;
        background: #1c1d1f;
        color: #ffffff;
        z-index: 1025;
        padding: 0.65rem 0;
        box-shadow: 0 6px 24px rgba(15, 23, 42, 0.35);
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        transform: translateY(-120%);
        opacity: 0;
        pointer-events: none;
        transition: transform 0.22s ease, opacity 0.22s ease;
    }
    .udemy-sticky-topbar.is-visible {
        transform: translateY(0);
        opacity: 1;
        pointer-events: auto;
    }

    /* Full-Width Udemy Dark Hero Header */
    .udemy-dark-hero {
        background: linear-gradient(135deg, #111827 0%, #1c1d1f 58%, #1e293b 100%);
        color: #ffffff;
        padding: 2rem 0 3.25rem;
        position: relative;
    }
    .udemy-hero-breadcrumb {
        font-size: 0.8rem;
        color: #c4b5fd;
        margin-bottom: 0.9rem;
    }
    .udemy-hero-breadcrumb a {
        color: #c4b5fd;
        text-decoration: none;
        font-weight: 600;
    }
    .udemy-hero-breadcrumb a:hover {
        color: #ffffff;
        text-decoration: underline;
    }
    .udemy-hero-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 1.15rem;
        font-size: 0.82rem;
        color: #cbd5e1;
        margin-top: 0.9rem;
    }
    .udemy-hero-meta-item {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }

    /* Right Column Floating & Sticky Sidebar Card */
    .sticky-purchase-outer {
        position: relative;
        height: 100%;
    }
    @media (min-width: 992px) {
        .sticky-purchase-outer {
            margin-top: -195px;
        }
    }
    .sticky-purchase-card {
        background: #ffffff;
        border: 2px solid #ffffff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 18px 42px -6px rgba(15, 23, 42, 0.24), 0 0 0 1px rgba(226, 232, 240, 0.95);
        position: sticky;
        top: 126px;
        z-index: 20;
        max-height: calc(100vh - 134px);
        overflow-y: auto;
        scrollbar-width: thin;
    }
    .sticky-purchase-card.is-docked .sticky-card-thumb-wrap {
        display: none !important;
    }
    .sticky-card-thumb-wrap {
        position: relative;
        width: 100%;
        background: #0f172a;
        overflow: hidden;
        border-bottom: 1px solid #e2e8f0;
    }
    .sticky-card-thumb-stage {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 9;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #0f172a;
    }
    .sticky-card-thumb-stage img.thumb-ambient-bg {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        filter: blur(18px) brightness(0.45);
        transform: scale(1.16);
        pointer-events: none;
    }
    .sticky-card-thumb-stage img.thumb-main-fg {
        position: relative;
        z-index: 2;
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
        transition: transform 0.3s ease;
    }
    .sticky-card-thumb-wrap:hover img.thumb-main-fg {
        transform: scale(1.015);
    }
    .sticky-card-preview-strip {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        padding: 0.45rem 0.75rem;
        background: #0b1424;
        color: #e2e8f0;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.01em;
    }
    .sticky-card-body {
        padding: 1.15rem 1.25rem 1.25rem;
    }
    .huge-price-display {
        font-size: 1.85rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1;
    }

    /* Section Navigation Tabs (In-flow above sections, NOT sticky) */
    .course-subnav-tabs {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 0.45rem 0.65rem;
        margin-bottom: 1.35rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.35rem;
        overflow-x: auto;
        white-space: nowrap;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .course-subnav-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        flex: 1 1 auto;
        padding: 0.55rem 0.95rem;
        font-size: 0.86rem;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        border-radius: 10px;
        border: none;
        background: transparent;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .course-subnav-link:hover {
        color: #0066ff;
        background: #eff6ff;
    }
    .course-subnav-link.active {
        color: #ffffff !important;
        background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%) !important;
        font-weight: 700;
        box-shadow: 0 4px 12px rgba(0, 102, 255, 0.24);
    }

    .course-anchor-section {
        scroll-margin-top: 145px;
    }

    /* Section Cards */
    .section-card-white {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.5rem 1.65rem;
        margin-bottom: 1.35rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .what-you-learn-box {
        background: #ffffff;
        border: 1px solid #d1d7dc;
        border-radius: 16px;
        padding: 1.5rem 1.65rem;
        margin-bottom: 1.35rem;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .section-card-title {
        font-size: 1.38rem;
        font-weight: 700;
        color: #2a2b3f;
        letter-spacing: -0.015em;
        margin-bottom: 0.9rem;
    }

    /* Course Description Collapse */
    .course-desc-wrapper {
        position: relative;
        max-height: 220px;
        overflow: hidden;
        transition: max-height 0.35s ease;
    }
    .course-desc-wrapper.expanded {
        max-height: none;
    }
    .course-desc-wrapper:not(.expanded)::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 60px;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0) 0%, rgba(255, 255, 255, 0.95) 100%);
        pointer-events: none;
    }
    .btn-toggle-see-more {
        color: #6d28d9;
        font-weight: 700;
        font-size: 0.85rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        cursor: pointer;
        margin-top: 0.65rem;
    }
    .btn-toggle-see-more:hover {
        color: #5b21b6;
        text-decoration: underline;
    }

    /* Curriculum Accordion */
    .accordion-curriculum .accordion-item {
        border: 1px solid #e2e8f0;
        border-radius: 10px !important;
        margin-bottom: 0.5rem;
        overflow: hidden;
    }
    .accordion-curriculum .accordion-button {
        font-size: 0.85rem;
        font-weight: 700;
        color: #0f172a;
        background: #f8fafc;
        padding: 0.8rem 1rem;
    }
    .accordion-curriculum .accordion-button:not(.collapsed) {
        background: #eff6ff;
        color: #0066ff;
        box-shadow: none;
    }
    .lecture-item-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.6rem 0.9rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.8rem;
    }
    .lecture-item-row:last-child {
        border-bottom: none;
    }

    /* Related Course Card */
    .related-course-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        transition: transform 0.15s, box-shadow 0.15s;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .related-course-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.06);
        border-color: #cbd5e1;
    }
    .related-thumb-img {
        width: 100%;
        height: 155px;
        object-fit: contain;
        background: #0f172a;
    }

    @media (max-width: 991.98px) {
        .udemy-dark-hero {
            padding: 1.25rem 0 1.5rem;
        }
        .sticky-purchase-card {
            position: static;
        }
        .udemy-sticky-topbar {
            display: none !important;
        }
        .mobile-sticky-purchase-bar {
            position: fixed;
            bottom: 64px;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-top: 1px solid rgba(226, 232, 240, 0.9);
            padding: 10px 16px;
            z-index: 1030;
            box-shadow: 0 -4px 16px rgba(15, 23, 42, 0.08);
        }
    }
</style>
@endsection

@section('content')
@php
    $isBusinessListingCourse = request()->is('business-listing/*') || !empty($course->is_institute_course);
    $sellPrice = (float)($course->selling_price ?? 0);
    $mrpPrice = (float)($course->original_price ?? 0);
    if ($sellPrice == 0) {
        if (isset($course->discount_price) && $course->discount_price > 0 && $course->price > $course->discount_price) {
            $sellPrice = (float)$course->discount_price;
            $mrpPrice = (float)$course->price;
        } else {
            $sellPrice = (float)($course->price ?? 0);
        }
    }
    if ($mrpPrice == 0 && isset($course->price) && $course->price > $sellPrice) {
        $mrpPrice = (float)$course->price;
    }
    $isEnrolledUser = Auth::guard('web')->check() && Auth::guard('web')->user()->isEnrolledIn($course->id);

    $courseMonthTime = '1 Month';
    if (!empty($course->course_month) && is_numeric($course->course_month) && (float)$course->course_month > 0) {
        $val = (float)$course->course_month;
        $courseMonthTime = $val . ($val == 1.0 ? ' Month' : ' Months');
    } elseif (!empty($course->duration) && str_contains(strtolower($course->duration), 'month')) {
        $courseMonthTime = $course->duration;
    }

    $totalCurriculumLectures = 0;
    foreach ($curriculum as $m) {
        $totalCurriculumLectures += count($m['items'] ?? []);
    }
    $displayModules = !empty($course->course_chapter) ? $course->course_chapter : count($curriculum);
    $displayLectures = !empty($course->course_video) ? $course->course_video : ($totalCurriculumLectures ?: (!empty($curriculumDirectItems) ? count($curriculumDirectItems) : 8));
    $incLectures = !empty($course->course_video) ? (int)$course->course_video : (!empty($curriculumDirectItems) ? count($curriculumDirectItems) : ($totalCurriculumLectures ?: 8));
    if (!empty($course->is_institute_course) && !empty($course->sessions)) {
        $incLectures = $course->sessions . ' Sessions';
    }
    $incLanguage = !empty($course->language) ? $course->language : 'English';
    $incCertificate = (!empty($course->certificate) && strtolower($course->certificate) !== 'no') ? 'Yes' : 'Yes';
@endphp

<!-- ============================================================================
     0. UDEMY-STYLE FIXED STICKY TOP BAR ON SCROLL
     ============================================================================ -->
<div class="udemy-sticky-topbar d-none d-lg-block" id="udemyStickyTopbar">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between gap-3">
            <div class="min-width-0">
                <div class="fw-bold text-white text-truncate" style="font-size: 0.98rem;">
                    {{ $course->title }}
                </div>
                <div class="d-flex align-items-center gap-2.5 small mt-0.5" style="font-size: 0.76rem; color: #cbd5e1;">
                    @if($course->badge === 'Bestseller' || $course->id == 1 || str_contains(strtolower($course->title), 'digital marketing'))
                        <span class="badge bg-warning text-dark fw-bold px-2 py-0.5" style="font-size: 0.65rem;">Bestseller</span>
                    @endif
                    @if(!empty($course->reviews_count) && $course->reviews_count > 0)
                        <span class="text-warning fw-bold">
                            <i class="fa-solid fa-star me-0.5"></i>{{ number_format($course->rating, 1) }}
                            <span class="text-light fw-normal opacity-75">({{ $course->reviews_count }} ratings)</span>
                        </span>
                    @endif
                    @if(!empty($course->students_count) && (int)$course->students_count > 0)
                        <span>{{ number_format((int)$course->students_count) }} students</span>
                    @else
                        <span>{{ $course->category ?? 'Online Course' }} &bull; By {{ $course->instructor_name }}</span>
                    @endif
                </div>
            </div>
            @if(!$isBusinessListingCourse)
                <div class="d-flex align-items-center gap-3 flex-shrink-0">
                    <div class="text-end">
                        @if($sellPrice == 0)
                            <span class="fw-bold text-success fs-5">FREE</span>
                        @else
                            <span class="fw-bold text-white fs-5" id="stickyBarFinalPrice">₹{{ number_format($sellPrice) }}</span>
                            @if($mrpPrice > $sellPrice)
                                <span class="text-decoration-line-through small text-light opacity-50 ms-1" id="stickyBarOriginalPrice">₹{{ number_format($mrpPrice) }}</span>
                            @endif
                        @endif
                    </div>
                    @if($isEnrolledUser)
                        <a href="{{ route('customer.course.learn', ['courseId' => $course->id]) }}" class="btn btn-success btn-sm fw-bold px-3.5 py-2 rounded-2">
                            <i class="fa-solid fa-circle-play me-1"></i> Continue Learning
                        </a>
                    @else
                        <button type="button" class="btn btn-light btn-sm fw-bold px-3.5 py-2 rounded-2 text-dark" onclick="handleCourseDirectBuy()">
                            Buy Now
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

<!-- ============================================================================
     1. FULL-WIDTH UDEMY DARK HERO HEADER
     ============================================================================ -->
<section class="udemy-dark-hero" id="udemyCourseHero">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <nav class="udemy-hero-breadcrumb">
                    <a href="{{ route('home') }}">Home</a>
                    <span class="mx-1.5 opacity-50">&rsaquo;</span>
                    @if($isBusinessListingCourse)
                        <a href="{{ route('businesses') }}">Coaching Institutes</a>
                        @if(!empty($course->instructor_url))
                            <span class="mx-1.5 opacity-50">&rsaquo;</span>
                            <a href="{{ $course->instructor_url }}">{{ $course->instructor_name }}</a>
                        @endif
                    @elseif(!empty($course->is_elearn_course))
                        <a href="{{ route('courses') }}">E-Learning</a>
                        @if(!empty($course->tutor_url))
                            <span class="mx-1.5 opacity-50">&rsaquo;</span>
                            <a href="{{ $course->tutor_url }}">{{ $course->instructor_name }}</a>
                        @endif
                    @else
                        <a href="{{ route('courses') }}">Courses</a>
                        <span class="mx-1.5 opacity-50">&rsaquo;</span>
                        <a href="{{ route('courses', ['category' => $course->category]) }}">{{ $course->category }}</a>
                    @endif
                </nav>

                {{-- Mobile Thumbnail inside Hero (uncropped full aspect) --}}
                <div class="d-lg-none mb-3 rounded-3 overflow-hidden border border-secondary border-opacity-25 bg-dark">
                    <img src="{{ $course->thumbnail ?? 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=600&auto=format&fit=crop&q=80' }}"
                         alt="{{ $course->title }}"
                         class="w-100 d-block"
                         style="height: auto; max-height: 240px; object-fit: contain;"
                         onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&auto=format&fit=crop&q=80';">
                </div>

                <h1 class="fw-bold text-white mb-2" style="font-size: clamp(1.55rem, 2.6vw, 2.1rem); line-height: 1.25;">
                    {{ $course->title }}
                </h1>

                <p class="mb-3" style="color: #e2e8f0; font-size: 1rem; line-height: 1.55; max-width: 720px;">
                    {{ $course->short_description ?: ($course->title . ' - comprehensive online training program by ' . $course->instructor_name . '.') }}
                </p>

                <div class="d-flex align-items-center gap-2.5 flex-wrap mb-2.5">
                    @if($course->badge === 'Bestseller' || $course->id == 1 || str_contains(strtolower($course->title), 'digital marketing'))
                        <span class="badge bg-warning text-dark fw-bold px-2.5 py-1" style="font-size: 0.72rem;">Bestseller</span>
                    @endif
                    @if(!empty($course->reviews_count) && $course->reviews_count > 0)
                        <div class="d-flex align-items-center gap-1.5 text-warning small fw-bold">
                            <span>{{ number_format($course->rating, 1) }}</span>
                            <i class="fa-solid fa-star"></i>
                            <a href="#sec-reviews" onclick="switchCourseTab('reviews')" class="text-info text-decoration-underline fw-normal">({{ $course->reviews_count }} ratings)</a>
                        </div>
                    @else
                        <span class="badge bg-white bg-opacity-10 text-light fw-normal px-2.5 py-1" style="font-size: 0.72rem;">
                            <i class="fa-regular fa-star me-1"></i> Course
                        </span>
                    @endif
                    @if(!empty($course->students_count) && (int)$course->students_count > 0)
                        <span class="small text-light opacity-75">{{ number_format((int)$course->students_count) }} students</span>
                    @elseif(!empty($course->category))
                        <span class="small text-light opacity-75">{{ $course->category }}</span>
                    @endif
                </div>

                <div class="small mb-2" style="color: #cbd5e1;">
                    Created by
                    <a href="{{ $course->instructor_url ?: '#sec-instructor' }}" class="text-info fw-semibold text-decoration-underline">
                        {{ $course->instructor_name }}
                    </a>
                    <span class="opacity-75 ms-1">&bull; {{ $course->instructor_category }} Expert</span>
                </div>

                <div class="udemy-hero-meta">
                    <div class="udemy-hero-meta-item">
                        <i class="fa-regular fa-calendar-check text-info"></i>
                        <span>Last updated {{ $course->updated_at ? $course->updated_at->format('m/Y') : '01/2026' }}</span>
                    </div>
                    <div class="udemy-hero-meta-item">
                        <i class="fa-solid fa-globe text-info"></i>
                        <span>{{ $incLanguage }}</span>
                    </div>
                    <div class="udemy-hero-meta-item">
                        <i class="fa-solid fa-closed-captioning text-info"></i>
                        <span>Certificate: {{ $course->certificate_included ? 'Included' : 'Available' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============================================================================
     2. TWO-COLUMN MAIN BODY (SCROLLABLE LEFT SECTIONS + OVERLAPPING STICKY SIDEBAR)
     ============================================================================ -->
<div class="container pb-5 pt-4">
    <div class="row g-4 align-items-stretch">

        <!-- Left Column (8 Cols): Sticky Anchor Nav + All Course Sections -->
        <div class="col-lg-8 order-2 order-lg-1">

            <!-- Section Navigation Tabs (Static strip right above overview, not sticky) -->
            <div class="course-subnav-tabs" id="courseSubnavTabs">
                <button type="button" class="course-subnav-link active" data-tab="learn" onclick="switchCourseTab('learn', this)">
                    <i class="fa-regular fa-compass"></i><span>Overview</span>
                </button>
                <button type="button" class="course-subnav-link" data-tab="topics" onclick="switchCourseTab('topics', this)">
                    <i class="fa-solid fa-layer-group"></i><span>{{ !empty($course->is_institute_course) ? 'Highlights' : 'Topics' }}</span>
                </button>
                <button type="button" class="course-subnav-link" data-tab="curriculum" onclick="switchCourseTab('curriculum', this)">
                    <i class="fa-solid fa-list-check"></i><span>{{ !empty($course->is_institute_course) ? 'Course Duration' : 'Curriculum' }}</span>
                </button>
                <button type="button" class="course-subnav-link" data-tab="faqs" onclick="switchCourseTab('faqs', this)">
                    <i class="fa-regular fa-circle-question"></i><span>FAQ's</span>
                </button>
                <button type="button" class="course-subnav-link" data-tab="instructor" onclick="switchCourseTab('instructor', this)">
                    <i class="fa-solid fa-chalkboard-user"></i><span>{{ !empty($course->is_institute_course) ? 'Institute & Trainer' : 'Instructor' }}</span>
                </button>
                <button type="button" class="course-subnav-link" data-tab="reviews" onclick="switchCourseTab('reviews', this)">
                    <i class="fa-regular fa-star"></i><span>Reviews</span>
                </button>
            </div>

            @php
                $overviewLearnPoints = !empty($courseIncludes) ? $courseIncludes : (!empty($topics) ? $topics : (!empty($learningPoints) ? $learningPoints : []));
            @endphp

            <!-- 1. WHAT YOU'LL LEARN (Udemy Signature 2-Column Check Box) -->
            <section id="sec-learn" class="what-you-learn-box course-anchor-section">
                <h2 class="section-card-title">@if(!empty($course->is_institute_course)) Course Highlights @else What you'll learn @endif</h2>
                @if(!empty($overviewLearnPoints) && count($overviewLearnPoints) > 0)
                    <div class="row g-2.5">
                        @foreach($overviewLearnPoints as $pt)
                            <div class="col-md-6">
                                <div class="d-flex align-items-start gap-2.5">
                                    <i class="fa-solid fa-check text-success mt-1 flex-shrink-0" style="font-size: 0.9rem;"></i>
                                    <span style="font-size: 0.88rem; color: #1e293b; line-height: 1.5;">{{ $pt }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted small mb-0">Practical training, guided projects, and step-by-step mastery of {{ $course->title }}.</p>
                @endif
            </section>

            <!-- 2. COURSE OVERVIEW & DESCRIPTION -->
            <section id="sec-overview" class="section-card-white course-anchor-section">
                <h2 class="section-card-title">Course Overview</h2>

                <div class="course-desc-wrapper" id="courseDescWrap">
                    <div class="course-desc-content" style="font-size: 0.96rem; line-height: 1.58; color: #2a2b3f;">
                        {!! nl2br(e($course->description)) !!}
                    </div>
                </div>
                <a href="javascript:void(0)" class="btn-toggle-see-more" id="descSeeMoreBtn" onclick="toggleCourseDescription()">
                    <span id="descToggleText">See more</span> <i class="fa-solid fa-chevron-down" id="descToggleIcon" style="font-size: 0.72rem;"></i>
                </a>

                @if(!empty($course->is_institute_course) && !empty($course->about))
                    <div class="card p-3 my-3 bg-light border-0 rounded-3">
                        <p class="mb-0 text-dark" style="font-size: 0.92rem; line-height: 1.6;">{!! nl2br(e($course->about)) !!}</p>
                    </div>
                @endif

                @if(!empty($course->course_activation_instruction))
                    <div class="alert alert-info mt-3 mb-0 p-3 rounded-3 border-0 bg-primary-subtle" style="font-size: 0.82rem;">
                        <div class="fw-bold text-primary mb-1"><i class="fa-solid fa-circle-info me-1"></i> Course Access & Activation Instructions</div>
                        <div class="text-secondary">{!! nl2br(e($course->course_activation_instruction)) !!}</div>
                    </div>
                @endif

                <!-- Highlights Metric Grid -->
                <div class="row g-2.5 mt-3 pt-3 border-top">
                    <div class="col-6 col-md-4">
                        <div class="d-flex align-items-center gap-2 p-2.5 rounded-3 bg-light">
                            <i class="fa-regular fa-clock text-primary fs-5"></i>
                            <div>
                                <div class="text-muted" style="font-size: 0.68rem;">Duration</div>
                                <div class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $course->duration }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="d-flex align-items-center gap-2 p-2.5 rounded-3 bg-light">
                            <i class="fa-solid fa-layer-group text-success fs-5"></i>
                            <div>
                                <div class="text-muted" style="font-size: 0.68rem;">Modules</div>
                                <div class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $displayModules }} Modules</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="d-flex align-items-center gap-2 p-2.5 rounded-3 bg-light">
                            <i class="fa-regular fa-calendar-days text-info fs-5"></i>
                            <div>
                                <div class="text-muted" style="font-size: 0.68rem;">Month Time</div>
                                <div class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $courseMonthTime }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="d-flex align-items-center gap-2 p-2.5 rounded-3 bg-light">
                            <i class="fa-solid fa-signal text-warning fs-5"></i>
                            <div>
                                <div class="text-muted" style="font-size: 0.68rem;">Skill Level</div>
                                <div class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $course->level }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="d-flex align-items-center gap-2 p-2.5 rounded-3 bg-light">
                            <i class="fa-solid fa-language fs-5" style="color: #9333ea;"></i>
                            <div>
                                <div class="text-muted" style="font-size: 0.68rem;">Language</div>
                                <div class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $incLanguage }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="d-flex align-items-center gap-2 p-2.5 rounded-3 bg-light">
                            <i class="fa-solid fa-certificate text-danger fs-5"></i>
                            <div>
                                <div class="text-muted" style="font-size: 0.68rem;">Certificate</div>
                                <div class="fw-bold text-dark" style="font-size: 0.8rem;">Official Verified</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. EXPLORE TOPICS -->
            <section id="sec-topics" class="section-card-white course-anchor-section">
                @php
                    $displayTopics = !empty($topics) ? $topics : $learningPoints;
                @endphp
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="section-card-title mb-0">{{ !empty($course->is_institute_course) ? 'Key Highlights & Topics' : 'Explore Related Topics' }}</h2>
                    <span class="text-muted small">{{ count($displayTopics) }} Topics</span>
                </div>
                <div class="d-flex flex-column gap-2">
                    @foreach($displayTopics as $idx => $t)
                        <div class="d-flex align-items-start gap-2.5 p-2.5 rounded-3" style="background: #f8fafc; border: 1px solid #eef2f6;">
                            <span class="badge rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold" style="width: 26px; height: 26px; font-size: 0.78rem; background: #0066ff; color: #ffffff;">{{ $loop->iteration }}</span>
                            <span style="font-size: 0.9rem; color: #1e293b; line-height: 1.5;">{{ $t }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- 4. COURSE CONTENT / CURRICULUM -->
            <section id="sec-curriculum" class="section-card-white course-anchor-section">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="section-card-title mb-0">{{ !empty($course->is_institute_course) ? 'Course Duration & Sessions' : 'Curriculum' }}</h2>
                        <span class="text-muted small">
                            {{ $displayModules }} Sections &bull; {{ $displayLectures }} Lectures &bull; {{ $courseMonthTime }} total length
                        </span>
                    </div>
                    @if(!empty($curriculum) && count($curriculum) > 0 && (empty($curriculumDirectItems) || count($curriculumDirectItems) <= 1))
                        <button type="button" class="btn btn-sm btn-link text-primary fw-bold text-decoration-none p-0" id="btnToggleAllSections" onclick="toggleAllCurriculumSections()">
                            Expand all sections
                        </button>
                    @endif
                </div>

                @if(!empty($course->is_institute_course))
                    <div class="card p-3 mb-3 bg-light border-0 rounded-3">
                        <div class="d-flex flex-column gap-2">
                            @if(!empty($course->sessions))
                                <p class="mb-1 text-dark" style="font-size: 0.95rem;"><strong>Session :</strong> <span>{{ $course->sessions }}</span></p>
                            @endif
                            @if(!empty($course->duration))
                                <p class="mb-0 text-dark" style="font-size: 0.95rem;"><strong>Duration :</strong> <span>{{ $course->duration }}</span></p>
                            @endif
                        </div>
                    </div>
                @endif

                @if(!empty($curriculumDirectItems) && count($curriculumDirectItems) > 0)
                    <div class="curriculum-direct-list mb-2">
                        @foreach($curriculumDirectItems as $cItem)
                            <div class="d-flex align-items-start gap-2.5 mb-2 p-2.5 rounded-3" style="background: #f8fafc; border: 1px solid #f1f5f9;">
                                <i class="fa-solid fa-circle-check text-success mt-1 flex-shrink-0" style="font-size: 0.95rem;"></i>
                                <span style="font-size: 0.9rem; color: #1e293b; line-height: 1.55;">{{ $cItem }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if(!empty($curriculum) && count($curriculum) > 0 && (empty($curriculumDirectItems) || count($curriculumDirectItems) <= 1))
                    <div class="accordion accordion-curriculum mt-2" id="courseAccordion">
                        @foreach($curriculum as $idx => $mod)
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="heading{{ $idx }}">
                                    <button class="accordion-button {{ $idx > 1 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $idx }}" aria-expanded="{{ $idx <= 1 ? 'true' : 'false' }}">
                                        <div class="d-flex align-items-center justify-content-between w-100 me-2">
                                            <span>{{ $mod['section'] }}</span>
                                            <span class="text-muted fw-normal small" style="font-size: 0.72rem;">
                                                {{ $mod['lectures'] }} &bull; {{ $mod['duration'] }}
                                            </span>
                                        </div>
                                    </button>
                                </h3>
                                <div id="collapse{{ $idx }}" class="accordion-collapse collapse {{ $idx <= 1 ? 'show' : '' }}">
                                    <div class="accordion-body p-0">
                                        @foreach($mod['items'] as $item)
                                            <div class="lecture-item-row">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="fa-solid fa-circle-play text-primary"></i>
                                                    <span>{{ $item['title'] }}</span>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    @if(!empty($item['preview']))
                                                        <span class="badge bg-primary-subtle text-primary" style="font-size: 0.65rem;">Lesson</span>
                                                    @endif
                                                    <span class="text-muted">{{ $item['duration'] }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- 5. REQUIREMENTS & WHO THIS COURSE IS FOR -->
            <section id="sec-requirements" class="section-card-white course-anchor-section">
                <div class="row g-4">
                    <div class="col-md-6">
                        <h3 class="section-card-title" style="font-size: 1.25rem;">Requirements</h3>
                        @foreach($requirements as $req)
                            <div class="d-flex align-items-start gap-2.5 mb-2" style="font-size: 0.95rem; line-height: 1.55; color: #2a2b3f;">
                                <i class="fa-solid fa-circle-dot text-dark mt-2" style="font-size: 0.35rem;"></i>
                                <span>{{ $req }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="col-md-6">
                        <h3 class="section-card-title" style="font-size: 1.25rem;">Who is this course for?</h3>
                        @foreach($targetAudience as $ta)
                            <div class="d-flex align-items-start gap-2.5 mb-2" style="font-size: 0.95rem; line-height: 1.55; color: #2a2b3f;">
                                <i class="fa-solid fa-check text-success mt-1"></i>
                                <span>{{ $ta }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- 6. FREQUENTLY ASKED QUESTIONS -->
            <section id="sec-faqs" class="section-card-white course-anchor-section">
                <h2 class="section-card-title">Frequently Asked Questions</h2>
                <div class="accordion accordion-curriculum" id="courseFaqAccordion">
                    @foreach($faqs as $fIdx => $faq)
                        <div class="accordion-item">
                            <h3 class="accordion-header" id="faqHeading{{ $fIdx }}">
                                <button class="accordion-button {{ $fIdx > 0 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse{{ $fIdx }}" aria-expanded="{{ $fIdx === 0 ? 'true' : 'false' }}">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fa-regular fa-circle-question text-primary"></i>
                                        <span class="fw-bold">{{ $faq['q'] }}</span>
                                    </div>
                                </button>
                            </h3>
                            <div id="faqCollapse{{ $fIdx }}" class="accordion-collapse collapse {{ $fIdx === 0 ? 'show' : '' }}" data-bs-parent="#courseFaqAccordion">
                                <div class="accordion-body text-secondary" style="font-size: 0.86rem; line-height: 1.6;">
                                    {!! nl2br(e($faq['a'])) !!}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- 7. ABOUT THE INSTRUCTOR -->
            <section id="sec-instructor" class="section-card-white course-anchor-section">
                <h2 class="section-card-title">About the Instructor</h2>
                <div class="d-flex align-items-start gap-3 mb-3">
                    <img src="{{ $course->instructor_avatar }}"
                         alt="{{ $course->instructor_name }}"
                         class="rounded-circle border flex-shrink-0"
                         style="width: 72px; height: 72px; object-fit: cover;"
                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($course->instructor_name) }}&background=0066ff&color=fff&size=160&bold=true';">

                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <a href="{{ $course->instructor_url ?: '#' }}" class="text-decoration-none">
                                <h4 class="fw-bold text-dark mb-0" style="font-size: 1.12rem;">{{ $course->instructor_name }}</h4>
                            </a>
                            <span class="badge bg-primary text-white py-1 px-2" style="font-size: 0.65rem;">Verified Educator</span>
                        </div>
                        <div class="text-primary small fw-semibold">{{ $course->instructor_subtitle ?: ($course->instructor_category . ' Expert') }}</div>

                        @if(!empty($course->instructor_reviews_count) && $course->instructor_reviews_count > 0)
                            <div class="d-flex align-items-center gap-1 text-warning my-1" style="font-size: 0.82rem;">
                                @for($s = 1; $s <= 5; $s++)
                                    @if(($course->instructor_rating ?? 0) >= $s)
                                        <i class="fa-solid fa-star"></i>
                                    @elseif(($course->instructor_rating ?? 0) >= ($s - 0.5))
                                        <i class="fa-solid fa-star-half-stroke"></i>
                                    @else
                                        <i class="fa-regular fa-star text-muted"></i>
                                    @endif
                                @endfor
                                <span class="ms-1 fw-bold text-dark">{{ number_format($course->instructor_rating, 1) }}</span>
                                <span class="text-muted fw-normal">({{ $course->instructor_reviews_count }} reviews)</span>
                            </div>
                        @else
                            <div class="text-muted my-1" style="font-size: 0.76rem;">
                                <i class="fa-regular fa-star text-muted me-1"></i> Course Instructor on Digital Class
                            </div>
                        @endif

                        <div class="mt-2">
                            <a href="{{ $course->instructor_url ?: '#' }}" class="btn btn-sm btn-outline-primary fw-bold" style="font-size: 0.75rem;">
                                <i class="fa-solid fa-chalkboard-user me-1"></i> View Instructor Profile &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <p class="text-secondary small mb-0" style="font-size: 0.85rem; line-height: 1.6;">
                    {{ $course->instructor_bio ?? ($course->short_description ?: ($course->instructor_name . ' provides high quality education and career guidance on Digital Class.')) }}
                </p>

                @if(!empty($course->instructor_education) || !empty($course->instructor_experience))
                    <div class="d-flex flex-wrap gap-3 mt-3 pt-2 border-top">
                        @if(!empty($course->instructor_education))
                            <span class="small text-secondary"><strong>Education & Qualifications:</strong> {{ $course->instructor_education }}</span>
                        @endif
                        @if(!empty($course->instructor_experience))
                            <span class="small text-secondary"><strong>Experience:</strong> {{ $course->instructor_experience }}</span>
                        @endif
                    </div>
                @endif
            </section>

            <!-- 8. STUDENT REVIEWS -->
            <section id="sec-reviews" class="section-card-white course-anchor-section">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="section-card-title mb-0">Student Reviews</h2>
                    <button type="button" class="btn btn-outline-primary btn-sm py-1.5 px-3 fw-semibold" style="font-size: 0.78rem;" data-bs-toggle="modal" data-bs-target="#reviewCourseModal">
                        Write a Review
                    </button>
                </div>

                @if(!empty($reviews) && count($reviews) > 0)
                    <div class="row g-3">
                        @foreach($reviews as $r)
                            @php
                                $revRating = (float) (data_get($r, 'rating') ?? 0);
                                $revAuthor = trim((string) (data_get($r, 'user_name') ?: data_get($r, 'author') ?: 'Student'));
                                $revAvatar = trim((string) (data_get($r, 'user_avatar') ?: data_get($r, 'avatar') ?: ''));
                                $revCreatedAt = data_get($r, 'created_at');
                                $revTime = trim((string) (data_get($r, 'time_ago') ?: ($revCreatedAt instanceof \Carbon\CarbonInterface ? $revCreatedAt->diffForHumans() : ($revCreatedAt ? \Illuminate\Support\Carbon::parse($revCreatedAt)->diffForHumans() : 'Verified Student'))));
                                $revText = trim((string) (data_get($r, 'review_text') ?: data_get($r, 'text') ?: data_get($r, 'comment') ?: ''));
                                $revInitials = collect(explode(' ', $revAuthor))->filter()->take(2)->map(fn($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'S';
                            @endphp
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3 h-100 border">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        @if($revAvatar !== '')
                                            <img src="{{ $revAvatar }}"
                                                 alt="{{ $revAuthor }}"
                                                 class="rounded-circle border flex-shrink-0"
                                                 style="width: 36px; height: 36px; object-fit: cover;"
                                                 onerror="this.style.display='none';this.nextElementSibling.classList.remove('d-none');">
                                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-none d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; font-size: 0.8rem;">
                                                {{ $revInitials }}
                                            </div>
                                        @else
                                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; font-size: 0.8rem;">
                                                {{ $revInitials }}
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-bold text-dark small">{{ $revAuthor }}</div>
                                            <div class="text-warning d-flex align-items-center flex-wrap" style="font-size: 0.72rem; gap: 1px;">
                                                @for($i=1; $i<=5; $i++)
                                                    @if($revRating >= $i)
                                                        <i class="fa-solid fa-star"></i>
                                                    @elseif($revRating >= ($i - 0.5))
                                                        <i class="fa-solid fa-star-half-stroke"></i>
                                                    @else
                                                        <i class="fa-regular fa-star text-muted"></i>
                                                    @endif
                                                @endfor
                                                <span class="text-dark fw-bold ms-1">{{ number_format($revRating, 1) }}</span>
                                                <span class="text-muted ms-1" style="font-size: 0.68rem;">• {{ $revTime }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    @if($revText !== '')
                                        <p class="text-secondary small mb-0" style="line-height: 1.5; white-space: pre-line;">{{ $revText }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 bg-light rounded-3 border">
                        <i class="fa-regular fa-star text-muted fs-3 mb-2"></i>
                        <div class="fw-bold text-dark small">No Reviews Yet</div>
                        <p class="text-muted small mb-3">Be the first student to review this course and share your learning feedback!</p>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3 py-1.5" data-bs-toggle="modal" data-bs-target="#reviewCourseModal">
                            <i class="fa-regular fa-pen-to-square me-1"></i> Write First Review
                        </button>
                    </div>
                @endif
            </section>

        </div>

        <!-- Right Column (4 Cols): Overlapping Udemy Sticky Purchase Card -->
        <div class="col-lg-4 order-1 order-lg-2">
            <div class="sticky-purchase-outer">
                @if(!$isBusinessListingCourse)
                    <div class="sticky-purchase-card">
                        <!-- Top Video/Thumbnail Preview Inside Sticky Card (Uncropped 16:9 with blurred ambient stage; auto-hides when docked so entire card fits in viewport) -->
                        @php
                            $heroThumbSrc = $course->thumbnail ?? 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=600&auto=format&fit=crop&q=80';
                            $heroThumbFallback = 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&auto=format&fit=crop&q=80';
                        @endphp
                        <div class="sticky-card-thumb-wrap d-none d-lg-block">
                            <div class="sticky-card-thumb-stage">
                                <img src="{{ $heroThumbSrc }}" alt="" aria-hidden="true" class="thumb-ambient-bg" onerror="this.style.display='none';">
                                <img src="{{ $heroThumbSrc }}" alt="{{ $course->title }}" class="thumb-main-fg" onerror="this.onerror=null;this.src='{{ $heroThumbFallback }}';">
                            </div>
                            <div class="sticky-card-preview-strip">
                                <i class="fa-solid fa-circle-play text-info"></i>
                                <span>Preview this course</span>
                            </div>
                        </div>

                        <div class="sticky-card-body">
                            <!-- Pricing Header -->
                            <div class="d-flex align-items-baseline gap-2 mb-1 flex-wrap">
                                @if($sellPrice == 0)
                                    <span class="huge-price-display text-success">FREE</span>
                                    @if($mrpPrice > 0)
                                        <span class="text-muted text-decoration-line-through small">₹{{ number_format($mrpPrice) }}</span>
                                    @endif
                                @else
                                    <span class="huge-price-display" id="courseDisplayFinalPrice">₹{{ number_format($sellPrice) }}</span>
                                    @if($mrpPrice > $sellPrice)
                                        <span class="text-muted text-decoration-line-through small" id="courseDisplayOriginalPrice">₹{{ number_format($mrpPrice) }}</span>
                                        <span class="badge bg-success-subtle text-success fw-bold" id="courseDisplayDiscountBadge" style="font-size: 0.72rem;">{{ $course->discount_percentage ?? $course->discount_text ?? round((($mrpPrice - $sellPrice)/$mrpPrice)*100) . '% OFF' }}</span>
                                    @else
                                        <span class="text-muted text-decoration-line-through small" id="courseDisplayOriginalPrice" style="display: none;">₹{{ number_format($sellPrice) }}</span>
                                        <span class="badge bg-success-subtle text-success fw-bold d-none" id="courseDisplayDiscountBadge" style="font-size: 0.72rem;"></span>
                                    @endif
                                @endif
                            </div>

                            <div id="courseCouponSavingsBanner" class="text-success fw-bold small mb-2 d-none" style="font-size: 0.76rem;">
                                <i class="fa-solid fa-gift me-1"></i> Coupon applied: You save <span id="courseCouponSavingsAmount">₹0</span>!
                            </div>

                            <div class="text-danger small fw-semibold mb-3" style="font-size: 0.74rem;">
                                <i class="fa-regular fa-clock me-1"></i> Limited time course offer
                            </div>

                            <!-- Primary CTA Buttons -->
                            @if($isEnrolledUser)
                                <a href="{{ route('customer.course.learn', ['courseId' => $course->id]) }}" class="btn w-100 fw-bold py-2.5 mb-2.5 shadow-sm text-white d-flex align-items-center justify-content-center gap-2" style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); border: none; font-size: 0.9rem; border-radius: 10px;">
                                    <i class="fa-solid fa-circle-play fs-5"></i>
                                    <span>Continue Learning / Watch Lectures</span>
                                </a>
                            @else
                                <button type="button" class="btn w-100 fw-bold py-2.5 mb-2 shadow-sm text-white" id="btnCourseBuyNow" style="background: linear-gradient(135deg, #6d28d9 0%, #7c3aed 100%); border: none; font-size: 0.92rem; border-radius: 10px;" onclick="handleCourseDirectBuy()">
                                    Buy Now
                                </button>

                                <button type="button" class="btn w-100 fw-bold py-2 mb-3" id="btnCourseAddToCart" style="border: 2px solid #7c3aed; color: #6d28d9; background: #ffffff; font-size: 0.85rem; border-radius: 10px;" onclick="handleCourseAddToCart()">
                                    <i class="fa-solid fa-cart-shopping me-1"></i> Add to Cart
                                </button>
                            @endif

                            <!-- Coupon Code Apply Box -->
                            <div class="course-coupon-container mb-3 p-2.5 rounded-3 border" style="background: #faf5ff; border-color: #e9d5ff !important;">
                                <div class="d-flex align-items-center justify-content-between mb-1.5">
                                    <span class="fw-bold text-dark d-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                                        <i class="fa-solid fa-tags text-primary"></i> Have a Coupon Code?
                                    </span>
                                    <span class="badge fw-semibold" style="font-size: 0.65rem; background: #f3e8ff; color: #7c3aed;">Save Extra</span>
                                </div>

                                <div class="input-group input-group-sm mb-1.5" id="courseCouponInputRow">
                                    <input type="text" id="courseCouponCodeInput" class="form-control text-uppercase fw-bold shadow-none" placeholder="Enter coupon code" style="font-size: 0.78rem; letter-spacing: 0.5px; border-color: #d8b4fe;" value="">
                                    <button class="btn text-white fw-bold px-3 shadow-none" type="button" id="btnApplyCourseCoupon" onclick="applyCourseCouponAction()" style="background: #7c3aed; font-size: 0.75rem;">
                                        Apply
                                    </button>
                                </div>

                                <div id="courseAppliedCouponCard" class="d-none align-items-center justify-content-between bg-white px-2 py-1.5 rounded-2 border border-success mb-1.5 shadow-sm">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-circle-check text-success fs-6"></i>
                                        <div>
                                            <strong class="text-success text-uppercase" id="courseAppliedCodeText" style="font-size: 0.78rem;"></strong>
                                            <div class="text-muted" id="courseAppliedSavingsText" style="font-size: 0.68rem;"></div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none fw-semibold" onclick="removeCourseCouponAction()" style="font-size: 0.72rem;">
                                        Remove
                                    </button>
                                </div>

                                <div id="courseCouponAlert" class="small mb-1 py-1 px-2 rounded-2" style="font-size: 0.72rem; display: none;"></div>

                                <div class="d-flex align-items-center gap-1 flex-wrap pt-1 border-top" style="border-color: #f3e8ff !important;" id="quickCourseCouponsList">
                                    <span class="text-muted" style="font-size: 0.68rem;">Available Offers:</span>
                                    @forelse($availableCoupons ?? [] as $ac)
                                        @php
                                            $offText = $ac->discount_type === 'percentage'
                                                ? (intval($ac->discount_value) . '% OFF')
                                                : ('₹' . number_format($ac->discount_value, 0) . ' OFF');
                                            $couponCode = $ac->coupon_code ?? ($ac->code ?? '');
                                        @endphp
                                        <button type="button" class="badge rounded-pill border-0 text-primary py-1 px-2 fw-semibold cursor-pointer" style="background: #eedafc; font-size: 0.65rem;" onclick="applyQuickCoupon('{{ $couponCode }}')">
                                            {{ $couponCode }} ({{ $offText }})
                                        </button>
                                    @empty
                                        <span class="badge rounded-pill border-0 text-muted py-1 px-2 fw-normal" style="background: #f1f5f9; font-size: 0.65rem;">No active coupons right now</span>
                                    @endforelse
                                </div>
                            </div>

                            <!-- This course includes (Compact inside sticky card like Udemy) -->
                            <div class="pt-2.5 border-top">
                                <div class="fw-bold text-dark mb-2" style="font-size: 0.82rem;">This course includes:</div>
                                <div class="d-flex align-items-center justify-content-between mb-1.5 text-dark" style="font-size: 0.76rem;">
                                    <span><i class="fa-solid fa-book-open text-primary me-2" style="width: 16px;"></i>Lectures</span>
                                    <span class="fw-semibold text-secondary">{{ $incLectures }}</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mb-1.5 text-dark" style="font-size: 0.76rem;">
                                    <span><i class="fa-regular fa-clock text-primary me-2" style="width: 16px;"></i>Duration</span>
                                    <span class="fw-semibold text-secondary">{{ $courseMonthTime }}</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between text-dark" style="font-size: 0.76rem;">
                                    <span><i class="fa-solid fa-mobile-screen-button text-primary me-2" style="width: 16px;"></i>Access</span>
                                    <span class="fw-semibold text-secondary">Full Lifetime</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <!-- Sticky Institute Course Information Card -->
                    @php
                        $instThumbSrc = $course->thumbnail ?? 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=600&auto=format&fit=crop&q=80';
                        $instThumbFallback = 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&auto=format&fit=crop&q=80';
                    @endphp
                    <div class="sticky-purchase-card">
                        <div class="sticky-card-thumb-wrap d-none d-lg-block">
                            <div class="sticky-card-thumb-stage">
                                <img src="{{ $instThumbSrc }}" alt="" aria-hidden="true" class="thumb-ambient-bg" onerror="this.style.display='none';">
                                <img src="{{ $instThumbSrc }}" alt="{{ $course->title }}" class="thumb-main-fg" onerror="this.onerror=null;this.src='{{ $instThumbFallback }}';">
                            </div>
                        </div>
                        <div class="sticky-card-body">
                            <h3 class="fw-bold mb-3 pb-2 border-bottom" style="font-size: 1.1rem; color: #1e293b;">
                                <i class="fa-solid fa-graduation-cap text-primary me-2"></i>Course Information
                            </h3>

                            @if(!empty($course->price) && $course->price > 0)
                                <div class="d-flex align-items-baseline gap-2 mb-3 p-2.5 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <span class="fs-4 fw-bold" style="color: #dc2626;">₹{{ number_format($course->selling_price ?: $course->price) }}</span>
                                    @if(!empty($course->original_price) && $course->original_price > ($course->selling_price ?: $course->price))
                                        <span class="text-muted text-decoration-line-through small">₹{{ number_format($course->original_price) }}</span>
                                        @if(!empty($course->discount_percentage))
                                            <span class="badge bg-danger-subtle text-danger fw-bold" style="font-size: 0.72rem;">{{ $course->discount_percentage }}</span>
                                        @endif
                                    @endif
                                </div>
                            @endif

                            <div class="d-flex flex-column gap-2">
                                <div class="d-flex align-items-center justify-content-between py-1 border-bottom border-light">
                                    <span class="text-muted small">Offered By</span>
                                    <span class="fw-semibold text-dark text-end small">{{ $course->instructor_name }}</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between py-1 border-bottom border-light">
                                    <span class="text-muted small">Duration</span>
                                    <span class="fw-semibold text-dark small">{{ $course->duration ?: '3 Months' }}</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between py-1 border-bottom border-light">
                                    <span class="text-muted small">Learning Mode</span>
                                    <span class="fw-semibold text-dark small">{{ $course->access_type ?: 'Classroom / Online' }}</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between py-1">
                                    <span class="text-muted small">Language</span>
                                    <span class="fw-semibold text-dark small">{{ $incLanguage }}</span>
                                </div>
                            </div>

                            @if(!empty($course->instructor_url) && $course->instructor_url !== '#')
                                <div class="mt-3">
                                    <a href="{{ $course->instructor_url }}" class="btn btn-outline-primary btn-sm w-100 fw-semibold py-2 rounded-3">
                                        <i class="fa-solid fa-building me-1"></i> View Instructor Profile &rarr;
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- ========================================================================
         3. "YOU MAY ALSO LIKE" RELATED COURSES (BOTTOM SECTION)
         ======================================================================== -->
    <div class="mt-5 pt-4 border-top">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="section-card-title mb-0" style="font-size: 1.25rem;">You May Also Like</h2>
            <a href="{{ route('courses') }}" class="text-primary text-decoration-none fw-semibold small">
                View All &rarr;
            </a>
        </div>

        <div class="row g-3">
            @foreach($relatedCourses as $rc)
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="related-course-card">
                        <a href="{{ route('course.show', $rc->slug) }}">
                            <img src="{{ $rc->thumbnail }}" alt="{{ $rc->title }}" class="related-thumb-img" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&auto=format&fit=crop&q=80';">
                        </a>
                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <h4 class="fw-bold mb-1" style="font-size: 0.85rem; line-height: 1.35;">
                                <a href="{{ route('course.show', $rc->slug) }}" class="text-dark text-decoration-none">
                                    {{ $rc->title }}
                                </a>
                            </h4>
                            <div class="text-warning small mb-2" style="font-size: 0.72rem;">
                                <i class="fa-solid fa-star"></i> {{ number_format($rc->rating, 1) }}
                                <span class="text-muted ms-1">({{ $rc->reviews_count }})</span>
                            </div>
                            @php
                                $rSellPrice = (float)($rc->selling_price ?? 0);
                                $rMrpPrice = (float)($rc->original_price ?? 0);
                                if ($rSellPrice == 0) {
                                    if (isset($rc->discount_price) && $rc->discount_price > 0 && $rc->price > $rc->discount_price) {
                                        $rSellPrice = (float)$rc->discount_price;
                                        $rMrpPrice = (float)$rc->price;
                                    } else {
                                        $rSellPrice = (float)($rc->price ?? 0);
                                    }
                                }
                                if ($rMrpPrice == 0 && isset($rc->price) && $rc->price > $rSellPrice) {
                                    $rMrpPrice = (float)$rc->price;
                                }
                            @endphp
                            <div class="mt-auto d-flex align-items-baseline gap-2">
                                <span class="fw-bold text-dark" style="font-size: 0.92rem;">₹{{ number_format($rSellPrice) }}</span>
                                @if($rMrpPrice > $rSellPrice && $rSellPrice > 0)
                                    <span class="text-muted text-decoration-line-through small" style="font-size: 0.72rem;">₹{{ number_format($rMrpPrice) }}</span>
                                    <span class="badge bg-success-subtle text-success py-0 px-1" style="font-size: 0.62rem;">{{ $rc->discount_percentage ?? $rc->discount_text ?? round((($rMrpPrice - $rSellPrice)/$rMrpPrice)*100) . '% off' }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

</div>

<!-- Write Review Modal -->
<div class="modal fade" id="reviewCourseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Write a Review for {{ $course->title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('course.review', $course->slug) }}" method="POST">
                @csrf
                <div class="modal-body py-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Your Name</label>
                        <input type="text" name="author" class="form-control" value="{{ auth()->user()?->name ?? '' }}" placeholder="Enter your name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Rating</label>
                        <select name="rating" class="form-select">
                            <option value="5">⭐⭐⭐⭐⭐ (5 Stars - Outstanding)</option>
                            <option value="4">⭐⭐⭐⭐☆ (4 Stars - Very Good)</option>
                            <option value="3">⭐⭐⭐☆☆ (3 Stars - Good)</option>
                            <option value="2">⭐⭐☆☆☆ (2 Stars - Fair)</option>
                            <option value="1">⭐☆☆☆☆ (1 Star - Poor)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Your Feedback</label>
                        <textarea name="comment" class="form-control" rows="3" placeholder="Share your experience taking this course..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-bold">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JavaScript Logic -->
<script>
    function switchCourseTab(tabKey, btn) {
        const btns = document.querySelectorAll('.course-subnav-link');
        btns.forEach(b => b.classList.remove('active'));
        if (btn) {
            btn.classList.add('active');
        } else {
            const match = document.querySelector('.course-subnav-link[data-tab="' + tabKey + '"]');
            if (match) match.classList.add('active');
        }

        const sectionId = tabKey === 'overview' ? 'sec-overview' : ('sec-' + tabKey);
        const target = document.getElementById(sectionId) || document.getElementById('sec-learn');
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function toggleAllCurriculumSections() {
        const btn = document.getElementById('btnToggleAllSections');
        const collapses = document.querySelectorAll('#courseAccordion .accordion-collapse');
        if (!collapses.length || !btn) return;

        const allOpen = Array.from(collapses).every(el => el.classList.contains('show'));
        collapses.forEach(el => {
            const bsCollapse = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
            if (allOpen) {
                bsCollapse.hide();
            } else {
                bsCollapse.show();
            }
        });
        btn.textContent = allOpen ? 'Expand all sections' : 'Collapse all sections';
    }

    function toggleCourseDescription() {
        const wrap = document.getElementById('courseDescWrap');
        const text = document.getElementById('descToggleText');
        const icon = document.getElementById('descToggleIcon');
        if (!wrap || !text || !icon) return;

        const isExpanded = wrap.classList.toggle('expanded');
        if (isExpanded) {
            text.textContent = 'See less';
            icon.className = 'fa-solid fa-chevron-up';
        } else {
            text.textContent = 'See more';
            icon.className = 'fa-solid fa-chevron-down';
            wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Measure site navbar height for sticky topbar & sticky purchase card alignment
        const nav = document.querySelector('.dc-navbar');
        const topbar = document.getElementById('udemyStickyTopbar');
        const stickyCard = document.querySelector('.sticky-purchase-card');
        const hero = document.getElementById('udemyCourseHero');

        function syncStickyOffsets() {
            const navH = nav ? nav.offsetHeight : 66;
            if (topbar) topbar.style.top = navH + 'px';
            const barH = (topbar && window.innerWidth >= 992) ? topbar.offsetHeight : 0;
            if (stickyCard && window.innerWidth >= 992) {
                const topOffset = navH + barH + 14;
                stickyCard.style.top = topOffset + 'px';
                stickyCard.style.maxHeight = 'calc(100vh - ' + (topOffset + 14) + 'px)';
            }
        }
        syncStickyOffsets();
        window.addEventListener('resize', syncStickyOffsets);

        // Toggle Udemy sticky topbar + compact docked sticky card once scrolled past hero
        if (hero && topbar) {
            const heroObs = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    const docked = !entry.isIntersecting && window.scrollY > 120;
                    topbar.classList.toggle('is-visible', docked);
                    if (stickyCard && window.innerWidth >= 992) {
                        stickyCard.classList.toggle('is-docked', docked);
                    }
                });
            }, { threshold: 0.05 });
            heroObs.observe(hero);
        }

        // Scroll-spy for section tabs
        const sectionMap = ['learn', 'topics', 'curriculum', 'faqs', 'instructor', 'reviews'];
        window.addEventListener('scroll', function() {
            let activeKey = 'learn';
            const scrollPos = window.scrollY + 240;
            sectionMap.forEach(function(key) {
                const sec = document.getElementById('sec-' + key);
                if (sec && sec.offsetTop <= scrollPos) {
                    activeKey = key;
                }
            });
            document.querySelectorAll('.course-subnav-link').forEach(function(btn) {
                btn.classList.toggle('active', btn.getAttribute('data-tab') === activeKey);
            });
        }, { passive: true });

        // Hash navigation on load
        const hash = window.location.hash.replace('#', '').replace('sec-', '').toLowerCase();
        if (['overview', 'learn', 'topics', 'curriculum', 'faqs', 'instructor', 'reviews'].includes(hash)) {
            setTimeout(() => switchCourseTab(hash), 120);
        }

        // Description collapse check
        const wrap = document.getElementById('courseDescWrap');
        const descBtn = document.getElementById('descSeeMoreBtn');
        if (wrap && descBtn && wrap.scrollHeight <= 230) {
            descBtn.style.display = 'none';
            wrap.classList.add('expanded');
        }

        // Auto-apply ?couponCode= query param just like Udemy URLs
        const params = new URLSearchParams(window.location.search);
        const urlCoupon = params.get('couponCode') || params.get('coupon');
        if (urlCoupon && urlCoupon.trim()) {
            const couponInput = document.getElementById('courseCouponCodeInput');
            if (couponInput) {
                couponInput.value = urlCoupon.trim().toUpperCase();
                applyCourseCouponAction();
            }
        }
    });

    function showToast(title, message) {
        let toastEl = document.getElementById('dcLiveToast');
        if (!toastEl) {
            toastEl = document.createElement('div');
            toastEl.id = 'dcLiveToast';
            toastEl.style.position = 'fixed';
            toastEl.style.bottom = '24px';
            toastEl.style.right = '24px';
            toastEl.style.zIndex = '9999';
            toastEl.style.background = '#0f172a';
            toastEl.style.color = '#ffffff';
            toastEl.style.padding = '0.75rem 1.25rem';
            toastEl.style.borderRadius = '10px';
            toastEl.style.boxShadow = '0 10px 25px rgba(0,0,0,0.2)';
            toastEl.style.fontSize = '0.85rem';
            toastEl.style.transition = 'all 0.3s ease';
            document.body.appendChild(toastEl);
        }
        toastEl.innerHTML = '<strong>' + title + '</strong>: ' + message;
        toastEl.style.opacity = '1';
        toastEl.style.transform = 'translateY(0)';
        setTimeout(() => {
            toastEl.style.opacity = '0';
            toastEl.style.transform = 'translateY(10px)';
        }, 2500);
    }

    let baseCoursePrice = {{ (float)$sellPrice }};
    let activeCoursePrice = {{ (float)$sellPrice }};
    let activeCourseCoupon = null;
    let activeCourseDiscount = 0;

    function applyQuickCoupon(code) {
        const input = document.getElementById('courseCouponCodeInput');
        if (input) {
            input.value = code;
            applyCourseCouponAction();
        }
    }

    async function applyCourseCouponAction() {
        const input = document.getElementById('courseCouponCodeInput');
        const alertEl = document.getElementById('courseCouponAlert');
        const btn = document.getElementById('btnApplyCourseCoupon');
        const code = (input ? input.value : '').trim().toUpperCase();

        if (!code) {
            if (alertEl) {
                alertEl.className = 'small mb-1 py-1 px-2 rounded-2 text-danger bg-danger-subtle';
                alertEl.textContent = 'Please enter a coupon code';
                alertEl.style.display = 'block';
            }
            return;
        }

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
        }

        try {
            const response = await fetch('{{ route("coupons.validate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    code: code,
                    total: baseCoursePrice,
                    context: 'course'
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                activeCourseCoupon = data.code;
                activeCourseDiscount = parseFloat(data.discount_amount) || 0;
                activeCoursePrice = Math.max(0, parseFloat(data.total) || (baseCoursePrice - activeCourseDiscount));

                const formattedFinal = '₹' + Math.round(activeCoursePrice).toLocaleString('en-IN');
                const formattedOrig = '₹' + Math.round(baseCoursePrice).toLocaleString('en-IN');

                const finalPriceEl = document.getElementById('courseDisplayFinalPrice');
                const origPriceEl = document.getElementById('courseDisplayOriginalPrice');
                const stickyFinalEl = document.getElementById('stickyBarFinalPrice');
                const stickyOrigEl = document.getElementById('stickyBarOriginalPrice');
                const discountBadgeEl = document.getElementById('courseDisplayDiscountBadge');
                const savingsBanner = document.getElementById('courseCouponSavingsBanner');
                const savingsAmount = document.getElementById('courseCouponSavingsAmount');

                if (finalPriceEl) finalPriceEl.textContent = formattedFinal;
                if (stickyFinalEl) stickyFinalEl.textContent = formattedFinal;
                if (origPriceEl) {
                    origPriceEl.textContent = formattedOrig;
                    origPriceEl.style.display = 'inline';
                }
                if (stickyOrigEl) {
                    stickyOrigEl.textContent = formattedOrig;
                    stickyOrigEl.style.display = 'inline';
                }
                if (discountBadgeEl) {
                    const discountPct = Math.round((activeCourseDiscount / (baseCoursePrice || 1)) * 100);
                    discountBadgeEl.textContent = discountPct + '% EXTRA OFF';
                    discountBadgeEl.classList.remove('d-none');
                }
                if (savingsBanner && savingsAmount) {
                    savingsAmount.textContent = '₹' + activeCourseDiscount.toLocaleString('en-IN', {minimumFractionDigits: 2});
                    savingsBanner.classList.remove('d-none');
                }

                const mobilePriceEl = document.querySelector('.mobile-sticky-purchase-bar .fs-5');
                if (mobilePriceEl) {
                    mobilePriceEl.textContent = formattedFinal;
                }

                const inputRow = document.getElementById('courseCouponInputRow');
                if (inputRow) inputRow.classList.add('d-none');
                const card = document.getElementById('courseAppliedCouponCard');
                if (card) {
                    card.classList.remove('d-none');
                    card.classList.add('d-flex');
                }
                const codeText = document.getElementById('courseAppliedCodeText');
                if (codeText) codeText.textContent = data.code;
                const savingsText = document.getElementById('courseAppliedSavingsText');
                if (savingsText) savingsText.textContent = 'Saved ₹' + activeCourseDiscount.toLocaleString('en-IN', {minimumFractionDigits: 2});

                if (alertEl) {
                    alertEl.className = 'small mb-1 py-1 px-2 rounded-2 text-success bg-success-subtle';
                    alertEl.textContent = data.message || 'Coupon applied successfully!';
                    alertEl.style.display = 'block';
                }

                showToast('Coupon Applied', `Code ${data.code} applied! Saved ₹${activeCourseDiscount.toFixed(2)}`);
            } else {
                if (alertEl) {
                    alertEl.className = 'small mb-1 py-1 px-2 rounded-2 text-danger bg-danger-subtle';
                    alertEl.textContent = data.message || 'Invalid coupon code';
                    alertEl.style.display = 'block';
                }
            }
        } catch (err) {
            if (alertEl) {
                alertEl.className = 'small mb-1 py-1 px-2 rounded-2 text-danger bg-danger-subtle';
                alertEl.textContent = 'Failed to validate coupon. Please try again.';
                alertEl.style.display = 'block';
            }
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Apply';
            }
        }
    }

    function removeCourseCouponAction() {
        activeCourseCoupon = null;
        activeCourseDiscount = 0;
        activeCoursePrice = baseCoursePrice;

        const formattedBase = '₹' + Math.round(baseCoursePrice).toLocaleString('en-IN');
        const finalPriceEl = document.getElementById('courseDisplayFinalPrice');
        const stickyFinalEl = document.getElementById('stickyBarFinalPrice');
        const origPriceEl = document.getElementById('courseDisplayOriginalPrice');
        const discountBadgeEl = document.getElementById('courseDisplayDiscountBadge');
        const savingsBanner = document.getElementById('courseCouponSavingsBanner');

        if (finalPriceEl) finalPriceEl.textContent = formattedBase;
        if (stickyFinalEl) stickyFinalEl.textContent = formattedBase;
        if (origPriceEl) {
            @if($mrpPrice > $sellPrice)
                origPriceEl.textContent = '₹{{ number_format($mrpPrice) }}';
                origPriceEl.style.display = 'inline';
            @else
                origPriceEl.style.display = 'none';
            @endif
        }
        if (discountBadgeEl) {
            @if($mrpPrice > $sellPrice)
                discountBadgeEl.textContent = '{{ $course->discount_percentage ?? $course->discount_text ?? round((($mrpPrice - $sellPrice)/$mrpPrice)*100) . "% OFF" }}';
            @else
                discountBadgeEl.classList.add('d-none');
            @endif
        }
        if (savingsBanner) savingsBanner.classList.add('d-none');

        const mobilePriceEl = document.querySelector('.mobile-sticky-purchase-bar .fs-5');
        if (mobilePriceEl) {
            mobilePriceEl.textContent = formattedBase;
        }

        const card = document.getElementById('courseAppliedCouponCard');
        if (card) {
            card.classList.remove('d-flex');
            card.classList.add('d-none');
        }
        const inputRow = document.getElementById('courseCouponInputRow');
        if (inputRow) inputRow.classList.remove('d-none');
        const codeInput = document.getElementById('courseCouponCodeInput');
        if (codeInput) codeInput.value = '';

        const alertEl = document.getElementById('courseCouponAlert');
        if (alertEl) alertEl.style.display = 'none';

        showToast('Coupon Removed', 'Standard course pricing restored.');
    }

    function handleCourseAddToCart() {
        const item = {
            id: '{{ $course->id }}',
            type: 'Course',
            title: {!! json_encode($course->title) !!},
            price: activeCoursePrice,
            original_price: {{ (float)($mrpPrice > $sellPrice ? $mrpPrice : 0) }},
            thumbnail: {!! json_encode($course->thumbnail_url ?: ($course->thumbnail ?: '')) !!},
            seller_id: {{ $course->seller_id ?? 1 }},
            coupon_code: activeCourseCoupon,
            discount_amount: activeCourseDiscount
        };
        addToCart(item);
    }

    function handleCourseDirectBuy() {
        handleCourseAddToCart();
        setTimeout(() => {
            if (window.DC_AUTH && window.DC_AUTH.isLoggedIn && window.DC_AUTH.isCustomer) {
                window.location.href = "{{ route('checkout') }}";
            } else if (window.DC_AUTH && window.DC_AUTH.isLoggedIn && !window.DC_AUTH.isCustomer) {
                window.location.href = "{{ route('customer.login', ['redirect_to' => route('checkout')]) }}";
            } else {
                window.location.href = "{{ route('customer.register', ['redirect_to' => route('checkout')]) }}";
            }
        }, 250);
    }
</script>

@if(!$isBusinessListingCourse)
<!-- Mobile Sticky Purchase Bar (Bottom Fixed on Phones) -->
<div class="mobile-sticky-purchase-bar d-lg-none">
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div>
            <div class="d-flex align-items-baseline gap-1.5">
                @if($sellPrice == 0)
                    <span class="fw-bold fs-5 text-success">FREE</span>
                @else
                    <span class="fw-bold fs-5 text-dark">₹{{ number_format($sellPrice) }}</span>
                    @if($mrpPrice > $sellPrice)
                        <span class="text-muted text-decoration-line-through small" style="font-size: 0.72rem;">₹{{ number_format($mrpPrice) }}</span>
                    @endif
                @endif
            </div>
            @if($mrpPrice > $sellPrice)
                <span class="badge bg-success-subtle text-success fw-bold" style="font-size: 0.65rem;">
                    {{ $course->discount_percentage ?? $course->discount_text ?? round((($mrpPrice - $sellPrice)/$mrpPrice)*100) . '% OFF' }}
                </span>
            @endif
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm px-3 rounded-pill fw-semibold" onclick="handleCourseAddToCart()" title="Add to Cart">
                <i class="fa-solid fa-cart-shopping"></i>
            </button>
            <button type="button" class="btn btn-primary btn-sm px-4 rounded-pill fw-bold" style="background-color: #0066ff;" onclick="handleCourseDirectBuy()">
                Buy Now
            </button>
        </div>
    </div>
</div>
@endif

@endsection
