@extends('customer.layouts.customer')

@section('title', 'My Learning Portal & Courses - Digital Class World')

@section('styles')
<style>
    .learning-hero {
        background: linear-gradient(135deg, #091e3a 0%, #173878 50%, #0066ff 100%);
        color: #ffffff;
        padding: 2.75rem 0 2.25rem;
        position: relative;
        overflow: hidden;
    }
    .learning-hero::before {
        content: '';
        position: absolute;
        top: -100px;
        right: -80px;
        width: 380px;
        height: 380px;
        background: radial-gradient(circle, rgba(0, 210, 255, 0.15) 0%, transparent 70%);
        border-radius: 50%;
    }
    .stat-metric-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.15rem 1.25rem;
        transition: all 0.2s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        cursor: pointer;
    }
    .stat-metric-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px rgba(0, 102, 255, 0.12);
        border-color: #0066ff;
    }
    .stat-metric-card:focus-visible {
        outline: 2px solid #0066ff;
        outline-offset: 2px;
    }
    .stat-popup-hint {
        font-size: 0.72rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        opacity: 0.85;
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .stat-metric-card:hover .stat-popup-hint {
        opacity: 1;
        transform: translateX(2px);
    }
    .learning-modal-header-blue   { background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); }
    .learning-modal-header-green  { background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); }
    .learning-modal-header-cyan   { background: linear-gradient(135deg, #ecfeff 0%, #cffafe 100%); }
    .learning-modal-header-amber  { background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); }
    .certificate-credential-card {
        border: 1.5px solid #fde68a;
        background: linear-gradient(180deg, #fffdf5 0%, #ffffff 100%);
        border-radius: 18px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .certificate-credential-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(245, 158, 11, 0.16);
    }
    .hero-resume-card {
        background: #ffffff;
        border: 1.5px solid #dbeafe;
        border-radius: 20px;
        box-shadow: 0 10px 30px -5px rgba(0, 102, 255, 0.12);
        overflow: hidden;
        transition: all 0.25s ease;
        cursor: pointer;
    }
    .hero-resume-card:hover {
        border-color: #0066ff;
        box-shadow: 0 16px 36px -6px rgba(0, 102, 255, 0.18);
    }
    .course-card-learning {
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        background: #ffffff;
        overflow: hidden;
        cursor: pointer;
    }
    .course-card-learning:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px -6px rgba(0, 102, 255, 0.14) !important;
        border-color: #0066ff;
    }
    .progress-bar-learning {
        background: linear-gradient(90deg, #0066ff 0%, #00d2ff 100%);
    }
    .nav-pills-learning .nav-link {
        color: #64748b;
        font-weight: 600;
        border-radius: 999px;
        padding: 0.5rem 1.25rem;
        font-size: 0.88rem;
        transition: all 0.2s ease;
        border: 1px solid transparent;
    }
    .nav-pills-learning .nav-link:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }
    .nav-pills-learning .nav-link.active {
        background-color: #0066ff;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(0, 102, 255, 0.25);
    }
    .search-input-learning {
        border: 1.5px solid #e2e8f0;
        border-radius: 999px;
        padding: 0.55rem 1.25rem 0.55rem 2.65rem;
        font-size: 0.88rem;
        transition: all 0.2s ease;
        background: #ffffff;
    }
    .search-input-learning:focus {
        border-color: #0066ff;
        box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.12);
        outline: none;
    }
    .next-lecture-pill {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.5rem 0.75rem;
        font-size: 0.8rem;
        color: #334155;
    }
</style>
@endsection

@section('content')
<!-- Hero Header Section -->
<div class="learning-hero">
    <div class="container position-relative" style="z-index: 2;">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <span class="badge bg-white px-3 py-1.5 rounded-pill small mb-2 fw-bold d-inline-flex align-items-center gap-1.5 shadow-sm" style="color: #000000 !important; background-color: #ffffff !important; border: 1.5px solid #ffffff;">
                    <i class="fa-solid fa-graduation-cap" style="color: #000000 !important;"></i> Student Learning Portal
                </span>
                <h1 class="h2 fw-bold mb-1 text-white">Welcome back, {{ $user->name }}!</h1>
                <p class="text-white text-opacity-75 small mb-0">Track your video progress, study with personal notes, and earn recognized course completion certificates.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('customer.orders') }}" class="btn btn-outline-light btn-sm rounded-pill px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-receipt me-1.5"></i> Order History
                </a>
                <a href="{{ route('courses') }}" class="btn btn-light text-primary btn-sm rounded-pill px-3.5 py-2 fw-bold shadow-sm">
                    <i class="fa-solid fa-compass me-1.5"></i> Browse More Courses
                </a>
            </div>
        </div>
    </div>
</div>

