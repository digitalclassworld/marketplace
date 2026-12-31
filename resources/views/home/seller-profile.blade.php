@extends('layouts.app')

@section('title', $instructor['name'] . ' | Instructor Profile & Courses - Digital Class')

@section('meta_description', Str::limit(strip_tags($instructor['bio']), 160))
@section('meta_keywords', $instructor['name'] . ', ' . $instructor['category'] . ', online courses, instructor profile, Digital Class')

@section('styles')
<style>
    .udemy-profile-shell {
        background: #ffffff;
        min-height: calc(100vh - 140px);
        padding-bottom: 4.5rem;
    }

    /* Full-width Purple Wave Banner matching Udemy Instructor Profile */
    .udemy-purple-banner {
        position: relative;
        height: 196px;
        background: linear-gradient(125deg, #5624d0 0%, #6d28d2 55%, #7c3aed 100%);
        overflow: hidden;
    }
    .udemy-purple-banner svg {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
    }

    .udemy-profile-container {
        max-width: 1180px;
        margin: 0 auto;
        padding: 0 1.25rem;
    }

    /* Overlapping Circular Avatar */
    .udemy-avatar-wrap {
        position: relative;
        margin-top: -76px;
        margin-bottom: 1.1rem;
        width: 152px;
        height: 152px;
        z-index: 5;
    }
    .udemy-avatar-img {
        width: 152px;
        height: 152px;
        border-radius: 50%;
        object-fit: cover;
        border: 5px solid #ffffff;
        box-shadow: 0 6px 20px rgba(15, 23, 42, 0.14);
        background: #ffffff;
    }

    /* Hero Header Row */
    .udemy-hero-grid {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 2rem;
        margin-bottom: 2.5rem;
        flex-wrap: wrap;
    }
    .udemy-instructor-name {
        font-family: var(--dc-font-heading, 'Plus Jakarta Sans', sans-serif);
        font-size: 2.15rem;
        font-weight: 700;
        color: #1c1d1f;
        letter-spacing: -0.02em;
        line-height: 1.18;
        margin: 0 0 0.45rem;
    }
    .udemy-instructor-headline {
        font-size: 1.05rem;
        color: #2d2f31;
        font-weight: 400;
        line-height: 1.45;
        max-width: 560px;
        margin: 0;
    }

    .udemy-stats-group {
        display: flex;
        align-items: center;
        gap: 2.25rem;
        padding-top: 0.35rem;
        flex-wrap: wrap;
    }
    .udemy-stat-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 1rem;
        color: #1c1d1f;
    }
    .udemy-stat-value {
        font-weight: 700;
        color: #1c1d1f;
    }
    .udemy-stat-label {
        color: #4b5563;
        font-weight: 400;
    }
    .udemy-reviews-link {
        color: #1c1d1f;
        text-decoration: underline;
        text-underline-offset: 3px;
        font-weight: 500;
    }
    .udemy-reviews-link:hover {
        color: #5624d0;
    }

    /* All Courses Carousel Section */
    .udemy-courses-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1.25rem;
    }
    .udemy-section-heading {
        font-family: var(--dc-font-heading, 'Plus Jakarta Sans', sans-serif);
        font-size: 1.5rem;
        font-weight: 700;
        color: #1c1d1f;
        margin: 0;
    }
    .udemy-carousel-controls {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .udemy-nav-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1px solid #d1d7dc;
        background: #ffffff;
        color: #1c1d1f;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .udemy-nav-circle:hover {
        border-color: #5624d0;
        color: #5624d0;
        background: #f5f3ff;
    }

    .udemy-courses-track {
        display: grid;
        grid-auto-flow: column;
        grid-auto-columns: calc((100% - 48px) / 4);
        gap: 16px;
        overflow-x: auto;
        scroll-behavior: smooth;
        scrollbar-width: none;
        padding: 4px 2px 12px;
    }
    .udemy-courses-track::-webkit-scrollbar {
        display: none;
    }

    @media (max-width: 1100px) {
        .udemy-courses-track {
            grid-auto-columns: calc((100% - 32px) / 3);
        }
    }
    @media (max-width: 768px) {
        .udemy-purple-banner {
            height: 150px;
        }
        .udemy-avatar-wrap, .udemy-avatar-img {
            width: 120px;
            height: 120px;
        }
        .udemy-avatar-wrap {
            margin-top: -60px;
        }
        .udemy-instructor-name {
            font-size: 1.7rem;
        }
        .udemy-courses-track {
            grid-auto-columns: calc((100% - 16px) / 1.35);
        }
    }

    .udemy-course-card {
        border: 1px solid #d1d7dc;
        border-radius: 10px;
        background: #ffffff;
        overflow: hidden;
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .udemy-course-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
        border-color: #a855f7;
        color: inherit;
    }
    .udemy-card-thumb {
        width: 100%;
        aspect-ratio: 16 / 9;
        object-fit: cover;
        background: #f3f4f6;
        border-bottom: 1px solid #e5e7eb;
    }
    .udemy-card-body {
        padding: 0.85rem 0.9rem 1rem;
        display: flex;
        flex-direction: column;
        flex: 1;
    }
    .udemy-card-title {
        font-size: 0.96rem;
        font-weight: 700;
        color: #1c1d1f;
        line-height: 1.32;
        margin-bottom: 0.35rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 2.55em;
    }
    .udemy-card-author {
        font-size: 0.78rem;
        color: #6a6f73;
        margin-bottom: 0.55rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .udemy-card-meta-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.4rem;
        margin-bottom: 0.65rem;
    }
    .udemy-badge-bestseller {
        background: #c2f0e8;
        color: #0d4b44;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 4px;
    }
    .udemy-rating-pill {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        border: 1px solid #d1d7dc;
        border-radius: 4px;
        padding: 1px 6px;
        font-size: 0.74rem;
        font-weight: 700;
        color: #1c1d1f;
    }
    .udemy-ratings-count {
        border: 1px solid #d1d7dc;
        border-radius: 4px;
        padding: 1px 6px;
        font-size: 0.72rem;
        color: #6a6f73;
    }
    .udemy-price-row {
        margin-top: auto;
        display: flex;
        align-items: baseline;
        gap: 0.5rem;
    }
    .udemy-price-now {
        font-size: 1rem;
        font-weight: 800;
        color: #1c1d1f;
    }
    .udemy-price-old {
        font-size: 0.85rem;
        color: #6a6f73;
        text-decoration: line-through;
    }

    /* Editorial Bio Section ("Hi, I'm ...") */
    .udemy-bio-section {
        margin-top: 2.75rem;
        padding-top: 2rem;
        border-top: 1px solid #e5e7eb;
    }
    .udemy-bio-heading {
        font-family: var(--dc-font-heading, 'Plus Jakarta Sans', sans-serif);
        font-size: 1.75rem;
        font-weight: 700;
        color: #1c1d1f;
        margin-bottom: 1rem;
    }
    .udemy-bio-copy {
        max-width: 780px;
        font-size: 1rem;
        line-height: 1.75;
        color: #2d2f31;
        white-space: pre-line;
    }

    /* Student Reviews Section */
    .udemy-reviews-section {
        margin-top: 3rem;
        padding-top: 2rem;
        border-top: 1px solid #e5e7eb;
    }
    .udemy-review-card {
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 1.15rem;
        background: #ffffff;
        height: 100%;
    }
