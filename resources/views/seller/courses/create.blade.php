@extends('seller.layouts.seller')

@section('title', 'Add Course - Digital Class Seller')

@section('styles')
<style>
    /* Course Add Process Theme Styles */
    .process-hero-banner {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.25rem 1.5rem;
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        gap: 1.25rem;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
    }
    .process-hero-icon {
        width: 52px;
        height: 52px;
        background: linear-gradient(135deg, #0066ff 0%, #0052cc 100%);
        color: #ffffff;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(0, 102, 255, 0.25);
    }
    .process-hero-title {
        font-size: 1.35rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.01em;
    }
    .process-hero-sub {
        font-size: 0.85rem;
        color: #64748b;
        margin: 0.15rem 0 0;
    }

    /* 5-Step Process Milestone Bar */
    .milestone-steps-row {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 0.75rem;
        margin-bottom: 1.5rem;
    }
    .milestone-step-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.75rem 0.9rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        position: relative;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
    }
    .milestone-step-card.active {
        border-color: #0066ff;
        background: #eff6ff;
        box-shadow: 0 2px 8px rgba(0, 102, 255, 0.12);
    }
    .milestone-step-card.completed {
        border-color: #10b981;
        background: #f0fdf4;
    }
    .milestone-badge {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 800;
        font-size: 0.8rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .milestone-step-card.active .milestone-badge {
        background: #0066ff;
        color: #ffffff;
    }
    .milestone-step-card.completed .milestone-badge {
        background: #10b981;
        color: #ffffff;
    }
    .milestone-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }
    .milestone-step-card.active .milestone-title {
        color: #0066ff;
    }
    .milestone-sub {
        font-size: 0.68rem;
        color: #64748b;
        line-height: 1.2;
        margin-top: 2px;
    }

    /* 2-Column Wizard + Live Preview Layout */
    .course-wizard-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 370px;
        gap: 1.5rem;
        align-items: start;
    }
    .course-form-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
    }
    .milestone-step-card[onclick] {
        cursor: pointer;
    }
    .milestone-step-card[onclick]:hover {
        border-color: #93c5fd;
        transform: translateY(-1px);
    }
    .course-preview-sticky {
        position: sticky;
        top: 86px;
    }
    .live-preview-shell {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1.15rem;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.03);
    }
    .live-preview-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.9rem;
    }
    .live-preview-heading {
        font-size: 0.86rem;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }
    .live-preview-badge {
        font-size: 0.65rem;
        font-weight: 800;
        letter-spacing: 0.4px;
        background: #dcfce7;
        color: #15803d;
        padding: 0.2rem 0.5rem;
        border-radius: 999px;
    }

    /* Right Form Content Pane */
    .course-form-content {
        padding: 2rem 2.25rem;
        background: #ffffff;
    }
    .pane-header-title {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 0.35rem;
    }
    .pane-header-sub {
        font-size: 0.82rem;
        color: #64748b;
        margin-bottom: 1.75rem;
    }

    /* Form Fields */
    .field-label {
        font-size: 0.82rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 0.4rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .field-label .req {
        color: #ef4444;
        margin-left: 2px;
    }
    .custom-input, .custom-select, .custom-textarea {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0.65rem 0.9rem;
        font-size: 0.875rem;
        color: #0f172a;
        width: 100%;
        transition: border-color 0.2s, box-shadow 0.2s;
        background: #ffffff;
    }
    .custom-input:focus, .custom-select:focus, .custom-textarea:focus {
        border-color: #0066ff;
        box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.12);
        outline: none;
    }

    /* Sections & Lectures Builder (Step 2) */
    .section-block {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        margin-bottom: 1rem;
        overflow: hidden;
        background: #ffffff;
    }
    .section-header {
        background: #f8fafc;
        padding: 0.75rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid #e2e8f0;
    }
    .section-title-text {
        font-weight: 700;
        font-size: 0.88rem;
        color: #0f172a;
    }
    .lecture-item {
        padding: 0.65rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px dashed #f1f5f9;
        font-size: 0.82rem;
        color: #334155;
    }
    .lecture-item:last-child {
        border-bottom: none;
    }
    .lecture-left {
        display: flex;
        align-items: center;
        gap: 0.65rem;
    }
    .lecture-duration {
        font-size: 0.75rem;
        color: #64748b;
        font-family: monospace;
    }

    /* Live Preview Card (Step 4) */
    .course-preview-box {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
        max-width: 360px;
    }
    .preview-thumb-wrap {
        width: 100%;
        height: 180px;
        background: #0f172a;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .preview-thumb-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .preview-heart-btn {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 32px;
        height: 32px;
        background: rgba(255, 255, 255, 0.9);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ef4444;
        font-size: 0.85rem;
        border: none;
    }
    .preview-body {
        padding: 1rem 1.15rem;
    }
    .preview-title {
        font-weight: 800;
        font-size: 0.95rem;
        color: #0f172a;
        line-height: 1.3;
        margin-bottom: 0.4rem;
    }
    .preview-desc {
        font-size: 0.76rem;
        color: #64748b;
        line-height: 1.35;
        margin-bottom: 0.65rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .preview-rating-row {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.75rem;
        color: #f59e0b;
        margin-bottom: 0.65rem;
    }
    .preview-price-row {
        display: flex;
        align-items: baseline;
        gap: 0.5rem;
    }
    .preview-curr-price {
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
    }
    .preview-orig-price {
        font-size: 0.85rem;
        color: #94a3b8;
        text-decoration: line-through;
    }
    .preview-off-badge {
        font-size: 0.68rem;
        font-weight: 800;
        background: #fee2e2;
        color: #ef4444;
        padding: 0.15rem 0.4rem;
        border-radius: 4px;
    }

    /* Wizard Action Buttons */
    .wizard-actions-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 2rem;
        padding-top: 1.25rem;
        border-top: 1px solid #f1f5f9;
    }
    .btn-step-back {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 0.55rem 1.25rem;
        border-radius: 8px;
        transition: all 0.15s;
    }
    .btn-step-back:hover {
        background: #f8fafc;
        color: #0f172a;
    }
    .btn-step-next {
        background: #0066ff;
        border: 1px solid #0066ff;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 0.55rem 1.4rem;
        border-radius: 8px;
        transition: all 0.15s;
    }
    .btn-step-next:hover {
        background: #0052cc;
        border-color: #0052cc;
        color: #ffffff;
    }
    .btn-step-publish {
        background: #10b981;
        border: 1px solid #10b981;
        color: #ffffff;
        font-weight: 800;
        font-size: 0.88rem;
        padding: 0.6rem 1.6rem;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.25);
        transition: all 0.15s;
    }
    .btn-step-publish:hover {
        background: #059669;
        border-color: #059669;
        color: #ffffff;
    }

    .course-mode-card {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 18px;
        padding: 1.75rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: all 0.25s ease;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    }
    .course-mode-card:hover {
        border-color: #f97316;
        transform: translateY(-4px);
        box-shadow: 0 16px 32px rgba(249, 115, 22, 0.12);
    }
    .course-mode-icon-wrap {
        width: 72px;
        height: 72px;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.9rem;
        margin: 0 auto 1rem;
    }
    .btn-proceed-orange {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        border: none;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.92rem;
        padding: 0.72rem 1.4rem;
        border-radius: 10px;
        transition: all 0.2s ease;
        box-shadow: 0 4px 14px rgba(249, 115, 22, 0.3);
    }
    .btn-proceed-orange:hover {
        background: linear-gradient(135deg, #ea580c 0%, #c2410c 100%);
        color: #ffffff;
        transform: translateY(-1px);
    }
    .mode-compare-list {
        list-style: none;
        padding: 0;
        margin: 0;
        font-size: 0.8rem;
        line-height: 1.45;
    }
    .mode-compare-list li {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
        margin-bottom: 0.42rem;
    }
    @media (max-width: 991px) {
        .milestone-steps-row {
            grid-template-columns: 1fr;
        }
        .course-wizard-layout {
            grid-template-columns: 1fr;
        }
        .course-preview-sticky {
            position: static;
        }
    }
</style>
@endsection

@section('content')
@php
    $requestedType = request('type');
    $hasInitialMode = in_array($requestedType, ['build', 'list'], true) || $errors->any() || old('listing_mode');
    $initialMode = old('listing_mode', $requestedType === 'list' ? 'list_and_sell' : 'build_and_sell');
@endphp
<div class="container-fluid px-0">

    <!-- STEP 0: CHOOSE COURSE CREATION / LISTING TYPE -->
    <div id="courseTypeSelectorStage" class="{{ $hasInitialMode ? 'd-none' : '' }} mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">Choose How You Want to Add Your Course</h1>
                <p class="text-muted small mb-0">
                    Select <strong>Build &amp; Sell</strong> if you have pre-recorded videos for the in-app course player, or <strong>List &amp; Sell</strong> for live classes, workshops, events, test series, PDFs &amp; notes.
                </p>
            </div>
            <a href="{{ route('seller.courses.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to My Courses
            </a>
        </div>

        <div class="row g-4">
            <!-- CARD 1: BUILD & SELL -->
            <div class="col-lg-6">
                <div class="course-mode-card">
                    <div class="text-center mb-3">
                        <div class="course-mode-icon-wrap" style="background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); color: #ea580c; border: 1px solid #fed7aa;">
                            <i class="fa-solid fa-circle-play"></i>
                        </div>
                        <span class="badge rounded-pill px-3 py-1 mb-2 fw-bold" style="background: #eff6ff; color: #1d4ed8; font-size: 0.7rem;">PRE-RECORDED VIDEO COURSE PLAYER</span>
                        <h3 class="fw-bold text-dark mb-2" style="font-size: 1.35rem;">Build &amp; Sell</h3>
                        <p class="text-muted small mb-0" style="line-height: 1.5;">
                            <strong>(Note:)</strong> You must have pre-recorded video lectures to build a course or content. Students will view, buy, and learn your courses or content directly inside the Digital Class Website &amp; App.
                        </p>
                    </div>

                    <div class="rounded-3 p-3 mb-3 border" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                        <div class="fw-bold text-success small mb-2">
                            <i class="fa-solid fa-circle-check me-1"></i> What Is Included
                        </div>
                        <ul class="mode-compare-list text-dark">
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>Chapter-wise &amp; lecture-wise course builder with video player on Digital Class Website &amp; App</span></li>
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>Attach PDFs, study notes &amp; downloadable resources per lesson</span></li>
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>Instant online checkout, auto-enrollment, access validity control &amp; Q&amp;A discussion</span></li>
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>Student progress tracking &amp; earned completion certificates upon finishing</span></li>
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>0% upfront listing fee &amp; direct payouts to your Seller Wallet</span></li>
                        </ul>
                    </div>

                    <div class="rounded-3 p-3 mb-4 border" style="background: #fffbeb; border-color: #fde68a !important;">
                        <div class="fw-bold text-warning-emphasis small mb-2">
                            <i class="fa-solid fa-circle-xmark text-danger me-1"></i> What Is Not Included / Requirements
                        </div>
                        <ul class="mode-compare-list text-muted">
                            <li><i class="fa-solid fa-xmark text-danger mt-1 flex-shrink-0"></i><span>Video shooting, editing &amp; studio recording are <strong>not included</strong> &mdash; you must upload or link your pre-recorded videos</span></li>
                            <li><i class="fa-solid fa-xmark text-danger mt-1 flex-shrink-0"></i><span>Not meant for offline-only batches or live Zoom/classroom links without recorded content</span></li>
                            <li><i class="fa-solid fa-xmark text-danger mt-1 flex-shrink-0"></i><span>Paid ad spend (Google / Meta Ads) is not included with free listing</span></li>
                        </ul>
                    </div>

                    <div class="mt-auto text-center">
                        <button type="button" class="btn btn-proceed-orange w-100" onclick="selectCourseType('build_and_sell')">
                            Click To Proceed Next &rarr;
                        </button>
                    </div>
                </div>
            </div>

            <!-- CARD 2: LIST & SELL -->
            <div class="col-lg-6">
                <div class="course-mode-card">
                    <div class="text-center mb-3">
                        <div class="course-mode-icon-wrap" style="background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); color: #0066ff; border: 1px solid #bfdbfe;">
                            <i class="fa-solid fa-bullhorn"></i>
                        </div>
                        <span class="badge rounded-pill px-3 py-1 mb-2 fw-bold" style="background: #f5f3ff; color: #6d28d9; font-size: 0.7rem;">LIVE CLASSES, WORKSHOPS, TEST SERIES, PDF &amp; NOTES</span>
                        <h3 class="fw-bold text-dark mb-2" style="font-size: 1.35rem;">List &amp; Sell</h3>
                        <p class="text-muted small mb-0" style="line-height: 1.5;">
                            <strong>(Note:)</strong> You can list your courses, Live Classes, Workshops, Programs, Events, Test Series, PDFs, Notes or any educational content to sell and capture student enrollments.
                        </p>
                    </div>

                    <div class="rounded-3 p-3 mb-3 border" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                        <div class="fw-bold text-success small mb-2">
                            <i class="fa-solid fa-circle-check me-1"></i> What Is Included
                        </div>
                        <ul class="mode-compare-list text-dark">
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>Marketplace listing page for Live Classes, Offline/Hybrid Batches, Workshops, Events, Programs, Test Series, PDFs &amp; Notes</span></li>
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>Showcase pricing, MRP/discount badges, coupons, syllabus outline, batch mode &amp; institute details</span></li>
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>Direct online enrollment orders &amp; student inquiries delivered straight to your Seller Dashboard</span></li>
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>Search &amp; category discovery across Digital Class Marketplace with 0% upfront fee</span></li>
                            <li><i class="fa-solid fa-check text-success mt-1 flex-shrink-0"></i><span>Direct student-seller chat &amp; ratings/reviews showcase</span></li>
                        </ul>
                    </div>

                    <div class="rounded-3 p-3 mb-4 border" style="background: #fffbeb; border-color: #fde68a !important;">
                        <div class="fw-bold text-warning-emphasis small mb-2">
                            <i class="fa-solid fa-circle-xmark text-danger me-1"></i> What Is Not Included / Requirements
                        </div>
                        <ul class="mode-compare-list text-muted">
                            <li><i class="fa-solid fa-xmark text-danger mt-1 flex-shrink-0"></i><span>Built-in recorded video course player is <strong>not included</strong> (pre-recorded video lectures are optional here; choose <strong>Build &amp; Sell</strong> for hosted video streaming)</span></li>
                            <li><i class="fa-solid fa-xmark text-danger mt-1 flex-shrink-0"></i><span>Live streaming tool (Zoom / Google Meet / classroom venue) is <strong>not bundled</strong> &mdash; deliver via your own live link or offline center</span></li>
                            <li><i class="fa-solid fa-xmark text-danger mt-1 flex-shrink-0"></i><span>Paid promotional ads and custom video production are not included</span></li>
                        </ul>
                    </div>

                    <div class="mt-auto text-center">
                        <button type="button" class="btn btn-proceed-orange w-100" onclick="selectCourseType('list_and_sell')">
                            Click To Proceed Next &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN 4-STEP WIZARD STAGE -->
    <div id="courseWizardStage" class="{{ $hasInitialMode ? '' : 'd-none' }}">

    <!-- Active Course Type Banner -->
    <div class="alert border rounded-3 mb-3 py-2.5 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white shadow-xs">
        <div class="d-flex align-items-center gap-2 small">
            <span class="badge rounded-pill px-2.5 py-1 fw-bold" id="activeModeBadge" style="background: #eff6ff; color: #1d4ed8;">
                {{ $initialMode === 'list_and_sell' ? 'List & Sell' : 'Build & Sell' }}
            </span>
            <span class="text-dark fw-medium" id="activeModeSummary">
                {{ $initialMode === 'list_and_sell'
                    ? 'Listing a Course, Live Class, Workshop, Event, Test Series, PDF or Notes (video upload optional).'
                    : 'Building a pre-recorded video course hosted for learners on Digital Class Web & App.' }}
            </span>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" onclick="backToCourseTypeSelector()">
            <i class="fa-solid fa-arrow-left-long me-1"></i> Change Course Type
        </button>
    </div>

    <!-- Top Process Hero Banner (Matching Screenshot) -->
    <div class="process-hero-banner">
        <div class="process-hero-icon">
            <i class="fa-solid fa-circle-play"></i>
        </div>
        <div>
            <h1 class="process-hero-title">Course Add Process</h1>
            <p class="process-hero-sub">Sell online courses like Udemy</p>
        </div>
    </div>

    <!-- 5-Stage Milestone Flow Bar -->
    <div class="milestone-steps-row">
        <!-- 1. Go to Add Course -->
        <div class="milestone-step-card completed">
            <div class="milestone-badge"><i class="fa-solid fa-check"></i></div>
            <div>
                <div class="milestone-title">1. Go to Add Course</div>
                <div class="milestone-sub">Seller dashboard se Add Course par click kare</div>
            </div>
        </div>

        <!-- 2. Basic Information -->
        <div class="milestone-step-card active" id="milestone-step-1" onclick="goToStep(1)">
            <div class="milestone-badge">2</div>
            <div>
                <div class="milestone-title">2. Basic Information</div>
                <div class="milestone-sub">Course ka basic details fill kare</div>
            </div>
        </div>

        <!-- 3. Upload Content -->
        <div class="milestone-step-card" id="milestone-step-2" onclick="goToStep(2)">
            <div class="milestone-badge">3</div>
            <div>
                <div class="milestone-title">3. Upload Content</div>
                <div class="milestone-sub">Video lectures, PDFs, resources add kare</div>
            </div>
        </div>

        <!-- 4. Pricing & Publish -->
        <div class="milestone-step-card" id="milestone-step-3" onclick="goToStep(3)">
            <div class="milestone-badge">4</div>
            <div>
                <div class="milestone-title">4. Pricing & Publish</div>
                <div class="milestone-sub">Price set kare aur publish kare</div>
            </div>
        </div>

        <!-- 5. Preview & Publish -->
        <div class="milestone-step-card" id="milestone-step-4" onclick="goToStep(4)">
            <div class="milestone-badge">5</div>
            <div>
                <div class="milestone-title">5. Preview & Publish</div>
                <div class="milestone-sub">Final review karke publish kare</div>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
            <strong class="d-block mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i> Please fix the errors below:</strong>
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Main Course Wizard Form -->
    <form action="{{ route('seller.courses.store') }}" method="POST" id="courseAddForm" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="listing_mode" id="inputListingMode" value="{{ $initialMode }}">

        <div class="course-wizard-layout">
            <!-- Left Column: Active Step Form -->
            <div class="course-form-card">
                <div class="course-form-content">

                    <!-- ========================================== -->
                    <!-- STEP 1: BASIC INFORMATION                  -->
                    <!-- ========================================== -->
                    <div class="step-pane" id="step-pane-1">
                        <h2 class="pane-header-title">Basic Information</h2>
                        <p class="pane-header-sub">Provide the essential details about your course</p>

                        <div class="mb-3">
                            <label class="field-label">Course Title <span class="req">*</span></label>
                            <input type="text"
                                   name="title"
                                   id="inputTitle"
                                   class="custom-input @error('title') is-invalid @enderror"
                                   placeholder="Complete Digital Marketing Course"
                                   value="{{ old('title', 'Complete Digital Marketing Course') }}"
                                   required
                                   oninput="updateLivePreview()">
                        </div>

                        <div class="mb-3">
                            <label class="field-label">Short Description <span class="req">*</span></label>
                            <textarea name="short_description"
                                      id="inputShortDesc"
                                      rows="3"
                                      class="custom-textarea @error('short_description') is-invalid @enderror"
                                      placeholder="Learn digital marketing from basics to advanced with practical examples."
                                      required
                                      oninput="updateLivePreview()">{{ old('short_description', 'Learn digital marketing from basics to advanced with practical examples.') }}</textarea>
                        </div>

                        <div class="mb-3 {{ $initialMode === 'list_and_sell' ? '' : 'd-none' }}" id="listSellFormatRow">
                            <label class="field-label">Listing Content Type (List &amp; Sell)</label>
                            <select id="inputListSellFormat" class="custom-select" onchange="syncListingFormatToAccess()">
                                <option value="Live Classes">Live Classes / Online Batch</option>
                                <option value="Workshops & Events">Workshops / Seminars / Events</option>
                                <option value="Programs & Offline Batch">Programs / Offline Classroom Coaching</option>
                                <option value="Test Series">Test Series &amp; Mock Exams</option>
                                <option value="PDF & Study Notes">PDF / E-Books / Study Notes</option>
                                <option value="Full Course Listing">Complete Course Listing</option>
                            </select>
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Shown in List &amp; Sell mode so students know exactly what format they are enrolling in.</small>
                        </div>

                        <div class="mb-3">
                            <label class="field-label">Category <span class="req">*</span></label>
                            <select name="category" id="inputCategory" class="custom-select" required onchange="updateLivePreview()">
                                <option value="Digital Marketing" {{ old('category') == 'Digital Marketing' ? 'selected' : '' }}>Digital Marketing</option>
                                <option value="IT & Software" {{ old('category') == 'IT & Software' ? 'selected' : '' }}>IT & Software</option>
                                <option value="Programming" {{ old('category') == 'Programming' ? 'selected' : '' }}>Programming & Development</option>
                                <option value="Design & Creative" {{ old('category') == 'Design & Creative' ? 'selected' : '' }}>Design & Creative</option>
                                <option value="Business & Finance" {{ old('category') == 'Business & Finance' ? 'selected' : '' }}>Business & Finance</option>
                                <option value="Spoken English" {{ old('category') == 'Spoken English' ? 'selected' : '' }}>Spoken English & Languages</option>
                                <option value="Academics" {{ old('category') == 'Academics' ? 'selected' : '' }}>Academics & Tuitions</option>
                            </select>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="field-label">Language <span class="req">*</span></label>
                                <select name="language" id="inputLanguage" class="custom-select" required onchange="updateLivePreview()">
                                    <option value="Hindi" {{ old('language') == 'Hindi' ? 'selected' : '' }}>Hindi</option>
                                    <option value="English" {{ old('language') == 'English' ? 'selected' : '' }}>English</option>
                                    <option value="Hinglish" {{ old('language') == 'Hinglish' ? 'selected' : '' }}>Hinglish (Hindi + English)</option>
                                    <option value="Gujarati" {{ old('language') == 'Gujarati' ? 'selected' : '' }}>Gujarati</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="field-label">Level <span class="req">*</span></label>
                                <select name="level" id="inputLevel" class="custom-select" required onchange="updateLivePreview()">
                                    <option value="Beginner" {{ old('level') == 'Beginner' ? 'selected' : '' }}>Beginner</option>
                                    <option value="Intermediate" {{ old('level') == 'Intermediate' ? 'selected' : '' }}>Intermediate</option>
                                    <option value="Advanced" {{ old('level') == 'Advanced' ? 'selected' : '' }}>Advanced</option>
                                    <option value="All Levels" {{ old('level') == 'All Levels' ? 'selected' : '' }}>All Levels</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="field-label">Course Thumbnail (Upload File or Enter Image URL)</label>
                            <input type="file" name="thumbnail_file" id="inputThumbnailFile" class="form-control form-control-sm mb-2" accept="image/*" onchange="previewUploadedThumb(this)">
                            <input type="text"
                                   name="thumbnail"
                                   id="inputThumbnailUrl"
                                   class="custom-input"
                                   placeholder="Or enter direct image URL (optional)"
                                   value="{{ old('thumbnail') }}"
                                   oninput="updateLivePreview()">
                            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Leave empty to use the standard default course thumbnail.</small>
                        </div>

                        <div class="wizard-actions-bar">
                            <div></div>
                            <button type="button" class="btn-step-next" onclick="goToStep(2)">
                                Next &rarr;
                            </button>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- STEP 2: COURSE CONTENT (UPLOAD CONTENT)    -->
                    <!-- ========================================== -->
                    <div class="step-pane d-none" id="step-pane-2">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <h2 class="pane-header-title mb-0">Course Content</h2>
                            <button type="button" class="btn btn-sm btn-primary fw-bold" onclick="addNewSection()">
                                <i class="fa-solid fa-plus me-1"></i> Add Section
                            </button>
                        </div>
                        <p class="pane-header-sub" id="step2Subtext">
                            {{ $initialMode === 'list_and_sell'
                                ? 'Add syllabus topics, workshop schedule, PDFs, or test modules (pre-recorded video uploads are optional in List & Sell mode).'
                                : 'Upload your pre-recorded video lectures, PDFs, and study resources chapter by chapter.' }}
                        </p>

                        <!-- Sections Container -->
                        <div id="sectionsContainer">
                            <!-- Section 1 -->
                            <div class="section-block" id="section-1">
                                <div class="section-header">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-folder text-primary"></i>
                                        <span class="section-title-text" contenteditable="true">1. Introduction to Digital Marketing</span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeSection('section-1')" title="Delete section">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                                <div class="lectures-list" id="lectures-section-1">
                                    <div class="lecture-item">
                                        <div class="lecture-left">
                                            <i class="fa-regular fa-circle-play text-primary"></i>
                                            <span>1.1 What is Digital Marketing?</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="lecture-duration">12:45</span>
                                            <button type="button" class="btn btn-link text-muted p-0" onclick="this.closest('.lecture-item').remove()" title="Delete">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="lecture-item">
                                        <div class="lecture-left">
                                            <i class="fa-regular fa-circle-play text-primary"></i>
                                            <span>1.2 Types of Digital Marketing</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="lecture-duration">10:20</span>
                                            <button type="button" class="btn btn-link text-muted p-0" onclick="this.closest('.lecture-item').remove()" title="Delete">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="lecture-item">
                                        <div class="lecture-left">
                                            <i class="fa-regular fa-circle-play text-primary"></i>
                                            <span>1.3 Career Opportunities</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="lecture-duration">15:10</span>
                                            <button type="button" class="btn btn-link text-muted p-0" onclick="this.closest('.lecture-item').remove()" title="Delete">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-2 bg-light bg-opacity-50 border-top">
                                    <button type="button" class="btn btn-sm btn-link text-primary fw-bold text-decoration-none p-0" onclick="addLectureToSection('lectures-section-1')">
                                        <i class="fa-solid fa-plus me-1"></i> Add Lecture
                                    </button>
                                </div>
                            </div>

                            <!-- Section 2 -->
                            <div class="section-block" id="section-2">
                                <div class="section-header">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-folder text-primary"></i>
                                        <span class="section-title-text" contenteditable="true">2. SEO Mastery</span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeSection('section-2')" title="Delete section">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                                <div class="lectures-list" id="lectures-section-2">
                                    <div class="lecture-item">
                                        <div class="lecture-left">
                                            <i class="fa-regular fa-circle-play text-primary"></i>
                                            <span>2.1 On-Page SEO Checklist</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="lecture-duration">18:30</span>
                                            <button type="button" class="btn btn-link text-muted p-0" onclick="this.closest('.lecture-item').remove()">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-2 bg-light bg-opacity-50 border-top">
                                    <button type="button" class="btn btn-sm btn-link text-primary fw-bold text-decoration-none p-0" onclick="addLectureToSection('lectures-section-2')">
                                        <i class="fa-solid fa-plus me-1"></i> Add Lecture
                                    </button>
                                </div>
                            </div>

                            <!-- Section 3 -->
                            <div class="section-block" id="section-3">
                                <div class="section-header">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-folder text-primary"></i>
                                        <span class="section-title-text" contenteditable="true">3. Social Media Marketing</span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeSection('section-3')" title="Delete section">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                                <div class="lectures-list" id="lectures-section-3">
                                    <div class="lecture-item">
                                        <div class="lecture-left">
                                            <i class="fa-regular fa-circle-play text-primary"></i>
                                            <span>3.1 Meta Ads Strategy 2026</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="lecture-duration">22:15</span>
                                            <button type="button" class="btn btn-link text-muted p-0" onclick="this.closest('.lecture-item').remove()">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-2 bg-light bg-opacity-50 border-top">
                                    <button type="button" class="btn btn-sm btn-link text-primary fw-bold text-decoration-none p-0" onclick="addLectureToSection('lectures-section-3')">
                                        <i class="fa-solid fa-plus me-1"></i> Add Lecture
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="wizard-actions-bar">
                            <button type="button" class="btn-step-back" onclick="goToStep(1)">
                                &larr; Back
                            </button>
                            <button type="button" class="btn-step-next" onclick="goToStep(3)">
                                Next &rarr;
                            </button>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- STEP 3: PRICING & ACCESS (PRICING & PUBLISH) -->
                    <!-- ========================================== -->
                    <div class="step-pane d-none" id="step-pane-3">
                        <h2 class="pane-header-title">Pricing & Access</h2>
                        <p class="pane-header-sub">Price set kare aur publish kare</p>

                        <!-- Free / Paid Radio -->
                        <div class="d-flex align-items-center gap-4 mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_free" id="priceRadioFree" value="1" onchange="togglePaidInputs(false)">
                                <label class="form-check-label fw-bold text-dark" for="priceRadioFree">
                                    Free Course
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_free" id="priceRadioPaid" value="0" checked onchange="togglePaidInputs(true)">
                                <label class="form-check-label fw-bold text-dark" for="priceRadioPaid">
                                    Paid Course
                                </label>
                            </div>
                        </div>

                        <!-- Price Inputs -->
                        <div class="row g-3 mb-3" id="paidPriceInputsRow">
                            <div class="col-md-6">
                                <label class="field-label">Price (₹) <span class="req">*</span></label>
                                <input type="number"
                                       name="price"
                                       id="inputPrice"
                                       class="custom-input"
                                       placeholder="2999"
                                       value="{{ old('price', 2999) }}"
                                       min="0"
                                       step="1"
                                       oninput="updateLivePreview()">
                            </div>
                            <div class="col-md-6">
                                <label class="field-label">Discount Price (Optional)</label>
                                <input type="number"
                                       name="discount_price"
                                       id="inputDiscountPrice"
                                       class="custom-input"
                                       placeholder="1999"
                                       value="{{ old('discount_price', 1999) }}"
                                       min="0"
                                       step="1"
                                       oninput="updateLivePreview()">
                            </div>
                        </div>

                        <!-- Course Access Dropdown -->
                        <div class="mb-3">
                            <label class="field-label">Course Access <span class="req">*</span></label>
                            <select name="access_type" id="inputAccessType" class="custom-select" required onchange="updateLivePreview()">
                                <option value="Lifetime Access" {{ old('access_type') == 'Lifetime Access' ? 'selected' : '' }}>Lifetime Access</option>
                                <option value="1 Year Access" {{ old('access_type') == '1 Year Access' ? 'selected' : '' }}>1 Year Access</option>
                                <option value="6 Months Access" {{ old('access_type') == '6 Months Access' ? 'selected' : '' }}>6 Months Access</option>
                                <option value="3 Months Access" {{ old('access_type') == '3 Months Access' ? 'selected' : '' }}>3 Months Access</option>
                            </select>
                        </div>

                        <!-- Feature Checkboxes -->
                        <div class="border rounded-3 p-3 mb-3 bg-light bg-opacity-50">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="certificate_included" id="checkCertificate" value="1" checked onchange="updateLivePreview()">
                                <label class="form-check-label fw-semibold text-dark small" for="checkCertificate">
                                    <i class="fa-solid fa-certificate text-primary me-1"></i> Allow Certificate
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="qa_enabled" id="checkQa" value="1" checked onchange="updateLivePreview()">
                                <label class="form-check-label fw-semibold text-dark small" for="checkQa">
                                    <i class="fa-solid fa-comments text-success me-1"></i> Enable Discussion (Q&A)
                                </label>
                            </div>
                        </div>

                        <div class="wizard-actions-bar">
                            <button type="button" class="btn-step-back" onclick="goToStep(2)">
                                &larr; Back
                            </button>
                            <button type="button" class="btn-step-next" onclick="goToStep(4)">
                                Next &rarr;
                            </button>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- STEP 4: PREVIEW & PUBLISH                  -->
                    <!-- ========================================== -->
                    <div class="step-pane d-none" id="step-pane-4">
                        <h2 class="pane-header-title">Preview & Publish</h2>
                        <p class="pane-header-sub">Verify your course details in the live marketplace preview on the right before publishing</p>

                        <div class="border rounded-3 p-4 bg-light bg-opacity-50 mb-3">
                            <h6 class="fw-bold text-dark mb-3">
                                <i class="fa-solid fa-circle-check text-success me-1"></i> Final Submission Checklist
                            </h6>
                            <div class="d-flex flex-column gap-2 small">
                                <div class="d-flex align-items-center justify-content-between py-1 border-bottom">
                                    <span class="text-muted">Course Title</span>
                                    <span class="fw-bold text-dark" id="confirmTitle">Complete Digital Marketing Course</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between py-1 border-bottom">
                                    <span class="text-muted">Course Mode</span>
                                    <span class="fw-bold text-primary" id="confirmMode">{{ $initialMode === 'list_and_sell' ? 'List & Sell' : 'Build & Sell' }}</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between py-1 border-bottom">
                                    <span class="text-muted">Curriculum Content</span>
                                    <span class="fw-bold text-dark" id="confirmCurriculum">3 Sections &bull; 8 Lectures</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between py-1">
                                    <span class="text-muted">Final Selling Price</span>
                                    <span class="fw-bold text-success" id="confirmPrice">₹1,999</span>
                                </div>
                            </div>
                        </div>

                        <div class="alert alert-info py-2.5 px-3 small rounded-3 mb-0">
                            <i class="fa-solid fa-info-circle me-1"></i>
                            Review your live marketplace card and specifications on the right panel. When ready, click <strong>Publish Course</strong> below.
                        </div>

                        <div class="wizard-actions-bar">
                            <button type="button" class="btn-step-back" onclick="goToStep(3)">
                                &larr; Back
                            </button>
                            <button type="submit" class="btn-step-publish">
                                <i class="fa-solid fa-cloud-arrow-up me-1"></i> Publish Course
                            </button>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Right Column: Persistent Sticky Live Preview -->
            <div class="course-preview-sticky">
                <div class="live-preview-shell">
                    <div class="live-preview-header">
                        <div class="live-preview-heading">
                            <i class="fa-solid fa-eye text-primary"></i>
                            <span>Live Course Preview</span>
                        </div>
                        <span class="live-preview-badge">REAL-TIME</span>
                    </div>

                    <div class="course-preview-box mb-3" style="max-width: 100%;">
                        <div class="preview-thumb-wrap">
                            <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=500&auto=format&fit=crop&q=80" id="previewImg" alt="Course Thumbnail">
                            <span class="badge position-absolute top-0 start-0 m-2 px-2 py-1 fw-bold" id="previewModePill" style="background: rgba(15, 23, 42, 0.85); color: #ffffff; font-size: 0.68rem;">
                                {{ $initialMode === 'list_and_sell' ? 'List & Sell' : 'Build & Sell' }}
                            </span>
                            <button type="button" class="preview-heart-btn" title="Wishlist">
                                <i class="fa-solid fa-heart"></i>
                            </button>
                        </div>
                        <div class="preview-body">
                            <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1" style="font-size: 0.68rem;" id="previewCategoryBadge">Digital Marketing</span>
                                <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.68rem;" id="previewLevelBadge">Beginner</span>
                            </div>
                            <div class="preview-title" id="previewTitle">Complete Digital Marketing Course</div>
                            <div class="preview-desc" id="previewDesc">Learn digital marketing from basics to advanced with practical examples.</div>
                            <div class="small text-muted mb-2 d-flex align-items-center justify-content-between" style="font-size: 0.72rem;">
                                <span><i class="fa-solid fa-layer-group me-1 text-primary"></i><span id="previewCurriculumCount">3 Sections &bull; 8 Lectures</span></span>
                                <span><i class="fa-solid fa-globe me-1"></i><span id="previewLanguageBadge">Hindi</span></span>
                            </div>
                            <div class="preview-rating-row">
                                <i class="fa-solid fa-star"></i>
                                <span class="fw-bold text-dark">4.8</span>
                                <span class="text-muted">(New Listing Preview)</span>
                            </div>
                            <div class="preview-price-row">
                                <span class="preview-curr-price" id="previewPrice">₹1,999</span>
                                <span class="preview-orig-price" id="previewOrigPrice">₹2,999</span>
                                <span class="preview-off-badge" id="previewOffBadge">33% OFF</span>
                            </div>
                        </div>
                    </div>

                    <div class="border rounded-3 p-3 bg-light bg-opacity-50">
                        <h6 class="fw-bold text-dark mb-2 small">
                            <i class="fa-solid fa-circle-check text-success me-1"></i> Course Specification Checklist
                        </h6>
                        <table class="table table-sm table-borderless small mb-0">
                            <tbody>
                                <tr>
                                    <td class="text-muted" style="width: 118px;">Category:</td>
                                    <td class="fw-bold text-dark text-end" id="summaryCategory">Digital Marketing</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Language:</td>
                                    <td class="fw-bold text-dark text-end" id="summaryLanguage">Hindi</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Level:</td>
                                    <td class="fw-bold text-dark text-end" id="summaryLevel">Beginner</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Access:</td>
                                    <td class="fw-bold text-dark text-end" id="summaryAccess">Lifetime Access</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Curriculum:</td>
                                    <td class="fw-bold text-dark text-end" id="summaryCurriculum">3 Sections, 8 Lectures</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Certificate:</td>
                                    <td class="fw-bold text-success text-end" id="summaryCert">Included</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Discussion/Q&A:</td>
                                    <td class="fw-bold text-primary text-end" id="summaryQa">Enabled</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let currentStep = 1;

    function selectCourseType(mode) {
        const selectorStage = document.getElementById('courseTypeSelectorStage');
        const wizardStage = document.getElementById('courseWizardStage');
        const modeInput = document.getElementById('inputListingMode');
        const badge = document.getElementById('activeModeBadge');
        const summary = document.getElementById('activeModeSummary');
        const formatRow = document.getElementById('listSellFormatRow');
        const step2Sub = document.getElementById('step2Subtext');

        if (modeInput) modeInput.value = mode;
        const isList = mode === 'list_and_sell';

        if (badge) {
            badge.textContent = isList ? 'List & Sell' : 'Build & Sell';
            badge.style.background = isList ? '#f5f3ff' : '#eff6ff';
            badge.style.color = isList ? '#6d28d9' : '#1d4ed8';
        }
        if (summary) {
            summary.textContent = isList
                ? 'Listing a Course, Live Class, Workshop, Event, Test Series, PDF or Notes (video upload optional).'
                : 'Building a pre-recorded video course hosted for learners on Digital Class Web & App.';
        }
        if (formatRow) formatRow.classList.toggle('d-none', !isList);
        if (step2Sub) {
            step2Sub.textContent = isList
                ? 'Add syllabus topics, workshop schedule, PDFs, or test modules (pre-recorded video uploads are optional in List & Sell mode).'
                : 'Upload your pre-recorded video lectures, PDFs, and study resources chapter by chapter.';
        }

        if (selectorStage) selectorStage.classList.add('d-none');
        if (wizardStage) wizardStage.classList.remove('d-none');
        goToStep(1);
        updateLivePreview();
    }

    function backToCourseTypeSelector() {
        const selectorStage = document.getElementById('courseTypeSelectorStage');
        const wizardStage = document.getElementById('courseWizardStage');
        if (wizardStage) wizardStage.classList.add('d-none');
        if (selectorStage) selectorStage.classList.remove('d-none');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function syncListingFormatToAccess() {
        const fmt = document.getElementById('inputListSellFormat')?.value;
        const accessSelect = document.getElementById('inputAccessType');
        if (!fmt || !accessSelect) return;
        let opt = Array.from(accessSelect.options).find(o => o.value === fmt);
        if (!opt) {
            opt = new Option(fmt, fmt);
            accessSelect.add(opt, 0);
        }
        accessSelect.value = fmt;
        updateLivePreview();
    }

    function goToStep(step) {
        currentStep = step;

        // Update 4-step sidebar buttons
        for (let i = 1; i <= 4; i++) {
            const pane = document.getElementById('step-pane-' + i);
            const btn = document.getElementById('step-nav-' + i);
            const milestone = document.getElementById('milestone-step-' + i);

            if (pane) pane.classList.add('d-none');
            if (btn) {
                btn.classList.remove('active');
                if (i < step) {
                    btn.classList.add('completed');
                } else {
                    btn.classList.remove('completed');
                }
            }
            if (milestone) {
                milestone.classList.remove('active');
                if (i < step) {
                    milestone.classList.add('completed');
                } else {
                    milestone.classList.remove('completed');
                }
            }
        }

        const activePane = document.getElementById('step-pane-' + step);
        const activeBtn = document.getElementById('step-nav-' + step);
        const activeMilestone = document.getElementById('milestone-step-' + step);

        if (activePane) activePane.classList.remove('d-none');
        if (activeBtn) activeBtn.classList.add('active');
        if (activeMilestone) activeMilestone.classList.add('active');

        updateLivePreview();
        window.scrollTo({ top: 120, behavior: 'smooth' });
    }

    function togglePaidInputs(isPaid) {
        const row = document.getElementById('paidPriceInputsRow');
        const priceInput = document.getElementById('inputPrice');
        if (isPaid) {
            row.style.display = 'flex';
        } else {
            row.style.display = 'none';
            if (priceInput) priceInput.value = '0';
        }
        updateLivePreview();
    }

    function previewUploadedThumb(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('previewImg').src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function updateLivePreview() {
        const title = document.getElementById('inputTitle')?.value?.trim() || 'Complete Digital Marketing Course';
        const desc = document.getElementById('inputShortDesc')?.value?.trim() || 'Learn digital marketing from basics to advanced with practical examples.';
        const cat = document.getElementById('inputCategory')?.value || 'Digital Marketing';
        const lang = document.getElementById('inputLanguage')?.value || 'Hindi';
        const level = document.getElementById('inputLevel')?.value || 'Beginner';
        const access = document.getElementById('inputAccessType')?.value || 'Lifetime Access';
        const modeVal = document.getElementById('inputListingMode')?.value || 'build_and_sell';
        const modeLabel = modeVal === 'list_and_sell' ? 'List & Sell' : 'Build & Sell';
        const thumbUrl = document.getElementById('inputThumbnailUrl')?.value?.trim();
        const isFree = document.getElementById('priceRadioFree')?.checked;
        const price = parseFloat(document.getElementById('inputPrice')?.value) || 0;
        const discountPrice = parseFloat(document.getElementById('inputDiscountPrice')?.value) || 0;
        const cert = document.getElementById('checkCertificate')?.checked;
        const qa = document.getElementById('checkQa')?.checked;

        const sections = document.querySelectorAll('#sectionsContainer .section-block').length;
        const lectures = document.querySelectorAll('#sectionsContainer .lecture-item').length;
        const curriculumText = sections + ' Section' + (sections === 1 ? '' : 's') + ' • ' + lectures + ' Lecture' + (lectures === 1 ? '' : 's');

        // Card update
        if (document.getElementById('previewTitle')) document.getElementById('previewTitle').textContent = title;
        if (document.getElementById('previewDesc')) document.getElementById('previewDesc').textContent = desc;
        if (document.getElementById('previewModePill')) document.getElementById('previewModePill').textContent = isFree ? modeLabel + ' • FREE' : modeLabel;
        if (document.getElementById('previewCategoryBadge')) document.getElementById('previewCategoryBadge').textContent = cat;
        if (document.getElementById('previewLevelBadge')) document.getElementById('previewLevelBadge').textContent = level;
        if (document.getElementById('previewLanguageBadge')) document.getElementById('previewLanguageBadge').textContent = lang;
        if (document.getElementById('previewCurriculumCount')) document.getElementById('previewCurriculumCount').textContent = curriculumText;
        if (thumbUrl && document.getElementById('previewImg') && !document.getElementById('inputThumbnailFile')?.files?.length) {
            document.getElementById('previewImg').src = thumbUrl;
        }

        const priceEl = document.getElementById('previewPrice');
        const origPriceEl = document.getElementById('previewOrigPrice');
        const offBadge = document.getElementById('previewOffBadge');

        let displayFinalPrice = '₹' + price.toLocaleString('en-IN');
        if (isFree) {
            priceEl.textContent = 'FREE';
            origPriceEl.style.display = 'none';
            offBadge.style.display = 'none';
            displayFinalPrice = 'FREE';
        } else {
            origPriceEl.style.display = 'inline';
            if (discountPrice > 0 && discountPrice < price) {
                displayFinalPrice = '₹' + discountPrice.toLocaleString('en-IN');
                priceEl.textContent = displayFinalPrice;
                origPriceEl.textContent = '₹' + price.toLocaleString('en-IN');
                const offPercent = Math.round(((price - discountPrice) / price) * 100);
                offBadge.textContent = offPercent + '% OFF';
                offBadge.style.display = 'inline';
            } else {
                priceEl.textContent = displayFinalPrice;
                origPriceEl.style.display = 'none';
                offBadge.style.display = 'none';
            }
        }

        // Summary Checklist update
        if (document.getElementById('summaryCategory')) document.getElementById('summaryCategory').textContent = cat;
        if (document.getElementById('summaryLanguage')) document.getElementById('summaryLanguage').textContent = lang;
        if (document.getElementById('summaryLevel')) document.getElementById('summaryLevel').textContent = level;
        if (document.getElementById('summaryAccess')) document.getElementById('summaryAccess').textContent = access;
        if (document.getElementById('summaryCurriculum')) document.getElementById('summaryCurriculum').textContent = sections + ' Sections, ' + lectures + ' Lectures';
        if (document.getElementById('summaryCert')) document.getElementById('summaryCert').textContent = cert ? 'Included' : 'None';
        if (document.getElementById('summaryQa')) document.getElementById('summaryQa').textContent = qa ? 'Enabled' : 'Disabled';

        // Step 4 confirmation mirrors
        if (document.getElementById('confirmTitle')) document.getElementById('confirmTitle').textContent = title;
        if (document.getElementById('confirmMode')) document.getElementById('confirmMode').textContent = modeLabel;
        if (document.getElementById('confirmCurriculum')) document.getElementById('confirmCurriculum').textContent = curriculumText;
        if (document.getElementById('confirmPrice')) document.getElementById('confirmPrice').textContent = displayFinalPrice;
    }

    let sectionCount = 3;
    function addNewSection() {
        sectionCount++;
        const container = document.getElementById('sectionsContainer');
        const sectionId = 'section-' + sectionCount;
        const lecturesId = 'lectures-section-' + sectionCount;

        const html = `
            <div class="section-block" id="${sectionId}">
                <div class="section-header">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-folder text-primary"></i>
                        <span class="section-title-text" contenteditable="true">${sectionCount}. New Section</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeSection('${sectionId}')" title="Delete section">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
                <div class="lectures-list" id="${lecturesId}">
                    <div class="lecture-item">
                        <div class="lecture-left">
                            <i class="fa-regular fa-circle-play text-primary"></i>
                            <span contenteditable="true">Lesson 1: Introduction</span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="lecture-duration" contenteditable="true">10:00</span>
                            <button type="button" class="btn btn-link text-muted p-0" onclick="this.closest('.lecture-item').remove(); updateLivePreview();">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="p-2 bg-light bg-opacity-50 border-top">
                    <button type="button" class="btn btn-sm btn-link text-primary fw-bold text-decoration-none p-0" onclick="addLectureToSection('${lecturesId}')">
                        <i class="fa-solid fa-plus me-1"></i> Add Lecture
                    </button>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
        updateLivePreview();
    }

    function removeSection(sectionId) {
        const el = document.getElementById(sectionId);
        if (el) el.remove();
        updateLivePreview();
    }

    function addLectureToSection(lecturesId) {
        const list = document.getElementById(lecturesId);
        if (!list) return;

        const count = list.children.length + 1;
        const html = `
            <div class="lecture-item">
                <div class="lecture-left">
                    <i class="fa-regular fa-circle-play text-primary"></i>
                    <span contenteditable="true">Lesson ${count}: New Lecture Title</span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="lecture-duration" contenteditable="true">10:00</span>
                    <button type="button" class="btn btn-link text-muted p-0" onclick="this.closest('.lecture-item').remove(); updateLivePreview();">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>
        `;
        list.insertAdjacentHTML('beforeend', html);
        updateLivePreview();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('courseAddForm');
        if (form) {
            form.addEventListener('input', updateLivePreview);
            form.addEventListener('change', updateLivePreview);
        }
        updateLivePreview();
    });
</script>
@endsection