<div class="py-4 bg-light" style="min-height: 70vh;">
    <div class="container">

        <!-- Flash alerts -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(isset($wishlistItems) && $wishlistItems->isNotEmpty())
            <div class="card border-0 shadow-sm rounded-4 mb-4 bg-white overflow-hidden"
                 style="border-left: 4px solid #ef4444 !important; cursor: pointer;"
                 role="link"
                 tabindex="0"
                 data-card-href="{{ route('customer.wishlist') }}">
                <div class="card-body p-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background: #fef2f2; color: #ef4444;">
                            <i class="fa-solid fa-heart fs-5"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 0.95rem;">
                                Already Added to Your Wishlist ({{ $wishlistItems->count() }} {{ $wishlistItems->count() === 1 ? 'Course' : 'Courses' }})
                            </div>
                            <div class="text-muted small">
                                Saved: {{ $wishlistItems->pluck('title')->take(2)->implode(', ') }}@if($wishlistItems->count() > 2) and {{ $wishlistItems->count() - 2 }} more @endif
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('customer.wishlist') }}" class="btn btn-outline-danger btn-sm rounded-pill px-3.5 py-1.5 fw-bold text-nowrap">
                        <i class="fa-regular fa-heart me-1"></i> View Wishlist &rarr;
                    </a>
                </div>
            </div>
        @endif

        <!-- Student Key Metrics Strip (All 4 cards open structured detail popups) -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="stat-metric-card h-100 d-flex flex-column justify-content-between"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#inProgressCoursesModal"
                     aria-label="Open In Progress courses popup">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">In Progress</span>
                            <h3 class="fw-bold text-dark mt-0.5 mb-0 fs-4">{{ $stats['in_progress'] ?? 0 }}</h3>
                            <span class="text-primary small fw-medium" style="font-size: 0.75rem;">Active Courses</span>
                        </div>
                        <div class="rounded-circle p-2.5 bg-primary bg-opacity-10 text-primary">
                            <i class="fa-solid fa-spinner fs-5"></i>
                        </div>
                    </div>
                    <div class="pt-2 mt-2 border-top border-light d-flex justify-content-between align-items-center">
                        <span class="text-muted" style="font-size: 0.72rem;">View syllabus &amp; resume</span>
                        <span class="stat-popup-hint text-primary">Open <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.65rem;"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-metric-card h-100 d-flex flex-column justify-content-between"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#completedCoursesModal"
                     aria-label="Open Completed courses popup">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Completed</span>
                            <h3 class="fw-bold text-success mt-0.5 mb-0 fs-4">{{ $stats['completed'] ?? 0 }}</h3>
                            <span class="text-success small fw-medium" style="font-size: 0.75rem;">100% Finished</span>
                        </div>
                        <div class="rounded-circle p-2.5 bg-success bg-opacity-10 text-success">
                            <i class="fa-solid fa-circle-check fs-5"></i>
                        </div>
                    </div>
                    <div class="pt-2 mt-2 border-top border-light d-flex justify-content-between align-items-center">
                        <span class="text-muted" style="font-size: 0.72rem;">Review &amp; rewatch</span>
                        <span class="stat-popup-hint text-success">Open <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.65rem;"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-metric-card h-100 d-flex flex-column justify-content-between"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#lecturesWatchedModal"
                     aria-label="Open Lectures Watched progress popup">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Lectures Watched</span>
                            <h3 class="fw-bold text-dark mt-0.5 mb-0 fs-4">{{ $stats['total_lectures_finished'] ?? 0 }}</h3>
                            <span class="text-muted small fw-medium" style="font-size: 0.75rem;">of {{ $stats['total_lectures_count'] ?? 0 }} total lectures</span>
                        </div>
                        <div class="rounded-circle p-2.5 bg-info bg-opacity-10 text-info">
                            <i class="fa-solid fa-play fs-5"></i>
                        </div>
                    </div>
                    <div class="pt-2 mt-2 border-top border-light d-flex justify-content-between align-items-center">
                        <span class="text-muted" style="font-size: 0.72rem;">Lecture checklist</span>
                        <span class="stat-popup-hint text-info">Open <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.65rem;"></i></span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-metric-card h-100 d-flex flex-column justify-content-between"
                     role="button"
                     tabindex="0"
                     data-bs-toggle="modal"
                     data-bs-target="#certificatesModal"
                     aria-label="Open Certificates popup">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">Certificates</span>
                            <h3 class="fw-bold text-warning mt-0.5 mb-0 fs-4">{{ $stats['certificates_count'] ?? 0 }}</h3>
                            <span class="text-warning small fw-medium" style="font-size: 0.75rem;">Available to Download</span>
                        </div>
                        <div class="rounded-circle p-2.5 bg-warning bg-opacity-10 text-warning">
                            <i class="fa-solid fa-award fs-5"></i>
                        </div>
                    </div>
                    <div class="pt-2 mt-2 border-top border-light d-flex justify-content-between align-items-center">
                        <span class="text-muted" style="font-size: 0.72rem;">Verified credentials</span>
                        <span class="stat-popup-hint text-warning-emphasis">Open <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.65rem;"></i></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Jump Back In: Hero Quick Resume Card (if user has active course) -->
        @if(isset($heroCourse) && $heroCourse)
            <div class="hero-resume-card p-4 mb-4 bg-white"
                 role="link"
                 tabindex="0"
                 data-card-href="{{ route('customer.course.learn', ['courseId' => $heroCourse->course_id, 'lessonId' => $heroCourse->last_watched_lesson_id]) }}">
                <div class="row align-items-center g-4">
                    <div class="col-12 col-md-4 col-lg-3">
                        <div class="position-relative rounded-4 overflow-hidden shadow-sm" style="height: 160px; background-color: #0b192c;">
                            <img src="{{ $heroCourse->thumbnail }}" alt="{{ $heroCourse->title }}" class="w-100 h-100" style="object-fit: cover;">
                            <a href="{{ route('customer.course.learn', ['courseId' => $heroCourse->course_id, 'lessonId' => $heroCourse->last_watched_lesson_id]) }}" class="position-absolute top-50 start-50 translate-middle rounded-circle bg-primary text-white d-flex align-items-center justify-content-center shadow" style="width: 48px; height: 48px; text-decoration: none;">
                                <i class="fa-solid fa-play fs-5 ms-1"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-12 col-md-8 col-lg-9">
                        <div class="d-flex align-items-center gap-2 mb-1.5">
                            <span class="badge bg-primary bg-opacity-10 text-primary px-2.5 py-1 rounded-pill small fw-semibold">
                                <i class="fa-solid fa-bolt me-1"></i> Jump Back In
                            </span>
                            <span class="badge bg-light text-muted border small">{{ $heroCourse->category }}</span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">
                            <a href="{{ route('customer.course.learn', ['courseId' => $heroCourse->course_id, 'lessonId' => $heroCourse->last_watched_lesson_id]) }}" class="text-dark text-decoration-none">
                                {{ $heroCourse->title }}
                            </a>
                        </h4>
                        <div class="text-muted small mb-3">
                            Instructor: <strong>{{ $heroCourse->instructor }}</strong>
                        </div>

                        <!-- Up Next Lecture -->
                        @if($heroCourse->next_up_lesson)
                            <div class="next-lecture-pill mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-circle-play text-primary fs-5"></i>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 0.85rem;">
                                            Up Next: Lecture {{ $heroCourse->next_up_lesson->lesson_no ?? 1 }} - {{ $heroCourse->next_up_lesson->lesson_name ?? 'Video Lecture' }}
                                        </div>
                                        <span class="text-muted" style="font-size: 0.75rem;">
                                            {{ $heroCourse->next_up_lesson->chapter_name ?? 'Current Module' }} • Duration: {{ $heroCourse->next_up_lesson->duration ?? '15:00' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Progress Bar & CTA -->
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="flex-grow-1" style="max-width: 380px;">
                                <div class="d-flex justify-content-between small fw-semibold text-muted mb-1">
                                    <span>Course Progress</span>
                                    <span class="text-primary">{{ $heroCourse->progress_percent }}% @if($heroCourse->total_lessons > 0)({{ $heroCourse->completed_lessons }}/{{ $heroCourse->total_lessons }} Lectures)@elseif($heroCourse->completed_lessons > 0)({{ $heroCourse->completed_lessons }} Lectures)@endif</span>
                                </div>
                                <div class="progress" style="height: 7px; border-radius: 999px; background-color: #e2e8f0;">
                                    <div class="progress-bar progress-bar-learning" role="progressbar" style="width: {{ $heroCourse->progress_percent }}%;"></div>
                                </div>
                            </div>

                            <div class="d-flex gap-2 flex-wrap">
                                <a href="{{ route('customer.course.learn', ['courseId' => $heroCourse->course_id, 'lessonId' => $heroCourse->last_watched_lesson_id]) }}" class="btn btn-primary rounded-pill px-4 py-2 fw-bold d-flex align-items-center gap-2 shadow-sm">
                                    <i class="fa-solid fa-play"></i>
                                    <span>{{ $heroCourse->progress_percent > 0 ? 'Resume Learning' : 'Start Course' }}</span>
                                </a>
                                <a href="{{ route('customer.course.learn', ['courseId' => $heroCourse->course_id, 'lessonId' => $heroCourse->last_watched_lesson_id]) }}#reviews" class="btn btn-outline-warning text-dark rounded-pill px-3 py-2 fw-semibold">
                                    <i class="fa-solid fa-star text-warning me-1"></i> Rate & Review
                                </a>
                                @if($heroCourse->is_completed)
                                    <a href="{{ route('customer.course.certificate', ['courseId' => $heroCourse->course_id]) }}" class="btn btn-outline-success rounded-pill px-3 py-2 fw-semibold">
                                        <i class="fa-solid fa-award me-1"></i> Certificate
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Filter, Search & View Controls -->
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                
                <!-- Pills Navigation -->
                <ul class="nav nav-pills nav-pills-learning gap-2">
                    <li class="nav-item">
                        <a href="{{ route('customer.my-courses', ['tab' => 'all']) }}" class="nav-link {{ $currentTab === 'all' ? 'active' : '' }}">
                            All Enrolled ({{ $allCount }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('customer.my-courses', ['tab' => 'in_progress']) }}" class="nav-link {{ $currentTab === 'in_progress' ? 'active' : '' }}">
                            In Progress ({{ $inProgressCount }})
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('customer.my-courses', ['tab' => 'completed']) }}" class="nav-link {{ $currentTab === 'completed' ? 'active' : '' }}">
                            Completed ({{ $completedCount }})
                        </a>
                    </li>
                </ul>

                <!-- Live Search Box & Sort -->
                <div class="d-flex align-items-center gap-2 flex-grow-1 justify-content-sm-end" style="max-width: 480px;">
                    <div class="position-relative flex-grow-1">
                        <i class="fa-solid fa-magnifying-glass position-absolute text-muted" style="top: 13px; left: 14px;"></i>
                        <input type="text" id="courseSearchInput" class="form-control search-input-learning w-100" placeholder="Search course by title or tutor..." value="{{ $search }}" oninput="filterCoursesClientSide()">
                    </div>

                    <select id="courseSortSelect" class="form-select rounded-pill small py-2 px-3 fw-semibold text-secondary" style="width: auto; font-size: 0.82rem;" onchange="sortCoursesClientSide()">
                        <option value="recent">Recently Studied</option>
                        <option value="progress_high">Highest Progress</option>
                        <option value="progress_low">Lowest Progress</option>
                        <option value="title">Course Title (A-Z)</option>
                    </select>
                </div>

            </div>
        </div>

        <!-- Enrolled Courses Grid -->
        @if($enrolledItems->isNotEmpty())
            <div class="row g-4 mb-5" id="enrolledCoursesGrid">
                @foreach($enrolledItems as $item)
                    <div class="col-12 col-md-6 col-lg-4 course-card-wrapper" 
                         data-title="{{ strtolower($item->title) }}" 
                         data-instructor="{{ strtolower($item->instructor) }}" 
                         data-progress="{{ $item->progress_percent }}">
                        <div class="card h-100 course-card-learning"
                             role="link"
                             tabindex="0"
                             data-card-href="{{ route('customer.course.learn', ['courseId' => $item->course_id, 'lessonId' => $item->last_watched_lesson_id]) }}">
                            
                            <!-- Thumbnail with Play Overlay -->
                            <div class="position-relative overflow-hidden" style="height: 180px; background-color: #0b192c;">
                                <img src="{{ $item->thumbnail }}" alt="{{ $item->title }}" class="w-100 h-100" style="object-fit: cover;">
                                
                                <div class="position-absolute top-0 start-0 m-3">
                                    <span class="badge bg-dark bg-opacity-75 text-white px-2.5 py-1 rounded-pill small fw-semibold">
                                        {{ $item->category }}
                                    </span>
                                </div>

                                <div class="position-absolute top-0 end-0 m-3">
                                    @if($item->is_completed)
                                        <span class="badge bg-success text-white px-2.5 py-1 rounded-pill small fw-bold shadow-sm">
                                            <i class="fa-solid fa-award me-1"></i> Completed
                                        </span>
                                    @elseif($item->progress_percent > 0)
                                        <span class="badge bg-primary text-white px-2.5 py-1 rounded-pill small fw-bold shadow-sm">
                                            {{ $item->progress_percent }}%
                                        </span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-75 text-white px-2.5 py-1 rounded-pill small fw-semibold">
                                            Not Started
                                        </span>
                                    @endif
                                </div>

                                <a href="{{ route('customer.course.learn', ['courseId' => $item->course_id, 'lessonId' => $item->last_watched_lesson_id]) }}" class="position-absolute top-50 start-50 translate-middle rounded-circle bg-primary bg-opacity-90 text-white d-flex align-items-center justify-content-center shadow" style="width: 50px; height: 50px; text-decoration: none;">
                                    <i class="fa-solid fa-play fs-5 ms-1"></i>
                                </a>
                            </div>

                            <!-- Course Body -->
                            <div class="card-body p-4 d-flex flex-column justify-content-between">
                                <div>
                                    <h5 class="fw-bold text-dark mb-1 lh-sm" style="font-size: 1.05rem; min-height: 48px;">
                                        <a href="{{ route('customer.course.learn', ['courseId' => $item->course_id, 'lessonId' => $item->last_watched_lesson_id]) }}" class="text-dark text-decoration-none">
                                            {{ $item->title }}
                                        </a>
                                    </h5>
                                    
                                    <div class="text-muted small mb-3 d-flex align-items-center gap-1.5">
                                        <i class="fa-solid fa-chalkboard-user text-primary"></i>
                                        <span>{{ $item->instructor }}</span>
                                    </div>

                                    <!-- Next up lecture preview -->
                                    @if($item->next_up_lesson)
                                        <div class="next-lecture-pill mb-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="fa-solid fa-play text-primary" style="font-size: 0.75rem;"></i>
                                                <span class="text-truncate" style="font-size: 0.78rem;">
                                                    Next: {{ $item->next_up_lesson->lesson_name ?? 'Next Video Lecture' }}
                                                </span>
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Progress Bar -->
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-center small mb-1">
                                            <span class="text-muted fw-semibold" style="font-size: 0.78rem;">
                                                {{ $item->completed_lessons }} of {{ $item->total_lessons }} lectures completed
                                            </span>
                                            <span class="fw-bold text-primary" style="font-size: 0.8rem;">
                                                {{ $item->progress_percent }}%
                                            </span>
                                        </div>
                                        <div class="progress" style="height: 6px; border-radius: 999px; background-color: #f1f5f9;">
                                            <div class="progress-bar progress-bar-learning" role="progressbar" style="width: {{ $item->progress_percent }}%;" aria-valuenow="{{ $item->progress_percent }}" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="pt-2 border-top d-flex gap-2">
                                    <a href="{{ route('customer.course.learn', ['courseId' => $item->course_id, 'lessonId' => $item->last_watched_lesson_id]) }}" class="btn btn-primary flex-fill rounded-pill py-2 fw-bold btn-sm d-flex align-items-center justify-content-center gap-2 shadow-sm">
                                        <i class="fa-solid {{ $item->progress_percent > 0 ? 'fa-circle-play' : 'fa-play' }}"></i>
                                        <span>{{ $item->progress_percent > 0 ? ($item->is_completed ? 'Rewatch Course' : 'Resume Learning') : 'Start Course' }}</span>
                                    </a>

                                    <a href="{{ route('customer.course.learn', ['courseId' => $item->course_id, 'lessonId' => $item->last_watched_lesson_id]) }}#reviews" class="btn btn-outline-warning text-dark rounded-pill px-3 py-2 fw-semibold btn-sm" title="Rate & Write Review">
                                        <i class="fa-solid fa-star text-warning"></i>
                                    </a>
                                    
                                    @if($item->is_completed)
                                        <a href="{{ route('customer.course.certificate', ['courseId' => $item->course_id]) }}" class="btn btn-outline-success rounded-pill px-3 py-2 fw-semibold btn-sm" title="Download Completion Certificate">
                                            <i class="fa-solid fa-award"></i>
                                        </a>
                                    @endif
                                </div>

                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- No search results placeholder -->
            <div id="noSearchCoursesFound" class="card border-0 shadow-sm rounded-4 text-center py-5 px-4 mb-5 bg-white d-none">
                <i class="fa-solid fa-magnifying-glass text-muted fs-1 mb-2"></i>
                <h5 class="fw-bold text-dark mb-1">No Courses Found</h5>
                <p class="text-muted small mb-0">No enrolled courses matched your search query. Try clearing the search filter.</p>
            </div>
        @else
            <!-- Empty State -->
            <div class="card border-0 shadow-sm rounded-4 text-center py-5 px-4 mb-5 bg-white">
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 80px; height: 80px;">
                    <i class="fa-solid fa-book-open-reader fs-1"></i>
                </div>
                <h4 class="fw-bold text-dark mb-1">No Courses Enrolled Yet</h4>
                <p class="text-muted small mb-4" style="max-width: 480px; margin-inline: auto;">
                    @if($currentTab === 'completed')
                        You haven't completed any courses yet. Choose one of your enrolled courses and watch all lectures to unlock your verified certificate.
                    @else
                        Explore our extensive catalogue of programming, business, accounts, and creative skills. When you purchase or enroll in any course, it immediately appears right here with full lifetime video access!
                    @endif
                </p>
                <div>
                    <a href="{{ route('courses') }}" class="btn btn-primary rounded-pill px-4 py-2.5 fw-bold shadow-sm">
                        <i class="fa-solid fa-compass me-1.5"></i> Explore All Courses
                    </a>
                </div>
            </div>
        @endif

        <!-- Popular Courses to Explore -->
        @if(isset($recommendedCourses) && $recommendedCourses->isNotEmpty())
            <div class="mt-5 pt-3 border-top">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h4 class="fw-bold text-dark mb-0">Trending Certifications to Explore</h4>
                        <p class="text-muted small mb-0">Expand your career portfolio with these in-demand courses</p>
                    </div>
                    <a href="{{ route('courses') }}" class="text-primary fw-semibold small text-decoration-none">View All &rarr;</a>
                </div>

                <div class="row g-3">
                    @php
                        $wishlistedIds = isset($wishlistItems) ? $wishlistItems->pluck('id')->map(fn($v) => (string)$v)->all() : [];
                        $wishlistedTitles = isset($wishlistItems) ? $wishlistItems->pluck('title')->map(fn($v) => strtolower(trim((string)$v)))->all() : [];
                    @endphp
                    @foreach($recommendedCourses as $rec)
                        @php
                            $isWishlisted = in_array((string)$rec->id, $wishlistedIds, true)
                                || in_array(strtolower(trim((string)$rec->course_name)), $wishlistedTitles, true);
                        @endphp
                        <div class="col-12 col-sm-6 col-lg-3">
                            <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden bg-white course-card-learning"
                                 role="link"
                                 tabindex="0"
                                 data-card-href="{{ route('elearn.course.show', ['id' => $rec->id, 'slug' => $rec->slug]) }}">
                                <div class="position-relative">
                                    <img src="{{ $rec->thumbnail_url }}" alt="{{ $rec->course_name }}" class="w-100" style="height: 140px; object-fit: cover;">
                                    @if($isWishlisted)
                                        <span class="position-absolute top-0 end-0 m-2 badge bg-white text-danger shadow-sm rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.7rem;">
                                            <i class="fa-solid fa-heart me-1"></i> Saved in Wishlist
                                        </span>
                                    @endif
                                </div>
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    <div>
                                        <span class="badge bg-light text-muted small border mb-1.5">{{ $rec->category }}</span>
                                        <h6 class="fw-bold text-dark text-truncate mb-1" title="{{ $rec->course_name }}">{{ $rec->course_name }}</h6>
                                        <span class="text-primary fw-bold">₹{{ number_format($rec->price, 2) }}</span>
                                    </div>
                                    <div class="mt-3 d-flex gap-2 align-items-center">
                                        <a href="{{ route('elearn.course.show', ['id' => $rec->id, 'slug' => $rec->slug]) }}" class="btn btn-outline-primary btn-sm flex-grow-1 rounded-pill fw-semibold">
                                            View Course
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm rounded-circle {{ $isWishlisted ? 'btn-danger text-white' : 'btn-outline-danger' }}"
                                                style="width: 32px; height: 32px; padding: 0; flex-shrink: 0;"
                                                title="{{ $isWishlisted ? 'Already in Wishlist (Click to remove)' : 'Add to Wishlist' }}"
                                                onclick='toggleMyCourseWishlist(this, {!! htmlspecialchars(json_encode([
                                                    "id" => $rec->id,
                                                    "title" => $rec->course_name,
                                                    "type" => "Course",
                                                    "price" => (float)$rec->price,
                                                    "thumbnail" => $rec->thumbnail_url,
                                                    "url" => route("elearn.course.show", ["id" => $rec->id, "slug" => $rec->slug])
                                                ]), ENT_QUOTES, "UTF-8") !!})'>
                                            <i class="{{ $isWishlisted ? 'fa-solid' : 'fa-regular' }} fa-heart" style="font-size: 0.78rem;"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