</style>
@endsection

@section('content')
<div class="udemy-profile-shell">

    <!-- 1. Vibrant Purple Flowing Wave Banner -->
    <div class="udemy-purple-banner">
        <svg viewBox="0 0 1440 220" preserveAspectRatio="none" aria-hidden="true">
            <path d="M-40,180 C210,-40 430,240 620,110 C820,-30 980,210 1490,40"
                  fill="none" stroke="rgba(216, 180, 254, 0.35)" stroke-width="28" stroke-linecap="round" />
            <path d="M410,-30 C490,90 540,170 670,240"
                  fill="none" stroke="rgba(216, 180, 254, 0.32)" stroke-width="26" stroke-linecap="round" />
            <path d="M1120,230 C1190,110 1310,60 1480,105"
                  fill="none" stroke="rgba(216, 180, 254, 0.32)" stroke-width="26" stroke-linecap="round" />
        </svg>
    </div>

    <div class="udemy-profile-container">

        <!-- 2. Overlapping Circular Portrait -->
        <div class="udemy-avatar-wrap">
            <img src="{{ $instructor['avatar'] }}"
                 alt="{{ $instructor['name'] }}"
                 class="udemy-avatar-img"
                 onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($instructor['name']) }}&background=5624d0&color=fff&size=256&bold=true';">
        </div>

        <!-- 3. Instructor Identity & Right-Side Learner / Review Stats -->
        <div class="udemy-hero-grid">
            <div>
                <h1 class="udemy-instructor-name">{{ $instructor['name'] }}</h1>
                <p class="udemy-instructor-headline">{{ $instructor['headline'] }}</p>
            </div>

            <div class="udemy-stats-group">
                <div class="udemy-stat-item">
                    <i class="fa-solid fa-users" style="color: #6d28d2;"></i>
                    <span class="udemy-stat-value">{{ number_format($instructor['learners']) }}</span>
                    <span class="udemy-stat-label">Learners</span>
                </div>

                <div class="udemy-stat-item">
                    <i class="fa-solid fa-star text-warning"></i>
                    <span class="udemy-stat-value">
                        {{ $instructor['reviews_count'] > 0 ? number_format($instructor['rating'], 1) : 'New' }}
                    </span>
                    <a href="#seller-reviews" class="udemy-reviews-link">
                        {{ number_format($instructor['reviews_count']) }} {{ Str::plural('Review', $instructor['reviews_count']) }}
                    </a>
                </div>
            </div>
        </div>

        <!-- 4. All Courses Showcase Carousel -->
        <div>
            <div class="udemy-courses-header">
                <h2 class="udemy-section-heading">All courses ({{ $courses->count() }})</h2>

                @if($courses->count() > 1)
                    <div class="udemy-carousel-controls">
                        <button type="button" class="udemy-nav-circle" aria-label="Previous courses" onclick="scrollSellerCourses(-1)">
                            <i class="fa-solid fa-chevron-left small"></i>
                        </button>
                        <button type="button" class="udemy-nav-circle" aria-label="Next courses" onclick="scrollSellerCourses(1)">
                            <i class="fa-solid fa-chevron-right small"></i>
                        </button>
                    </div>
                @endif
            </div>

            @if($courses->isEmpty())
                <div class="border rounded-3 p-4 text-center text-muted bg-light small">
                    No published courses listed by {{ $instructor['name'] }} yet.
                </div>
            @else
                <div class="udemy-courses-track" id="sellerCoursesTrack">
                    @foreach($courses as $c)
                        <a href="{{ $c->url }}" class="udemy-course-card">
                            <img src="{{ $c->thumbnail }}"
                                 alt="{{ $c->title }}"
                                 class="udemy-card-thumb"
                                 onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=600&auto=format&fit=crop&q=80';">
                            <div class="udemy-card-body">
                                <div class="udemy-card-title">{{ $c->title }}</div>
                                <div class="udemy-card-author">{{ $c->instructor_name }}</div>

                                <div class="udemy-card-meta-row">
                                    <span class="udemy-badge-bestseller">{{ $c->badge }}</span>
                                    @if($c->reviews_count > 0)
                                        <span class="udemy-rating-pill">
                                            <i class="fa-solid fa-star text-warning" style="font-size: 0.7rem;"></i>
                                            {{ number_format($c->rating, 1) }}
                                        </span>
                                        <span class="udemy-ratings-count">{{ number_format($c->reviews_count) }} ratings</span>
                                    @else
                                        <span class="udemy-ratings-count">{{ $c->level }}</span>
                                    @endif
                                </div>

                                <div class="udemy-price-row">
                                    @if($c->is_free)
                                        <span class="udemy-price-now text-success">Free</span>
                                    @else
                                        <span class="udemy-price-now">₹{{ number_format($c->sale_price, 2) }}</span>
                                        @if($c->original_price > $c->sale_price)
                                            <span class="udemy-price-old">₹{{ number_format($c->original_price, 2) }}</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- 5. "Hi, I'm [Instructor Name]" Editorial Bio Section (No private phone/email/address) -->
        <section class="udemy-bio-section">
            <h2 class="udemy-bio-heading">Hi, I'm {{ $instructor['name'] }}</h2>
            <div class="udemy-bio-copy">{{ $instructor['bio'] }}</div>
        </section>

        <!-- 6. Student Reviews Section -->
        <section class="udemy-reviews-section" id="seller-reviews">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <h3 class="udemy-section-heading" style="font-size: 1.35rem;">
                    <i class="fa-solid fa-star text-warning me-2"></i>
                    Student Reviews ({{ $instructor['reviews_count'] }})
                </h3>
                @if($instructor['reviews_count'] > 0)
                    <span class="fw-bold text-dark">{{ number_format($instructor['rating'], 1) }} out of 5</span>
                @endif
            </div>

            @if($reviews->isEmpty())
                <div class="border rounded-3 p-4 text-center text-muted bg-light small">
                    No student reviews submitted yet for {{ $instructor['name'] }}.
                </div>
            @else
                <div class="row g-3">
                    @foreach($reviews as $rev)
                        <div class="col-md-6">
                            <div class="udemy-review-card">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="fw-bold text-dark small">{{ $rev->reviewer_name ?: 'Verified Learner' }}</div>
                                    <div class="text-warning small">
                                        @for($st = 1; $st <= 5; $st++)
                                            <i class="fa-{{ $st <= (int) ($rev->rating ?? 5) ? 'solid' : 'regular' }} fa-star"></i>
                                        @endfor
                                    </div>
                                </div>
                                @if(!empty($rev->item_title))
                                    <div class="small text-primary fw-semibold mb-1">{{ $rev->item_title }}</div>
                                @endif
                                <p class="text-secondary small mb-0">{{ $rev->comment ?: ($rev->review_text ?? '') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

    </div>
</div>
@endsection

@section('scripts')
<script>
    function scrollSellerCourses(direction) {
        const track = document.getElementById('sellerCoursesTrack');
        if (!track) return;
        const step = Math.max(300, track.clientWidth * 0.75);
        track.scrollBy({ left: direction * step, behavior: 'smooth' });
    }
</script>
@endsection