</div>

@php
    $popupAllCourses = isset($allEnrolledItems) ? $allEnrolledItems : $enrolledItems;
    $popupInProgress = $popupAllCourses->where('progress_percent', '<', 100)->values();
    $popupCompleted = $popupAllCourses->where('progress_percent', '>=', 100)->values();
    $popupAvgInProgress = $popupInProgress->isNotEmpty() ? (int) round($popupInProgress->avg('progress_percent')) : 0;
    $popupRemainingLectures = max(0, (int) ($stats['total_lectures_count'] ?? 0) - (int) ($stats['total_lectures_finished'] ?? 0));
    $popupOverallLecturePct = ($stats['total_lectures_count'] ?? 0) > 0
        ? (int) round((($stats['total_lectures_finished'] ?? 0) / $stats['total_lectures_count']) * 100)
        : 0;
@endphp

{{-- 1. IN PROGRESS COURSES POPUP (XL) --}}
<div class="modal fade" id="inProgressCoursesModal" tabindex="-1" aria-labelledby="inProgressCoursesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 learning-modal-header-blue px-4 py-3.5">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-white text-primary shadow-sm d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fa-solid fa-spinner fs-4"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="inProgressCoursesModalLabel">In Progress Courses</h5>
                            <span class="badge bg-primary rounded-pill px-3 py-1">{{ $popupInProgress->count() }} Active</span>
                        </div>
                        <p class="text-muted small mb-0">Pick up right where you left off across your active courses.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-primary mb-0">{{ $popupInProgress->count() }}</div>
                            <div class="small text-muted fw-semibold">Active Courses</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-dark mb-0">{{ $popupAvgInProgress }}%</div>
                            <div class="small text-muted fw-semibold">Average Progress</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-info mb-0">{{ $popupInProgress->sum(fn($c) => max(0, $c->total_lessons - $c->completed_lessons)) }}</div>
                            <div class="small text-muted fw-semibold">Lectures Remaining</div>
                        </div>
                    </div>
                </div>

                @if($popupInProgress->isNotEmpty())
                    <div class="row g-3">
                        @foreach($popupInProgress as $item)
                            <div class="col-12 col-lg-6">
                                <div class="card border shadow-sm rounded-4 h-100 overflow-hidden bg-white">
                                    <div class="row g-0 h-100">
                                        <div class="col-sm-4 position-relative" style="min-height: 150px; background: #0f172a;">
                                            <img src="{{ $item->thumbnail }}" alt="{{ $item->title }}" class="w-100 h-100" style="object-fit: cover;">
                                            <span class="badge bg-dark bg-opacity-75 text-white position-absolute top-0 start-0 m-2 rounded-pill" style="font-size: 0.68rem;">
                                                {{ $item->category }}
                                            </span>
                                        </div>
                                        <div class="col-sm-8">
                                            <div class="card-body p-3.5 d-flex flex-column justify-content-between h-100">
                                                <div>
                                                    <h6 class="fw-bold text-dark mb-1">{{ $item->title }}</h6>
                                                    <div class="text-muted small mb-2">
                                                        <i class="fa-solid fa-chalkboard-user text-primary me-1"></i> {{ $item->instructor }}
                                                    </div>
                                                    @if($item->next_up_lesson)
                                                        <div class="next-lecture-pill mb-2.5 text-truncate">
                                                            <i class="fa-solid fa-play text-primary me-1" style="font-size: 0.7rem;"></i>
                                                            Next: {{ $item->next_up_lesson->lesson_name ?? $item->next_up_lesson->title ?? 'Next Lecture' }}
                                                        </div>
                                                    @endif
                                                    <div class="mb-2.5">
                                                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                                                            <span class="text-muted">{{ $item->completed_lessons }} of {{ $item->total_lessons }} lectures</span>
                                                            <span class="text-primary">{{ $item->progress_percent }}%</span>
                                                        </div>
                                                        <div class="progress rounded-pill" style="height: 8px; background: #e2e8f0;">
                                                            <div class="progress-bar progress-bar-learning rounded-pill" style="width: {{ $item->progress_percent }}%;"></div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <a href="{{ route('customer.course.learn', ['courseId' => $item->course_id, 'lessonId' => $item->last_watched_lesson_id]) }}"
                                                   class="btn btn-primary btn-sm rounded-pill fw-bold w-100">
                                                    <i class="fa-solid fa-circle-play me-1"></i> Resume Course
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-5 bg-white rounded-4 border">
                        <i class="fa-solid fa-circle-check text-success fs-1 mb-2"></i>
                        <h6 class="fw-bold text-dark mb-1">All Enrolled Courses Completed!</h6>
                        <p class="text-muted small mb-3">You don't have any unfinished courses right now. Explore more courses to keep learning.</p>
                        <a href="{{ route('courses') }}" class="btn btn-primary btn-sm rounded-pill px-4">Browse More Courses</a>
                    </div>
                @endif
            </div>
            <div class="modal-footer border-top bg-white px-4 py-3 d-flex justify-content-between">
                <a href="{{ route('customer.my-courses', ['tab' => 'in_progress']) }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                    Filter Main Grid by In Progress
                </a>
                <button type="button" class="btn btn-light border btn-sm rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- 2. COMPLETED COURSES POPUP (XL) --}}
<div class="modal fade" id="completedCoursesModal" tabindex="-1" aria-labelledby="completedCoursesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 learning-modal-header-green px-4 py-3.5">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-white text-success shadow-sm d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fa-solid fa-circle-check fs-4"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="completedCoursesModalLabel">Completed Courses</h5>
                            <span class="badge bg-success rounded-pill px-3 py-1">{{ $popupCompleted->count() }} 100% Finished</span>
                        </div>
                        <p class="text-muted small mb-0">Review completed courses, rewatch lessons anytime, and download certificates.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-success mb-0">{{ $popupCompleted->count() }}</div>
                            <div class="small text-muted fw-semibold">Courses 100% Finished</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-dark mb-0">{{ $popupCompleted->sum('total_lessons') }}</div>
                            <div class="small text-muted fw-semibold">Lectures Mastered</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-warning-emphasis mb-0">{{ $popupCompleted->count() }}</div>
                            <div class="small text-muted fw-semibold">Certificates Unlocked</div>
                        </div>
                    </div>
                </div>

                @if($popupCompleted->isNotEmpty())
                    <div class="row g-3">
                        @foreach($popupCompleted as $item)
                            <div class="col-12 col-lg-6">
                                <div class="card border shadow-sm rounded-4 h-100 overflow-hidden bg-white">
                                    <div class="row g-0 h-100">
                                        <div class="col-sm-4 position-relative" style="min-height: 150px; background: #0f172a;">
                                            <img src="{{ $item->thumbnail }}" alt="{{ $item->title }}" class="w-100 h-100" style="object-fit: cover;">
                                            <span class="badge bg-success text-white position-absolute top-0 start-0 m-2 rounded-pill" style="font-size: 0.68rem;">
                                                <i class="fa-solid fa-check me-1"></i> 100%
                                            </span>
                                        </div>
                                        <div class="col-sm-8">
                                            <div class="card-body p-3.5 d-flex flex-column justify-content-between h-100">
                                                <div>
                                                    <span class="badge bg-light text-secondary border mb-1" style="font-size: 0.68rem;">{{ $item->category }}</span>
                                                    <h6 class="fw-bold text-dark mb-1">{{ $item->title }}</h6>
                                                    <div class="text-muted small mb-2">
                                                        <i class="fa-solid fa-chalkboard-user text-success me-1"></i> {{ $item->instructor }}
                                                    </div>
                                                    <div class="small text-success fw-semibold mb-3">
                                                        <i class="fa-solid fa-circle-check me-1"></i> {{ $item->completed_lessons }} of {{ $item->total_lessons }} lectures completed
                                                    </div>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <a href="{{ route('customer.course.learn', ['courseId' => $item->course_id, 'lessonId' => $item->last_watched_lesson_id]) }}"
                                                       class="btn btn-outline-primary btn-sm rounded-pill fw-semibold flex-fill">
                                                        <i class="fa-solid fa-rotate-left me-1"></i> Rewatch
                                                    </a>
                                                    <a href="{{ route('customer.course.certificate', ['courseId' => $item->course_id]) }}"
                                                       class="btn btn-success btn-sm rounded-pill fw-bold flex-fill">
                                                        <i class="fa-solid fa-award me-1"></i> Certificate
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-5 bg-white rounded-4 border">
                        <i class="fa-regular fa-hourglass-half text-muted fs-1 mb-2"></i>
                        <h6 class="fw-bold text-dark mb-1">No Completed Courses Yet</h6>
                        <p class="text-muted small mb-0">Complete all lectures in an enrolled course to move it here and unlock its certificate.</p>
                    </div>
                @endif
            </div>
            <div class="modal-footer border-top bg-white px-4 py-3 d-flex justify-content-between">
                <a href="{{ route('customer.my-courses', ['tab' => 'completed']) }}" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold">
                    Filter Main Grid by Completed
                </a>
                <button type="button" class="btn btn-light border btn-sm rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- 3. LECTURES WATCHED POPUP (XL) --}}
<div class="modal fade" id="lecturesWatchedModal" tabindex="-1" aria-labelledby="lecturesWatchedModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 learning-modal-header-cyan px-4 py-3.5">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-white text-info shadow-sm d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fa-solid fa-play fs-4"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="lecturesWatchedModalLabel">Lectures Watched &amp; Curriculum Checklist</h5>
                            <span class="badge bg-info text-dark rounded-pill px-3 py-1 fw-bold">{{ $stats['total_lectures_finished'] ?? 0 }} / {{ $stats['total_lectures_count'] ?? 0 }} Watched</span>
                        </div>
                        <p class="text-muted small mb-0">Detailed lecture-by-lecture progress across all your enrolled courses.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-info mb-0">{{ $stats['total_lectures_finished'] ?? 0 }}</div>
                            <div class="small text-muted fw-semibold">Lectures Completed</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-dark mb-0">{{ $popupRemainingLectures }}</div>
                            <div class="small text-muted fw-semibold">Lectures Remaining</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-primary mb-0">{{ $popupOverallLecturePct }}%</div>
                            <div class="small text-muted fw-semibold">Overall Lecture Progress</div>
                        </div>
                    </div>
                </div>

                <div class="card border rounded-4 p-3.5 mb-4 bg-white shadow-sm">
                    <div class="d-flex justify-content-between align-items-center small fw-bold mb-1.5">
                        <span class="text-dark">Cumulative Curriculum Completion</span>
                        <span class="text-primary">{{ $stats['total_lectures_finished'] ?? 0 }} of {{ $stats['total_lectures_count'] ?? 0 }} total lectures ({{ $popupOverallLecturePct }}%)</span>
                    </div>
                    <div class="progress rounded-pill" style="height: 10px; background: #e2e8f0;">
                        <div class="progress-bar progress-bar-learning rounded-pill" style="width: {{ $popupOverallLecturePct }}%;"></div>
                    </div>
                </div>

                @if($popupAllCourses->isNotEmpty())
                    <div class="d-flex flex-column gap-3">
                        @foreach($popupAllCourses as $courseItem)
                            <div class="card border rounded-4 shadow-sm overflow-hidden bg-white">
                                <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ $courseItem->thumbnail }}" alt="{{ $courseItem->title }}" class="rounded-3 border" style="width: 56px; height: 40px; object-fit: cover;">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0">{{ $courseItem->title }}</h6>
                                            <span class="text-muted small">{{ $courseItem->completed_lessons }} of {{ $courseItem->total_lessons }} lectures watched</span>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge {{ $courseItem->is_completed ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }} rounded-pill px-3 py-1 fw-bold">
                                            {{ $courseItem->progress_percent }}%
                                        </span>
                                        <a href="{{ route('customer.course.learn', ['courseId' => $courseItem->course_id, 'lessonId' => $courseItem->last_watched_lesson_id]) }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                                            Open Player
                                        </a>
                                    </div>
                                </div>
                                <div class="list-group list-group-flush">
                                    @forelse($courseItem->all_lessons as $lIdx => $lesson)
                                        @php
                                            $isDone = in_array($lesson->id, $courseItem->completed_lesson_ids ?? [], false);
                                            $lessonTitle = $lesson->lesson_name ?? $lesson->title ?? ('Lecture ' . ($lIdx + 1));
                                        @endphp
                                        <a href="{{ route('customer.course.learn', ['courseId' => $courseItem->course_id, 'lessonId' => $lesson->id]) }}"
                                           class="list-group-item list-group-item-action d-flex align-items-center justify-content-between px-4 py-2.5 text-decoration-none">
                                            <div class="d-flex align-items-center gap-3 min-width-0">
                                                @if($isDone)
                                                    <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;">
                                                        <i class="fa-solid fa-check" style="font-size: 0.75rem;"></i>
                                                    </span>
                                                @else
                                                    <span class="rounded-circle bg-light text-primary border d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;">
                                                        <i class="fa-solid fa-play" style="font-size: 0.65rem;"></i>
                                                    </span>
                                                @endif
                                                <span class="text-dark fw-medium small text-truncate">{{ $lIdx + 1 }}. {{ $lessonTitle }}</span>
                                            </div>
                                            <span class="badge {{ $isDone ? 'bg-success-subtle text-success' : 'bg-light text-muted border' }} rounded-pill flex-shrink-0">
                                                {{ $isDone ? 'Watched' : 'Watch Now' }}
                                            </span>
                                        </a>
                                    @empty
                                        <div class="list-group-item text-muted small px-4 py-3">No lectures available yet in this course.</div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-5 bg-white rounded-4 border text-muted small">Enroll in a course to track lecture progress here.</div>
                @endif
            </div>
            <div class="modal-footer border-top bg-white px-4 py-3 d-flex justify-content-end">
                <button type="button" class="btn btn-light border btn-sm rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- 4. CERTIFICATES POPUP (XL) --}}
<div class="modal fade" id="certificatesModal" tabindex="-1" aria-labelledby="certificatesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-0 learning-modal-header-amber px-4 py-3.5">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 bg-white text-warning shadow-sm d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i class="fa-solid fa-award fs-4"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="certificatesModalLabel">Earned Certificates &amp; Credentials</h5>
                            <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-bold">{{ $popupCompleted->count() }} Available to Download</span>
                        </div>
                        <p class="text-muted small mb-0">Official completion certificates issued to <strong>{{ $user->name }}</strong>.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-warning-emphasis mb-0">{{ $popupCompleted->count() }}</div>
                            <div class="small text-muted fw-semibold">Certificates Ready</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h4 fw-bold text-primary mb-0">{{ $popupInProgress->count() }}</div>
                            <div class="small text-muted fw-semibold">In Progress to Unlock</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3.5 rounded-4 bg-white border shadow-sm text-center">
                            <div class="h6 fw-bold text-dark mb-0 text-truncate pt-1">{{ $user->name }}</div>
                            <div class="small text-muted fw-semibold mt-1">Certificate Holder</div>
                        </div>
                    </div>
                </div>

                @if($popupCompleted->isNotEmpty())
                    <h6 class="fw-bold text-dark text-uppercase small mb-3" style="letter-spacing: 0.04em;">Ready to Download</h6>
                    <div class="row g-3 mb-4">
                        @foreach($popupCompleted as $certCourse)
                            <div class="col-12 col-lg-6">
                                <div class="certificate-credential-card p-4 h-100 d-flex flex-column justify-content-between shadow-sm">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1 fw-bold">
                                                <i class="fa-solid fa-shield-halved me-1"></i> Verified 100% Completion
                                            </span>
                                            <span class="text-muted small">{{ $certCourse->updated_at ? $certCourse->updated_at->format('d M Y') : 'Completed' }}</span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">{{ $certCourse->title }}</h5>
                                        <div class="text-muted small mb-3">
                                            Awarded to <strong>{{ $user->name }}</strong> • Instructor: {{ $certCourse->instructor }}
                                        </div>
                                        <div class="d-flex align-items-center gap-3 small text-secondary mb-3">
                                            <span><i class="fa-solid fa-play text-success me-1"></i> {{ $certCourse->total_lessons }} Lectures Completed</span>
                                            <span><i class="fa-solid fa-folder text-warning me-1"></i> {{ $certCourse->category }}</span>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2 pt-3 border-top border-warning-subtle">
                                        <a href="{{ route('customer.course.certificate', ['courseId' => $certCourse->course_id]) }}"
                                           class="btn btn-warning text-dark fw-bold btn-sm rounded-pill px-4 flex-fill shadow-sm">
                                            <i class="fa-solid fa-download me-1"></i> View &amp; Download Certificate
                                        </a>
                                        <a href="{{ route('customer.course.learn', ['courseId' => $certCourse->course_id, 'lessonId' => $certCourse->last_watched_lesson_id]) }}"
                                           class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                                            Course
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 bg-white rounded-4 border mb-4">
                        <i class="fa-solid fa-award text-warning fs-1 mb-2"></i>
                        <h6 class="fw-bold text-dark mb-1">No Certificates Earned Yet</h6>
                        <p class="text-muted small mb-0">Reach 100% completion in any enrolled course to unlock your downloadable certificate.</p>
                    </div>
                @endif

                @if($popupInProgress->isNotEmpty())
                    <h6 class="fw-bold text-dark text-uppercase small mb-3" style="letter-spacing: 0.04em;">Next Certificates to Unlock</h6>
                    <div class="d-flex flex-column gap-2.5">
                        @foreach($popupInProgress as $pendingCert)
                            <div class="p-3 rounded-4 bg-white border d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <div class="flex-grow-1" style="min-width: 240px;">
                                    <div class="fw-bold text-dark small mb-1">{{ $pendingCert->title }}</div>
                                    <div class="progress rounded-pill mb-1" style="height: 7px; background: #e2e8f0;">
                                        <div class="progress-bar progress-bar-learning rounded-pill" style="width: {{ $pendingCert->progress_percent }}%;"></div>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.74rem;">
                                        {{ $pendingCert->completed_lessons }}/{{ $pendingCert->total_lessons }} lectures finished ({{ 100 - $pendingCert->progress_percent }}% remaining to unlock certificate)
                                    </div>
                                </div>
                                <a href="{{ route('customer.course.learn', ['courseId' => $pendingCert->course_id, 'lessonId' => $pendingCert->last_watched_lesson_id]) }}"
                                   class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold flex-shrink-0">
                                    Continue Learning &rarr;
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="modal-footer border-top bg-white px-4 py-3 d-flex justify-content-end">
                <button type="button" class="btn btn-light border btn-sm rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function filterCoursesClientSide() {
    const query = document.getElementById('courseSearchInput').value.toLowerCase().trim();
    const cards = document.querySelectorAll('.course-card-wrapper');
    let visibleCount = 0;

    cards.forEach(card => {
        const title = card.getAttribute('data-title') || '';
        const instructor = card.getAttribute('data-instructor') || '';
        
        if (title.includes(query) || instructor.includes(query)) {
            card.style.display = '';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    const noResults = document.getElementById('noSearchCoursesFound');
    if (noResults) {
        if (visibleCount === 0 && cards.length > 0) {
            noResults.classList.remove('d-none');
        } else {
            noResults.classList.add('d-none');
        }
    }
}

function sortCoursesClientSide() {
    const sortVal = document.getElementById('courseSortSelect').value;
    const grid = document.getElementById('enrolledCoursesGrid');
    if (!grid) return;

    const cards = Array.from(grid.querySelectorAll('.course-card-wrapper'));

    cards.sort((a, b) => {
        if (sortVal === 'progress_high') {
            return parseInt(b.getAttribute('data-progress')) - parseInt(a.getAttribute('data-progress'));
        } else if (sortVal === 'progress_low') {
            return parseInt(a.getAttribute('data-progress')) - parseInt(b.getAttribute('data-progress'));
        } else if (sortVal === 'title') {
            return a.getAttribute('data-title').localeCompare(b.getAttribute('data-title'));
        }
        return 0; // Default order
    });

    cards.forEach(card => grid.appendChild(card));
}

function toggleMyCourseWishlist(btn, payload) {
    fetch("{{ route('customer.wishlist.toggle') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(data => {
        const icon = btn.querySelector('i');
        if (data.status === 'added') {
            btn.classList.remove('btn-outline-danger');
            btn.classList.add('btn-danger', 'text-white');
            icon.classList.remove('fa-regular');
            icon.classList.add('fa-solid');
            btn.title = 'Already in Wishlist (Click to remove)';
        } else if (data.status === 'removed') {
            btn.classList.remove('btn-danger', 'text-white');
            btn.classList.add('btn-outline-danger');
            icon.classList.remove('fa-solid');
            icon.classList.add('fa-regular');
            btn.title = 'Add to Wishlist';
        }
    })
    .catch(() => {});
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.stat-metric-card[data-bs-target]').forEach(function (card) {
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                card.click();
            }
        });
    });

    document.querySelectorAll('[data-card-href]').forEach(function (card) {
        card.addEventListener('click', function (e) {
            if (e.target.closest('a, button, input, select, textarea, form')) {
                return;
            }
            const href = card.getAttribute('data-card-href');
            if (href) {
                window.location.href = href;
            }
        });
        card.addEventListener('keydown', function (e) {
            if (e.target !== card) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const href = card.getAttribute('data-card-href');
                if (href) {
                    window.location.href = href;
                }
            }
        });
    });
});
</script>
@endsection
