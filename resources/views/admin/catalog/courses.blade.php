@extends('admin.layouts.admin')

@section('title', 'Courses Management - Super Admin Dashboard')

@section('styles')
<style>
    /* Metric Cards Grid */
    .metric-cards-scroll-wrap {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 0.75rem;
        margin-bottom: 1.5rem;
    }

    .course-stat-card {
        display: block;
        text-decoration: none;
        cursor: pointer;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.85rem 0.95rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        transition: all 0.2s ease;
    }

    .course-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        border-color: #93c5fd;
    }

    .course-stat-card.active-kpi {
        border-color: #2563eb;
        background: #f8fbff;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
    }

    .stat-card-header {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.4rem;
    }

    .stat-card-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        flex-shrink: 0;
    }

    .icon-blue { background: #eff6ff; color: #2563eb; }
    .icon-green { background: #f0fdf4; color: #16a34a; }
    .icon-orange { background: #fff7ed; color: #ea580c; }
    .icon-red { background: #fef2f2; color: #dc2626; }
    .icon-purple { background: #f3e8ff; color: #9333ea; }
    .icon-yellow { background: #fffbeb; color: #d97706; }

    .stat-card-title {
        font-size: 0.74rem;
        font-weight: 600;
        color: #64748b;
        white-space: nowrap;
    }

    .stat-card-num-row {
        display: flex;
        align-items: baseline;
        gap: 0.4rem;
        margin-bottom: 0.15rem;
    }

    .stat-main-number {
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
    }

    .stat-trend-tag {
        font-size: 0.65rem;
        font-weight: 700;
    }

    .trend-up { color: #16a34a; }
    .trend-down { color: #dc2626; }

    .stat-sub-text {
        font-size: 0.68rem;
        color: #94a3b8;
    }

    /* Filter Tabs */
    .course-filter-tabs-bar {
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 1.15rem;
        display: flex;
        gap: 1.5rem;
        overflow-x: auto;
    }

    .course-tab-btn {
        padding: 0.65rem 0.2rem;
        font-size: 0.85rem;
        font-weight: 600;
        color: #64748b;
        text-decoration: none;
        position: relative;
        white-space: nowrap;
        transition: all 0.2s;
    }

    .course-tab-btn:hover,
    .course-tab-btn.active {
        color: #0066ff;
    }

    .course-tab-btn.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 2px;
        background: #0066ff;
        border-radius: 999px;
    }

    /* Toolbar */
    .courses-filter-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.75rem 1rem;
        margin-bottom: 1.25rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.65rem;
    }

    .search-course-input-box {
        position: relative;
        flex: 1 1 240px;
    }

    .search-course-input-box input {
        width: 100%;
        padding: 0.4rem 0.75rem 0.4rem 2.1rem;
        font-size: 0.82rem;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        outline: none;
        transition: all 0.2s;
    }

    .search-course-input-box input:focus {
        border-color: #0066ff;
        box-shadow: 0 0 0 2px rgba(0, 102, 255, 0.1);
    }

    .search-course-input-box i {
        position: absolute;
        left: 9px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 0.8rem;
        color: #94a3b8;
    }

    /* Workspace Table & Inspector Grid */
    .courses-workspace-grid {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 1.25rem;
        align-items: start;
    }

    .courses-table-container {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
    }

    .courses-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 0.8rem;
    }

    .courses-table th {
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.75rem 0.85rem;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }

    .courses-table td {
        padding: 0.75rem 0.85rem;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }

    .course-table-row {
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .course-table-row:hover {
        background-color: #f8fafc;
    }

    .course-table-row.active-row {
        background-color: #eff6ff !important;
    }

    .course-thumb-xs {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        object-fit: cover;
    }

    /* Category Badges */
    .cat-badge {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.18rem 0.55rem;
        border-radius: 6px;
        white-space: nowrap;
    }
    .cat-marketing { background: #eff6ff; color: #1d4ed8; }
    .cat-development { background: #e0f2fe; color: #0369a1; }
    .cat-accounting { background: #fef3c7; color: #b45309; }
    .cat-ai { background: #f3e8ff; color: #7e22ce; }
    .cat-design { background: #fdf2f8; color: #be185d; }
    .cat-language { background: #f5f3ff; color: #6d28d9; }
    .cat-data { background: #ecfdf5; color: #047857; }
    .cat-computer { background: #eff6ff; color: #2563eb; }
    .cat-photography { background: #fff1f2; color: #be123c; }

    /* Right Inspector Panel */
    .course-inspector-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
        position: sticky;
        top: 85px;
    }

    .course-banner-preview {
        position: relative;
        height: 140px;
        overflow: hidden;
        background: #0f172a;
    }

    .course-banner-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        opacity: 0.85;
    }

    .bestseller-ribbon {
        position: absolute;
        bottom: 10px;
        right: 10px;
        background: #f59e0b;
        color: #ffffff;
        font-weight: 800;
        font-size: 0.65rem;
        padding: 0.2rem 0.55rem;
        border-radius: 4px;
        letter-spacing: 0.05em;
    }

    .inspector-header-box {
        padding: 1rem 1.15rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
    }

    .inspector-nav-tabs {
        display: flex;
        border-bottom: 1px solid #f1f5f9;
        padding: 0 1.15rem;
        gap: 1rem;
        background: #f8fafc;
    }

    .inspector-nav-link {
        padding: 0.55rem 0.15rem;
        font-size: 0.75rem;
        font-weight: 700;
        color: #64748b;
        text-decoration: none;
        position: relative;
    }

    .inspector-nav-link.active {
        color: #0066ff;
    }

    .inspector-nav-link.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 2px;
        background: #0066ff;
        border-radius: 999px;
    }

    .inspector-kpi-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }

    .inspector-kpi-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.55rem 0.65rem;
    }

    .inspector-kpi-val {
        font-size: 0.95rem;
        font-weight: 800;
        color: #0f172a;
    }

    .inspector-kpi-lbl {
        font-size: 0.68rem;
        color: #64748b;
    }

    @media (max-width: 1199px) {
        .metric-cards-scroll-wrap {
            grid-template-columns: repeat(3, 1fr);
        }
        .courses-workspace-grid {
            grid-template-columns: 1fr;
        }
        .course-inspector-panel {
            position: static;
        }
    }

    @media (max-width: 767px) {
        .metric-cards-scroll-wrap {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    .courses-pagination-links nav > div:first-child {
        display: none !important;
    }
    .courses-pagination-links .pagination {
        margin-bottom: 0;
    }
    .courses-pagination-links .page-link {
        padding: 0.25rem 0.6rem;
        font-size: 0.78rem;
        border-radius: 6px;
        margin: 0 1px;
    }
</style>
@endsection

@section('content')

<!-- ============================================== -->
<!-- PAGE HEADER WITH ACTIONS                       -->
<!-- ============================================== -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 fw-bold text-dark mb-1">Courses Management</h1>
        <p class="text-secondary small mb-0">
            Manage all courses listed on Digital Class. Approve, edit, feature and track performance.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
        <button type="button" class="btn btn-outline-primary btn-sm px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#importCoursesModal">
            <i class="fa-solid fa-file-import me-1"></i> Import Courses
        </button>
        <a href="{{ route('admin.catalog.courses.export', request()->query()) }}" class="btn btn-outline-secondary btn-sm px-3 fw-bold">
            <i class="fa-solid fa-download me-1"></i> Export
        </a>
        <a href="{{ route('seller.courses.create') }}" class="btn btn-primary btn-sm px-3 fw-bold">
            <i class="fa-solid fa-plus me-1"></i> Add Course
        </a>
    </div>
</div>

<!-- ============================================== -->
<!-- 6 METRIC CARDS ROW (ALL WORKABLE FILTER LINKS) -->
<!-- ============================================== -->
<div class="metric-cards-scroll-wrap">
    <!-- 1. Total Courses -->
    <a href="{{ route('admin.catalog.courses', ['per_page' => $perPage ?? 10]) }}" class="course-stat-card {{ empty($currentTab) || $currentTab === 'all' ? 'active-kpi' : '' }}">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-blue">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div class="stat-card-title">Total Courses</div>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['total'] }}</span>
            <span class="stat-trend-tag trend-up"><i class="fa-solid fa-arrow-up"></i> {{ $stats['total_growth'] ?? '0%' }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['total_sub'] ?? '+0 this month' }}</div>
    </a>

    <!-- 2. Active Courses -->
    <a href="{{ route('admin.catalog.courses', ['tab' => 'active', 'per_page' => $perPage ?? 10]) }}" class="course-stat-card {{ $currentTab === 'active' || $currentTab === 'approved' ? 'active-kpi' : '' }}">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-green">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div class="stat-card-title">Active Courses</div>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['active'] }}</span>
            <span class="stat-trend-tag trend-up"><i class="fa-solid fa-arrow-up"></i> {{ $stats['active_growth'] ?? '0%' }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['active_sub'] ?? '0% of total' }}</div>
    </a>

    <!-- 3. Pending Approval -->
    <a href="{{ route('admin.catalog.courses', ['tab' => 'pending', 'per_page' => $perPage ?? 10]) }}" class="course-stat-card {{ $currentTab === 'pending' ? 'active-kpi' : '' }}">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-orange">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div class="stat-card-title">Pending Approval</div>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['pending'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['pending_sub'] ?? 'All reviewed' }}</div>
    </a>

    <!-- 4. Rejected -->
    <a href="{{ route('admin.catalog.courses', ['tab' => 'rejected', 'per_page' => $perPage ?? 10]) }}" class="course-stat-card {{ $currentTab === 'rejected' ? 'active-kpi' : '' }}">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-red">
                <i class="fa-solid fa-ban"></i>
            </div>
            <div class="stat-card-title">Rejected</div>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['rejected'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['rejected_sub'] ?? 'None rejected' }}</div>
    </a>

    <!-- 5. Featured -->
    <a href="{{ route('admin.catalog.courses', ['tab' => 'featured', 'per_page' => $perPage ?? 10]) }}" class="course-stat-card {{ $currentTab === 'featured' ? 'active-kpi' : '' }}">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-purple">
                <i class="fa-regular fa-eye"></i>
            </div>
            <div class="stat-card-title">Featured</div>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['featured'] }}</span>
            <span class="stat-trend-tag trend-up"><i class="fa-solid fa-arrow-up"></i> {{ $stats['featured_growth'] ?? '0%' }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['featured_sub'] ?? '0% of total' }}</div>
    </a>

    <!-- 6. Top Performing -->
    <a href="{{ route('admin.catalog.courses', ['tab' => 'top_selling', 'per_page' => $perPage ?? 10]) }}" class="course-stat-card {{ $currentTab === 'top_selling' ? 'active-kpi' : '' }}">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-yellow">
                <i class="fa-solid fa-star"></i>
            </div>
            <div class="stat-card-title">Top Performing</div>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['top_performing'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['top_sub'] ?? 'Active in catalog' }}</div>
    </a>
</div>

<!-- ============================================== -->
<!-- FILTER TABS                                    -->
<!-- ============================================== -->
<div class="course-filter-tabs-bar">
    <a href="{{ route('admin.catalog.courses', ['per_page' => $perPage ?? 10]) }}" class="course-tab-btn {{ empty($currentTab) || $currentTab === 'all' ? 'active' : '' }}">
        All Courses ({{ number_format($counts['all'] ?? 0) }})
    </a>
    <a href="{{ route('admin.catalog.courses', ['tab' => 'active', 'per_page' => $perPage ?? 10]) }}" class="course-tab-btn {{ $currentTab === 'active' || $currentTab === 'approved' ? 'active' : '' }}">
        Active ({{ number_format($counts['approved'] ?? 0) }})
    </a>
    <a href="{{ route('admin.catalog.courses', ['tab' => 'pending', 'per_page' => $perPage ?? 10]) }}" class="course-tab-btn {{ $currentTab === 'pending' ? 'active' : '' }}">
        Pending ({{ number_format($counts['pending'] ?? 0) }})
    </a>
    <a href="{{ route('admin.catalog.courses', ['tab' => 'rejected', 'per_page' => $perPage ?? 10]) }}" class="course-tab-btn {{ $currentTab === 'rejected' ? 'active' : '' }}">
        Rejected ({{ number_format($counts['rejected'] ?? 0) }})
    </a>
    <a href="{{ route('admin.catalog.courses', ['tab' => 'featured', 'per_page' => $perPage ?? 10]) }}" class="course-tab-btn {{ $currentTab === 'featured' ? 'active' : '' }}">
        Featured ({{ number_format($counts['featured'] ?? 0) }})
    </a>
    <a href="{{ route('admin.catalog.courses', ['tab' => 'top_selling', 'per_page' => $perPage ?? 10]) }}" class="course-tab-btn {{ $currentTab === 'top_selling' ? 'active' : '' }}">
        Top Selling ({{ number_format($counts['top_selling'] ?? ($counts['approved'] ?? 0)) }})
    </a>
    <a href="{{ route('admin.catalog.courses', ['tab' => 'new', 'per_page' => $perPage ?? 10]) }}" class="course-tab-btn {{ $currentTab === 'new' ? 'active' : '' }}">
        New ({{ number_format($counts['new'] ?? 0) }})
    </a>
</div>

<!-- ============================================== -->
<!-- FILTER TOOLBAR                                 -->
<!-- ============================================== -->
<form action="{{ route('admin.catalog.courses') }}" method="GET" class="courses-filter-toolbar">
    <input type="hidden" name="tab" value="{{ $currentTab }}">
    <input type="hidden" name="per_page" value="{{ $perPage ?? 10 }}">

    <!-- Search Box -->
    <div class="search-course-input-box d-flex align-items-center gap-1" style="flex: 1 1 240px;">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" name="search" value="{{ $searchQuery }}" placeholder="Search by course title, seller, ID...">
        <button type="submit" class="btn btn-primary btn-sm fw-semibold px-2.5 flex-shrink-0">Search</button>
    </div>

    <!-- Category -->
    <select name="category" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
        <option value="All" {{ empty($selectedCat) || $selectedCat === 'All' ? 'selected' : '' }}>All Categories</option>
        @foreach(($filterCategories ?? []) as $catOption)
            <option value="{{ $catOption }}" {{ strtolower((string) $selectedCat) === strtolower((string) $catOption) ? 'selected' : '' }}>{{ $catOption }}</option>
        @endforeach
    </select>

    <!-- Level -->
    <select name="level" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
        <option value="All" {{ empty($selectedLevel) || $selectedLevel === 'All' ? 'selected' : '' }}>All Levels</option>
        <option value="Beginner" {{ $selectedLevel === 'Beginner' ? 'selected' : '' }}>Beginner</option>
        <option value="Intermediate" {{ $selectedLevel === 'Intermediate' ? 'selected' : '' }}>Intermediate</option>
        <option value="Advanced" {{ $selectedLevel === 'Advanced' ? 'selected' : '' }}>Advanced</option>
        <option value="All level" {{ $selectedLevel === 'All level' ? 'selected' : '' }}>All level</option>
    </select>

    <!-- Language -->
    <select name="language" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
        <option value="All" {{ empty($selectedLang) || $selectedLang === 'All' ? 'selected' : '' }}>All Languages</option>
        <option value="Hindi" {{ $selectedLang === 'Hindi' ? 'selected' : '' }}>Hindi</option>
        <option value="English" {{ $selectedLang === 'English' ? 'selected' : '' }}>English</option>
        <option value="Gujarati" {{ $selectedLang === 'Gujarati' ? 'selected' : '' }}>Gujarati</option>
    </select>

    <!-- Date Range -->
    <div class="d-none d-md-flex align-items-center gap-1 bg-light border rounded px-2 py-1 small text-secondary">
        <i class="fa-regular fa-calendar text-primary"></i>
        <span>01 Oct 2026 - 31 Oct 2026</span>
    </div>

    <a href="{{ route('admin.catalog.courses') }}" class="btn btn-sm btn-light border small px-3">
        Reset
    </a>
</form>

<!-- ============================================== -->
<!-- WORKSPACE: COURSES TABLE & INSPECTOR PANEL     -->
<!-- ============================================== -->
<div class="courses-workspace-grid">

    <!-- LEFT: COURSES DATA TABLE -->
    <div class="courses-table-container">
        @include('admin.partials.bulk-approve-bar', ['entity' => 'courses', 'label' => 'Courses', 'pendingCount' => $counts['pending'] ?? 0])
        <div class="table-responsive">
            <table class="courses-table">
                <thead>
                    <tr>
                        <th style="width: 32px;"><input type="checkbox" class="form-check-input" onchange="toggleAllBulkCheckboxes(this, 'courses', '.bulk-row-check-courses')"></th>
                        <th style="width: 36px;">#</th>
                        <th>Course Details</th>
                        <th>Seller / Institute</th>
                        <th>Category</th>
                        <th>Level</th>
                        <th>Sale Price</th>
                        <th>Original Price</th>
                        <th>Enrollments</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th>Dates (Sub / App)</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($courses as $idx => $c)
                        @php
                            $catClass = match(strtolower($c['category'])) {
                                'marketing' => 'cat-marketing',
                                'development' => 'cat-development',
                                'accounting' => 'cat-accounting',
                                'ai & tools' => 'cat-ai',
                                'design' => 'cat-design',
                                'language' => 'cat-language',
                                'data science' => 'cat-data',
                                'computer' => 'cat-computer',
                                'photography' => 'cat-photography',
                                default => 'cat-marketing',
                            };

                            $statusBadge = match(strtolower($c['status'])) {
                                'active', 'approved' => 'bg-success-subtle text-success',
                                'pending' => 'bg-warning-subtle text-warning',
                                default => 'bg-danger-subtle text-danger',
                            };
                        @endphp
                        <tr class="course-table-row {{ $idx === 0 ? 'active-row' : '' }}" 
                            onclick="inspectCourse({{ json_encode($c) }}, this)">
                            <td onclick="event.stopPropagation();">
                                <input type="checkbox" class="form-check-input bulk-row-check-courses" value="{{ $c['id'] }}" onchange="refreshBulkApproveState('courses', '.bulk-row-check-courses')">
                            </td>
                            <td class="text-muted small">{{ ($courses instanceof \Illuminate\Pagination\LengthAwarePaginator ? ($courses->firstItem() ?? 1) : 1) + $idx }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $c['thumbnail'] }}" alt="{{ $c['title'] }}" class="course-thumb-xs" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=400&auto=format&fit=crop&q=80';">
                                    <div>
                                        <div class="fw-bold text-dark fs-7 text-truncate" style="max-width: 170px;">{{ $c['title'] }}</div>
                                        <div class="text-muted fs-8">ID: {{ $c['code'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $c['seller_logo'] }}" class="rounded-circle" style="width: 20px; height: 20px; object-fit: cover;" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($c['seller_name']) }}&background=0066ff&color=fff';">
                                    <div>
                                        @if(!empty($c['seller_id']))
                                            <a href="{{ route('admin.sellers.show', $c['seller_id']) }}" class="fw-semibold text-dark text-decoration-none hover-primary fs-7" title="View Seller Profile">{{ $c['seller_name'] }}</a>
                                        @else
                                            <span class="fw-semibold text-dark fs-7">{{ $c['seller_name'] }}</span>
                                        @endif
                                        <div class="text-muted fs-8">{{ $c['seller_city'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="cat-badge {{ $catClass }}">{{ $c['category'] }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border fs-8">{{ $c['level'] }}</span>
                            </td>
                            <td>
                                <span class="fw-bold text-dark">{{ ($c['price'] ?? 0) <= 0 ? 'Free' : '₹' . number_format($c['price']) }}</span>
                            </td>
                            <td>
                                @if(($c['discount_price'] ?? 0) > ($c['price'] ?? 0))
                                    <span class="text-muted text-decoration-line-through small">₹{{ number_format($c['discount_price']) }}</span>
                                @else
                                    <span class="text-muted small">&mdash;</span>
                                @endif
                            </td>
                            <td onclick="event.stopPropagation();">
                                @php
                                    $bsAdmin = $c['buyers_summary'] ?? ['course_title' => $c['title'] ?? 'Course', 'buyers_count' => 0, 'completed_count' => 0, 'total_business' => 0, 'commission_rate' => 30, 'commission_amount' => 0, 'net_earning' => 0, 'buyers' => []];
                                @endphp
                                <div class="fw-semibold text-dark">{{ number_format($c['enrollments']) }}</div>
                                <div class="fs-8 text-muted">
                                    {{ $bsAdmin['completed_count'] }} Done &bull; ₹{{ number_format($bsAdmin['total_business']) }}
                                </div>
                                <button type="button"
                                        class="btn btn-xs btn-outline-primary py-0 px-1.5 mt-1 fw-semibold"
                                        style="font-size: 0.68rem;"
                                        onclick="openAdminCourseBuyersModal({{ json_encode($bsAdmin) }})">
                                    Buyers &amp; Logs
                                </button>
                            </td>
                            <td>
                                <span class="text-warning fw-semibold small">
                                    <i class="fa-solid fa-star"></i> {{ number_format($c['rating'], 1) }}
                                    <span class="text-muted fw-normal">({{ $c['reviews_count'] }})</span>
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $statusBadge }} fs-8">{{ $c['status'] }}</span>
                                @if(strtolower($c['status']) === 'rejected' && !empty($c['rejection_reason']))
                                    <div class="text-danger fs-8 text-truncate mt-1" style="max-width: 140px;" title="{{ $c['rejection_reason'] }}">
                                        <i class="fa-solid fa-circle-info me-1"></i>{{ $c['rejection_reason'] }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="fs-8 text-dark"><span class="text-muted">Sub:</span> {{ $c['submitted_date_short'] ?? '—' }}</div>
                                <div class="fs-8 {{ !empty($c['approved_date_short']) && $c['approved_date_short'] !== '—' ? 'text-success fw-semibold' : 'text-muted' }}">
                                    <span class="text-muted fw-normal">App:</span> {{ $c['approved_date_short'] ?? '—' }}
                                </div>
                            </td>
                            <td class="text-end" onclick="event.stopPropagation();">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border-0 py-0 px-2" type="button" data-bs-toggle="dropdown">
                                        <i class="fa-solid fa-ellipsis"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                                        <li>
                                            <button type="button" class="dropdown-item fw-semibold text-primary" onclick='openAdminCoursePreview(@json($c))'>
                                                <i class="fa-solid fa-magnifying-glass-chart me-2"></i> Full Course Preview (Admin)
                                            </button>
                                        </li>
                                        @if(in_array(strtolower($c['status']), ['active', 'approved'], true))
                                            <li><a class="dropdown-item" href="{{ $c['view_url'] ?? route('course.show', $c['slug']) }}" target="_blank"><i class="fa-regular fa-eye me-2 text-secondary"></i> View Public Page</a></li>
                                        @endif
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick='inspectCourse(@json($c))'><i class="fa-solid fa-sliders me-2 text-info"></i> Course Details</a></li>
                                        @if(strtolower($c['status']) !== 'active' && strtolower($c['status']) !== 'approved')
                                            <li>
                                                <form action="{{ route('admin.catalog.courses.approve', $c['id']) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="source" value="{{ $c['source'] ?? 'modern' }}">
                                                    <button type="submit" class="dropdown-item text-success"><i class="fa-solid fa-check me-2"></i> Approve &amp; Publish</button>
                                                </form>
                                            </li>
                                        @endif
                                        @if(strtolower($c['status']) !== 'rejected')
                                            <li>
                                                <button type="button" class="dropdown-item text-danger" onclick='openRejectCourseModal(@json($c))'>
                                                    <i class="fa-solid fa-xmark me-2"></i> Reject with Reason
                                                </button>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="text-center py-4 text-muted">
                                No courses found matching current filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2 small">
            <span class="text-muted">
                @if($courses instanceof \Illuminate\Pagination\LengthAwarePaginator)
                    Showing {{ $courses->firstItem() ?? 0 }} to {{ $courses->lastItem() ?? 0 }} of {{ number_format($courses->total()) }} courses
                @else
                    Showing 1 to {{ count($courses) }} of {{ number_format($counts['all'] ?? count($courses)) }} courses
                @endif
            </span>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if($courses instanceof \Illuminate\Pagination\LengthAwarePaginator && $courses->hasPages())
                    <div class="courses-pagination-links">
                        {{ $courses->onEachSide(2)->links('vendor.pagination.admin-compact') }}
                    </div>
                    <form onsubmit="event.preventDefault(); adminCoursesJumpToPage(this.querySelector('input[name=page]').value, {{ $courses->lastPage() }});" class="d-flex align-items-center gap-1 ms-1">
                        <span class="text-muted">Go to</span>
                        <input type="number" name="page" min="1" max="{{ $courses->lastPage() }}" value="{{ $courses->currentPage() }}" class="form-control form-control-sm text-center" style="width: 64px;" aria-label="Move to page">
                        <span class="text-muted">/ {{ number_format($courses->lastPage()) }}</span>
                        <button type="submit" class="btn btn-outline-primary btn-sm px-2 py-1 fw-semibold">Go</button>
                    </form>
                @endif
                <div class="d-flex align-items-center gap-1 text-muted ms-1">
                    <span>Show</span>
                    <select class="form-select form-select-sm" style="width: 75px;" onchange="const url = new URL(window.location.href); url.searchParams.set('per_page', this.value); url.searchParams.set('page', 1); window.location.href = url.toString();">
                        <option value="10" {{ ($perPage ?? 10) == 10 ? 'selected' : '' }}>10</option>
                        <option value="20" {{ ($perPage ?? 10) == 20 ? 'selected' : '' }}>20</option>
                        <option value="25" {{ ($perPage ?? 10) == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ ($perPage ?? 10) == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ ($perPage ?? 10) == 100 ? 'selected' : '' }}>100</option>
                    </select>
                    <span>per page</span>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: COURSE INSPECTOR PANEL -->
    @php
        $firstCourse = $courses instanceof \Illuminate\Pagination\LengthAwarePaginator || $courses instanceof \Illuminate\Support\Collection ? $courses->first() : ($courses[0] ?? null);
    @endphp
    <div class="course-inspector-panel" id="courseInspectorBox">
        @if($firstCourse)
            <div class="course-banner-preview">
                <img id="inspBanner" src="{{ $firstCourse['banner'] ?? '' }}" alt="{{ $firstCourse['title'] ?? '' }}" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800&auto=format&fit=crop&q=80';">
                <span class="bestseller-ribbon">Best Seller</span>
                <button type="button" class="btn btn-sm btn-dark position-absolute top-2 end-2 p-1 px-2 border-0 opacity-75 fs-8" onclick="alert('Edit course banner')">
                    <i class="fa-solid fa-pen"></i> Edit
                </button>
            </div>

        <div class="inspector-header-box">
            <div class="d-flex align-items-center gap-2 mb-1">
                <h6 class="fw-bold text-dark mb-0 fs-7" id="inspCourseTitle">{{ $firstCourse['title'] }}</h6>
                <span class="badge bg-success-subtle text-success fs-8" id="inspCourseStatus">{{ $firstCourse['status'] }}</span>
            </div>
            <div class="text-muted fs-8 mb-2" id="inspCourseMeta">ID: {{ $firstCourse['code'] }} | Listed by: {{ $firstCourse['seller_name'] }}</div>

            <div class="d-flex gap-2">
                <button type="button" id="inspFullPreviewBtn" onclick="openAdminCoursePreview(window.currentInspectedCourse)" class="btn btn-primary btn-sm flex-grow-1 fw-bold fs-8">
                    <i class="fa-solid fa-eye me-1"></i> Full Admin Preview
                </button>
                <a id="inspViewCourseBtn" href="{{ $firstCourse['view_url'] ?? route('course.show', $firstCourse['slug'] ?? 'digital-marketing-mastery') }}" target="_blank" class="btn btn-outline-secondary btn-sm fw-bold fs-8 {{ in_array(strtolower($firstCourse['status'] ?? ''), ['active', 'approved'], true) ? '' : 'disabled' }}" title="Public page only live after approval">
                    Public <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                </a>
            </div>
        </div>

        <!-- Inspector Tabs -->
        <div class="inspector-nav-tabs">
            <a href="javascript:void(0)" class="inspector-nav-link active" onclick="switchInspectorTab('overview', this)">Overview</a>
            <a href="javascript:void(0)" class="inspector-nav-link" onclick="switchInspectorTab('curriculum', this)">Curriculum</a>
            <a href="javascript:void(0)" class="inspector-nav-link" onclick="switchInspectorTab('description', this)">Description</a>
        </div>

        <div class="p-3" id="inspTabOverview">
            <!-- Rejection Reason Banner (shown when rejected) -->
            <div id="inspRejectionBox" class="alert alert-danger py-2 px-3 rounded-3 mb-3 {{ strtolower($firstCourse['status'] ?? '') === 'rejected' && !empty($firstCourse['rejection_reason']) ? '' : 'd-none' }}" style="font-size: 0.78rem;">
                <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> Rejection Reason</div>
                <div id="inspRejectionReasonText">{{ $firstCourse['rejection_reason'] ?? '' }}</div>
            </div>

            <!-- 4 Metrics -->
            <div class="inspector-kpi-grid">
                <div class="inspector-kpi-card">
                    <div class="inspector-kpi-lbl">Enrollments</div>
                    <div class="inspector-kpi-val text-primary" id="inspEnrollments">{{ number_format($firstCourse['enrollments']) }}</div>
                </div>
                <div class="inspector-kpi-card">
                    <div class="inspector-kpi-lbl">Total Revenue</div>
                    <div class="inspector-kpi-val text-success" id="inspRevenue">{{ $firstCourse['total_revenue'] }}</div>
                </div>
                <div class="inspector-kpi-card">
                    <div class="inspector-kpi-lbl">Average Rating</div>
                    <div class="inspector-kpi-val text-warning" id="inspRating">
                        <i class="fa-solid fa-star fs-8"></i> {{ number_format($firstCourse['rating'], 1) }} ({{ $firstCourse['reviews_count'] }})
                    </div>
                </div>
                <div class="inspector-kpi-card">
                    <div class="inspector-kpi-lbl">Course Views</div>
                    <div class="inspector-kpi-val text-dark" id="inspViews">{{ $firstCourse['course_views'] ?? '14,820' }}</div>
                </div>
            </div>

            <!-- Course Information -->
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold text-dark fs-7">Course Information &amp; Dates</span>
                <button type="button" class="btn btn-sm btn-light border py-0 px-2 fs-8 fw-semibold" onclick="openAdminCoursePreview(window.currentInspectedCourse)">
                    <i class="fa-solid fa-expand fs-8 me-1"></i> Expand
                </button>
            </div>

            <div class="border rounded-3 p-2 bg-light mb-3" style="font-size: 0.76rem;">
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Title</span>
                    <span class="fw-semibold text-dark text-end ms-2" id="infoTitle">{{ $firstCourse['title'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Submitted Date</span>
                    <span class="fw-semibold text-dark" id="infoSubmittedAt">{{ $firstCourse['submitted_at'] ?? '—' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Approved Date</span>
                    <span class="fw-semibold text-success" id="infoApprovedAt">{{ $firstCourse['approved_at'] ?? '—' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Category</span>
                    <span class="fw-semibold text-primary" id="infoCategory">{{ $firstCourse['category'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Sub Category</span>
                    <span class="fw-semibold text-dark" id="infoSubCategory">{{ $firstCourse['sub_category'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Level</span>
                    <span class="fw-semibold text-dark" id="infoLevel">{{ $firstCourse['level'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Language</span>
                    <span class="fw-semibold text-dark" id="infoLanguage">{{ $firstCourse['language'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Sale Price</span>
                    <span class="fw-bold text-dark" id="infoPrice">{{ ($firstCourse['price'] ?? 0) <= 0 ? 'Free' : '₹' . number_format($firstCourse['price']) }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Original Price</span>
                    <span class="text-muted text-decoration-line-through" id="infoDiscPrice">{{ ($firstCourse['discount_price'] ?? 0) > ($firstCourse['price'] ?? 0) ? '₹' . number_format($firstCourse['discount_price']) : '—' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Duration</span>
                    <span class="fw-semibold text-dark" id="infoDuration">{{ $firstCourse['duration'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Certificate</span>
                    <span class="fw-semibold text-success" id="infoCertificate">{{ $firstCourse['certificate'] }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Mode</span>
                    <span class="fw-semibold text-dark" id="infoMode">{{ $firstCourse['mode'] }}</span>
                </div>
            </div>

            <!-- Tags -->
            <div class="fw-bold text-dark fs-7 mb-2">Tags</div>
            <div class="d-flex flex-wrap gap-1 mb-3" id="inspTagsBox">
                @foreach($firstCourse['tags'] as $t)
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8">{{ $t }}</span>
                @endforeach
            </div>

            <!-- Quick Actions -->
            <div class="fw-bold text-dark fs-7 mb-2">Quick Actions</div>
            <div class="d-grid gap-2">
                <div class="btn-group w-100">
                    <form id="inspCourseApproveForm" method="POST" action="{{ route('admin.catalog.courses.approve', $firstCourse['id'] ?? 1) }}" class="d-inline flex-fill">
                        @csrf
                        <input type="hidden" name="source" id="inspApproveSource" value="{{ $firstCourse['source'] ?? 'modern' }}">
                        <button type="submit" class="btn btn-sm btn-outline-success fw-bold w-100 rounded-end-0">
                            <i class="fa-solid fa-check me-1"></i> Approve
                        </button>
                    </form>
                    <button type="button" onclick="openRejectCourseModal(window.currentInspectedCourse)" class="btn btn-sm btn-outline-danger fw-bold flex-fill rounded-start-0">
                        <i class="fa-solid fa-xmark me-1"></i> Reject
                    </button>
                </div>
            </div>
        </div>

        <div class="p-3 d-none" id="inspTabCurriculum">
            <div class="fw-bold text-dark fs-7 mb-2">Submitted Curriculum &amp; Lectures</div>
            <div id="inspCurriculumList" class="d-flex flex-column gap-2" style="font-size: 0.78rem;">
                @if(!empty($firstCourse['curriculum']))
                    @foreach($firstCourse['curriculum'] as $lec)
                        <div class="border rounded-3 p-2 bg-light">
                            <div class="text-muted fs-8">{{ $lec['section_title'] ?? 'Module' }}</div>
                            <div class="fw-semibold text-dark">{{ $lec['lecture_title'] ?? 'Lecture' }}</div>
                            <div class="text-muted fs-8">{{ $lec['duration'] ?? 'Self-paced' }}</div>
                        </div>
                    @endforeach
                @else
                    <div class="text-muted small py-3 text-center border rounded-3 bg-light">No curriculum lectures uploaded for this course yet.</div>
                @endif
            </div>
        </div>

        <div class="p-3 d-none" id="inspTabDescription" style="font-size: 0.8rem;">
            <div class="fw-bold text-dark fs-7 mb-1">Short Description</div>
            <p class="text-secondary mb-3" id="inspShortDescBox">{{ $firstCourse['short_description'] ?? 'No short description provided.' }}</p>
            <div class="fw-bold text-dark fs-7 mb-1">Full Course Overview</div>
            <div class="border rounded-3 p-2 bg-light text-dark mb-3" id="inspFullDescBox" style="max-height: 240px; overflow-y: auto; white-space: pre-line;">{{ strip_tags((string) ($firstCourse['description'] ?? ($firstCourse['short_description'] ?? 'No full description provided.'))) }}</div>
            <div id="inspVideoPreviewLinkWrap" class="{{ empty($firstCourse['video_url']) ? 'd-none' : '' }}">
                <div class="fw-bold text-dark fs-7 mb-1">Promo / Sample Video</div>
                <a id="inspVideoPreviewLink" href="{{ $firstCourse['video_url'] ?? '#' }}" target="_blank" class="btn btn-sm btn-outline-primary w-100">
                    <i class="fa-solid fa-play me-1"></i> Open Course Intro Video
                </a>
            </div>
        </div>
        @else
            <div class="p-4 text-center text-muted d-flex flex-column align-items-center justify-content-center h-100" style="min-height: 400px;">
                <i class="fa-solid fa-graduation-cap fs-1 text-muted opacity-50 mb-3"></i>
                <h6 class="fw-bold text-dark mb-1">No Course Selected</h6>
                <p class="small text-muted mb-0">When courses are available, click on any row to inspect details.</p>
            </div>
        @endif
    </div>

</div>

<!-- ADMIN COURSE BUYERS, COMMISSION & LOGS MODAL    -->
<div class="modal fade" id="adminCourseBuyersModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="acbmCourseTitle">Course Buyers &amp; Logs</h5>
                    <small class="text-muted">Total Business, Commission (30%), User-wise Completion &amp; Activity Logs</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row row-cols-2 row-cols-md-5 g-2 mb-3" id="acbmKpis"></div>
                <div class="table-responsive border rounded-3">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Buyer / Student</th>
                                <th>Amount &amp; Commission</th>
                                <th>Status &amp; Progress</th>
                                <th>Logs</th>
                            </tr>
                        </thead>
                        <tbody id="acbmTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    function openAdminCourseBuyersModal(summary) {
        const titleEl = document.getElementById('acbmCourseTitle');
        const kpisEl = document.getElementById('acbmKpis');
        const tbodyEl = document.getElementById('acbmTableBody');
        if (!titleEl || !kpisEl || !tbodyEl) return;

        titleEl.textContent = summary.course_title || 'Course Buyers & Logs';
        const fmt = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        kpisEl.innerHTML = `
            <div class="col"><div class="p-2.5 rounded-3 bg-light border"><div class="text-muted" style="font-size:0.7rem;">Total Buyers</div><div class="fw-bold fs-6 text-dark">${summary.buyers_count || 0}</div></div></div>
            <div class="col"><div class="p-2.5 rounded-3 bg-success-subtle border border-success-subtle"><div class="text-success" style="font-size:0.7rem;">Completed</div><div class="fw-bold fs-6 text-success">${summary.completed_count || 0}</div></div></div>
            <div class="col"><div class="p-2.5 rounded-3 bg-primary-subtle border border-primary-subtle"><div class="text-primary" style="font-size:0.7rem;">Total Business</div><div class="fw-bold fs-6 text-primary">${fmt(summary.total_business)}</div></div></div>
            <div class="col"><div class="p-2.5 rounded-3 bg-warning-subtle border border-warning-subtle"><div class="text-warning-emphasis" style="font-size:0.7rem;">Commission (${summary.commission_rate || 30}%)</div><div class="fw-bold fs-6 text-warning-emphasis">${fmt(summary.commission_amount)}</div></div></div>
            <div class="col"><div class="p-2.5 rounded-3 bg-info-subtle border border-info-subtle"><div class="text-info-emphasis" style="font-size:0.7rem;">Seller Net</div><div class="fw-bold fs-6 text-info-emphasis">${fmt(summary.net_earning)}</div></div></div>
        `;

        const buyers = Array.isArray(summary.buyers) ? summary.buyers : [];
        if (buyers.length === 0) {
            tbodyEl.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">No buyers or enrollments recorded for this course yet.</td></tr>';
        } else {
            const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            tbodyEl.innerHTML = buyers.map(b => {
                const badge = b.status === 'Completed'
                    ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Completed (100%)</span>'
                    : (b.status === 'In Progress'
                        ? `<span class="badge bg-primary-subtle text-primary border border-primary-subtle">In Progress (${b.progress_percent}%)</span>`
                        : '<span class="badge bg-light text-secondary border">Not Started (0%)</span>');
                return `
                    <tr>
                        <td>
                            <div class="fw-bold text-dark">${esc(b.name)}</div>
                            <div class="text-muted" style="font-size:0.74rem;">${esc(b.email)} &bull; ${esc(b.phone)}</div>
                        </td>
                        <td class="font-monospace">
                            <div class="fw-bold text-dark">${fmt(b.amount)}</div>
                            <div class="text-muted" style="font-size:0.72rem;">Comm: ${fmt(b.commission_amount)} | Net: ${fmt(b.net_amount)}</div>
                        </td>
                        <td>${badge}</td>
                        <td class="text-muted" style="font-size:0.75rem;">${esc(b.log)}</td>
                    </tr>
                `;
            }).join('');
        }

        const modal = new bootstrap.Modal(document.getElementById('adminCourseBuyersModal'));
        modal.show();
    }
</script>

<!-- ============================================== -->
<!-- IMPORT COURSES MODAL                           -->
<!-- ============================================== -->
<div class="modal fade" id="importCoursesModal" tabindex="-1" aria-labelledby="importCoursesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="{{ route('admin.catalog.courses.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header border-bottom px-4 py-3">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="importCoursesModalLabel">
                            <i class="fa-solid fa-file-import text-primary me-2"></i>Import Courses (CSV)
                        </h5>
                        <small class="text-muted">Upload a CSV spreadsheet or paste CSV rows to bulk-create courses.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-light border rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 py-2 px-3 small">
                        <div>
                            <strong class="text-dark">Required column:</strong> <code>title</code>.
                            Optional: <code>category, level, language, price, discount_price, seller_email_or_code, status, short_description, description, thumbnail, video_url</code>
                        </div>
                        <a href="{{ route('admin.catalog.courses.import-template') }}" class="btn btn-sm btn-outline-primary fw-semibold">
                            <i class="fa-solid fa-file-csv me-1"></i> Download Sample CSV
                        </a>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-bold text-dark">Upload CSV File</label>
                            <input type="file" name="csv_file" class="form-control form-control-sm" accept=".csv,text/csv">
                            <div class="form-text" style="font-size: 0.72rem;">UTF-8 CSV file up to 5 MB.</div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-dark">Default Course Status</label>
                            <select name="default_status" class="form-select form-select-sm">
                                <option value="approved" selected>Approved (Live Immediately)</option>
                                <option value="pending">Pending Approval</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Default Seller / Institute (used when CSV row omits seller)</label>
                        <select name="default_seller_id" class="form-select form-select-sm">
                            <option value="">Auto-match or use first active seller</option>
                            @foreach(($importSellers ?? collect()) as $impSeller)
                                @php
                                    $impSellerName = $impSeller->businessDetail?->business_name ?? $impSeller->user?->name ?? ('Seller #' . $impSeller->id);
                                @endphp
                                <option value="{{ $impSeller->id }}">{{ $impSellerName }} ({{ $impSeller->seller_code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label small fw-bold text-dark">Or Paste CSV Data Directly</label>
                        <textarea name="csv_text" rows="5" class="form-control form-control-sm font-monospace" placeholder="title,category,level,language,price,discount_price,status&#10;Python Mastery,Development,Beginner,English,4999,1499,approved"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Import Courses Now
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- SUPER ADMIN ONLY: FULL COURSE PREVIEW MODAL    -->
<!-- ============================================== -->
<div class="modal fade" id="adminCoursePreviewModal" tabindex="-1" aria-labelledby="adminCoursePreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white px-4 py-3 border-0">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-primary"><i class="fa-solid fa-shield-halved me-1"></i> Super Admin Course Preview</span>
                    <h5 class="modal-title fw-bold mb-0 fs-6" id="adminCoursePreviewModalLabel">Course Preview</h5>
                    <span class="badge" id="previewModalStatusBadge">Pending</span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 bg-light">
                <div id="previewModalLifecycleAlert" class="px-4 py-2 small fw-semibold border-bottom d-none"></div>

                <div class="bg-white border-bottom p-4">
                    <div class="row g-4 align-items-center">
                        <div class="col-md-4">
                            <img id="previewModalBanner" src="" alt="Course Banner" class="w-100 rounded-3 border object-fit-cover" style="height: 200px;">
                        </div>
                        <div class="col-md-8">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="previewModalCategory">Category</span>
                                <span class="badge bg-light text-dark border" id="previewModalLevel">Level</span>
                                <span class="badge bg-light text-dark border" id="previewModalLanguage">Language</span>
                                <span class="badge bg-light text-dark border" id="previewModalCode">ID</span>
                            </div>
                            <h3 class="fw-bold text-dark mb-2" id="previewModalTitle">Course Title</h3>
                            <p class="text-muted mb-3" id="previewModalShortDesc">Short summary...</p>

                            <div class="d-flex flex-wrap align-items-center gap-4">
                                <div>
                                    <span class="text-muted small d-block">Pricing</span>
                                    <span class="h4 fw-bold text-dark mb-0" id="previewModalPrice">₹0</span>
                                    <span class="text-muted text-decoration-line-through ms-1 small" id="previewModalOrigPrice"></span>
                                </div>
                                <div class="border-start ps-3">
                                    <span class="text-muted small d-block">Submitted Date</span>
                                    <span class="fw-semibold text-dark small" id="previewModalSubmittedAt">—</span>
                                </div>
                                <div class="border-start ps-3">
                                    <span class="text-muted small d-block">Approved Date</span>
                                    <span class="fw-semibold text-success small" id="previewModalApprovedAt">—</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-4">
                    <div class="row g-4">
                        <div class="col-lg-8">
                            <div class="card border-0 shadow-sm rounded-4 mb-4">
                                <div class="card-body p-4">
                                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-align-left text-primary me-2"></i>Full Course Description</h6>
                                    <div id="previewModalFullDesc" class="text-secondary small" style="line-height: 1.7; white-space: pre-line;"></div>
                                    <div id="previewModalVideoWrap" class="mt-3 pt-3 border-top d-none">
                                        <span class="small fw-bold text-dark me-2"><i class="fa-solid fa-video text-danger me-1"></i>Intro / Demo Video:</span>
                                        <a id="previewModalVideoUrl" href="#" target="_blank" class="btn btn-sm btn-outline-danger">Watch Uploaded Video</a>
                                    </div>
                                </div>
                            </div>

                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list-check text-primary me-2"></i>Complete Course Curriculum</h6>
                                        <span class="badge bg-primary-subtle text-primary" id="previewModalLectureCount">0 Lectures</span>
                                    </div>
                                    <div id="previewModalCurriculum" class="d-flex flex-column gap-3"></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4 mb-3">
                                <div class="card-body p-3">
                                    <h6 class="fw-bold text-dark mb-3">Seller / Instructor Details</h6>
                                    <div class="d-flex align-items-center gap-3 mb-3">
                                        <img id="previewModalSellerLogo" src="" alt="" class="rounded-circle border" style="width: 44px; height: 44px; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold text-dark small" id="previewModalSellerName">Seller</div>
                                            <div class="text-muted" style="font-size: 0.75rem;" id="previewModalSellerMeta">Code · City</div>
                                        </div>
                                    </div>
                                    <ul class="list-unstyled mb-0 small text-secondary d-flex flex-column gap-2 border-top pt-2">
                                        <li class="d-flex justify-content-between"><span>Mode:</span><strong class="text-dark" id="previewModalMode">Online</strong></li>
                                        <li class="d-flex justify-content-between"><span>Duration:</span><strong class="text-dark" id="previewModalDuration">—</strong></li>
                                        <li class="d-flex justify-content-between"><span>Access Type:</span><strong class="text-dark" id="previewModalAccess">—</strong></li>
                                        <li class="d-flex justify-content-between"><span>Certificate:</span><strong class="text-success" id="previewModalCertificate">Yes</strong></li>
                                        <li class="d-flex justify-content-between"><span>Q&amp;A Enabled:</span><strong class="text-dark" id="previewModalQa">Yes</strong></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top px-4 py-3 justify-content-between">
                <a id="previewModalPublicBtn" href="#" target="_blank" class="btn btn-outline-secondary btn-sm">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Public Page
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-danger btn-sm px-3 fw-bold" onclick="openRejectCourseModal(window.currentPreviewCourse)">
                        <i class="fa-solid fa-xmark me-1"></i> Reject with Reason
                    </button>
                    <form id="previewModalApproveForm" method="POST" action="">
                        @csrf
                        <input type="hidden" name="source" id="previewModalApproveSource" value="modern">
                        <button type="submit" class="btn btn-success btn-sm px-4 fw-bold">
                            <i class="fa-solid fa-check me-1"></i> Approve &amp; Publish Live
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- REJECT COURSE WITH REASON MODAL                -->
<!-- ============================================== -->
<div class="modal fade" id="rejectCourseModal" tabindex="-1" aria-labelledby="rejectCourseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form id="rejectCourseModalForm" method="POST" action="">
                @csrf
                <input type="hidden" name="source" id="rejectModalSource" value="modern">
                <div class="modal-header border-bottom px-4 py-3 bg-danger-subtle">
                    <div>
                        <h5 class="modal-title fw-bold text-danger-emphasis mb-0" id="rejectCourseModalLabel">
                            <i class="fa-solid fa-circle-xmark me-2"></i>Reject Course &amp; Specify Reason
                        </h5>
                        <small class="text-danger-emphasis" id="rejectModalCourseTitle">Course Title</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <label class="form-label small fw-bold text-dark">Quick Rejection Reasons</label>
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="setRejectPreset('Incomplete curriculum or missing video lectures.')">Incomplete Syllabus</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="setRejectPreset('Video/audio quality or thumbnail does not meet marketplace standards.')">Low Media Quality</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="setRejectPreset('Course title or description is unclear or incomplete.')">Incomplete Description</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="setRejectPreset('Pricing or discount information is inaccurate.')">Pricing Mismatch</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="setRejectPreset('Course violates Digital Class marketplace content guidelines.')">Policy Violation</button>
                    </div>

                    <label for="rejectReasonInput" class="form-label small fw-bold text-dark">Reason for Rejection <span class="text-danger">*</span></label>
                    <textarea name="reason" id="rejectReasonInput" rows="4" class="form-control" required minlength="5" placeholder="Clearly explain to the seller why this course was rejected and what needs to be fixed..."></textarea>
                    <div class="form-text small">This exact reason is immediately shown to the seller on their My Courses dashboard.</div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light btn-sm border px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4 fw-bold">
                        <i class="fa-solid fa-paper-plane me-1"></i> Reject Course
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    window.currentInspectedCourse = @json($firstCourse);
    window.currentPreviewCourse = window.currentInspectedCourse;

    function escapeCourseHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function adminCoursesJumpToPage(rawVal, maxPages) {
        let p = parseInt(rawVal, 10);
        if (isNaN(p) || p < 1) p = 1;
        if (maxPages && p > maxPages) p = maxPages;
        const url = new URL(window.location.href);
        url.searchParams.set('page', p);
        window.location.href = url.toString();
    }

    function switchInspectorTab(tab, linkEl) {
        document.querySelectorAll('.inspector-nav-link').forEach(el => el.classList.remove('active'));
        if (linkEl) linkEl.classList.add('active');
        ['inspTabOverview', 'inspTabCurriculum', 'inspTabDescription'].forEach(id => {
            document.getElementById(id)?.classList.add('d-none');
        });
        const targetId = tab === 'curriculum' ? 'inspTabCurriculum' : (tab === 'description' ? 'inspTabDescription' : 'inspTabOverview');
        document.getElementById(targetId)?.classList.remove('d-none');
    }

    function inspectCourse(c, rowEl) {
        if (!c) return;
        window.currentInspectedCourse = c;

        if (rowEl) {
            document.querySelectorAll('.course-table-row').forEach(r => r.classList.remove('active-row'));
            rowEl.classList.add('active-row');
        }

        document.getElementById('inspBanner').src = c.banner;
        document.getElementById('inspCourseTitle').innerText = c.title;
        document.getElementById('inspCourseStatus').innerText = c.status;
        document.getElementById('inspCourseMeta').innerText = 'ID: ' + c.code + ' | Listed by: ' + c.seller_name;

        const pubBtn = document.getElementById('inspViewCourseBtn');
        if (pubBtn) {
            pubBtn.href = c.view_url || ('/course/' + c.slug);
            const isLive = ['active', 'approved'].includes(String(c.status || '').toLowerCase());
            pubBtn.classList.toggle('disabled', !isLive);
        }

        document.getElementById('inspEnrollments').innerText = parseInt(c.enrollments || 0, 10).toLocaleString();
        document.getElementById('inspRevenue').innerText = c.total_revenue || '₹0';
        document.getElementById('inspRating').innerHTML = '<i class="fa-solid fa-star fs-8"></i> ' + parseFloat(c.rating || 0).toFixed(1) + ' (' + (c.reviews_count || 0) + ')';
        document.getElementById('inspViews').innerText = c.course_views || '0';

        document.getElementById('infoTitle').innerText = c.title;
        document.getElementById('infoSubmittedAt').innerText = c.submitted_at || '—';
        document.getElementById('infoApprovedAt').innerText = c.approved_at || '—';
        document.getElementById('infoCategory').innerText = c.category;
        document.getElementById('infoSubCategory').innerText = c.sub_category || c.category;
        document.getElementById('infoLevel').innerText = c.level;
        document.getElementById('infoLanguage').innerText = c.language;
        document.getElementById('infoPrice').innerText = parseFloat(c.price || 0) <= 0 ? 'Free' : ('₹' + parseInt(c.price, 10).toLocaleString());
        document.getElementById('infoDiscPrice').innerText = parseFloat(c.discount_price || 0) > parseFloat(c.price || 0) ? ('₹' + parseInt(c.discount_price, 10).toLocaleString()) : '—';
        document.getElementById('infoDuration').innerText = c.duration;
        document.getElementById('infoCertificate').innerText = c.certificate;
        document.getElementById('infoMode').innerText = c.mode;

        const rejBox = document.getElementById('inspRejectionBox');
        const rejTxt = document.getElementById('inspRejectionReasonText');
        if (rejBox && rejTxt) {
            const isRej = String(c.status || '').toLowerCase() === 'rejected' && Boolean(c.rejection_reason);
            rejBox.classList.toggle('d-none', !isRej);
            rejTxt.innerText = c.rejection_reason || '';
        }

        const tagsBox = document.getElementById('inspTagsBox');
        tagsBox.innerHTML = '';
        if (c.tags && Array.isArray(c.tags)) {
            c.tags.forEach(t => {
                const badge = document.createElement('span');
                badge.className = 'badge bg-primary-subtle text-primary border border-primary-subtle fs-8';
                badge.innerText = t;
                tagsBox.appendChild(badge);
            });
        }

        const currBox = document.getElementById('inspCurriculumList');
        if (currBox) {
            const items = Array.isArray(c.curriculum) ? c.curriculum : [];
            if (items.length === 0) {
                currBox.innerHTML = '<div class="text-muted small py-3 text-center border rounded-3 bg-light">No curriculum lectures uploaded for this course yet.</div>';
            } else {
                currBox.innerHTML = items.map(item => `
                    <div class="border rounded-3 p-2 bg-light">
                        <div class="text-muted fs-8">${escapeCourseHtml(item.section_title || 'Module')}</div>
                        <div class="fw-semibold text-dark">${escapeCourseHtml(item.lecture_title || 'Lecture')}</div>
                        <div class="text-muted fs-8">${escapeCourseHtml(item.duration || 'Self-paced')}</div>
                    </div>
                `).join('');
            }
        }

        document.getElementById('inspShortDescBox').innerText = c.short_description || 'No short description provided.';
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = c.description || c.short_description || 'No full description provided.';
        document.getElementById('inspFullDescBox').innerText = tempDiv.textContent || tempDiv.innerText || 'No full description provided.';
        const vidWrap = document.getElementById('inspVideoPreviewLinkWrap');
        const vidLink = document.getElementById('inspVideoPreviewLink');
        if (vidWrap && vidLink) {
            if (c.video_url) {
                vidWrap.classList.remove('d-none');
                vidLink.href = c.video_url;
            } else {
                vidWrap.classList.add('d-none');
            }
        }

        const approveForm = document.getElementById('inspCourseApproveForm');
        if (approveForm) approveForm.action = `/admin/catalog/courses/${c.id}/approve`;
        const approveSource = document.getElementById('inspApproveSource');
        if (approveSource) approveSource.value = c.source || 'modern';
    }

    function openAdminCoursePreview(c) {
        const course = c || window.currentInspectedCourse;
        if (!course) return;
        window.currentPreviewCourse = course;

        document.getElementById('adminCoursePreviewModalLabel').innerText = course.title;
        const stLower = String(course.status || 'pending').toLowerCase();
        const stBadge = document.getElementById('previewModalStatusBadge');
        stBadge.innerText = course.status;
        stBadge.className = 'badge ' + (['active', 'approved'].includes(stLower) ? 'bg-success' : (stLower === 'rejected' ? 'bg-danger' : 'bg-warning text-dark'));

        const alertEl = document.getElementById('previewModalLifecycleAlert');
        if (stLower === 'pending') {
            alertEl.className = 'px-4 py-2 small fw-semibold border-bottom bg-warning-subtle text-warning-emphasis';
            alertEl.innerHTML = '<i class="fa-solid fa-lock me-1"></i> Pending Approval: This full course preview is visible inside Super Admin only until approved.';
        } else if (stLower === 'rejected') {
            alertEl.className = 'px-4 py-2 small fw-semibold border-bottom bg-danger-subtle text-danger-emphasis';
            alertEl.innerHTML = '<i class="fa-solid fa-circle-exclamation me-1"></i> Rejected Reason: ' + escapeCourseHtml(course.rejection_reason || 'Does not meet marketplace quality guidelines.');
        } else {
            alertEl.className = 'px-4 py-2 small fw-semibold border-bottom bg-success-subtle text-success-emphasis';
            alertEl.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Approved &amp; Live on Digital Class Marketplace (Approved on ' + escapeCourseHtml(course.approved_at || '—') + ')';
        }

        document.getElementById('previewModalBanner').src = course.banner || course.thumbnail;
        document.getElementById('previewModalCategory').innerText = course.category;
        document.getElementById('previewModalLevel').innerText = course.level;
        document.getElementById('previewModalLanguage').innerText = course.language;
        document.getElementById('previewModalCode').innerText = course.code;
        document.getElementById('previewModalTitle').innerText = course.title;
        document.getElementById('previewModalShortDesc').innerText = course.short_description || 'No short summary provided.';
        document.getElementById('previewModalPrice').innerText = parseFloat(course.price || 0) <= 0 ? 'Free' : ('₹' + parseInt(course.price, 10).toLocaleString());
        document.getElementById('previewModalOrigPrice').innerText = parseFloat(course.discount_price || 0) > parseFloat(course.price || 0) ? ('₹' + parseInt(course.discount_price, 10).toLocaleString()) : '';
        document.getElementById('previewModalSubmittedAt').innerText = course.submitted_at || '—';
        document.getElementById('previewModalApprovedAt').innerText = course.approved_at || '—';

        const descDiv = document.createElement('div');
        descDiv.innerHTML = course.description || course.short_description || 'No detailed description provided.';
        document.getElementById('previewModalFullDesc').innerText = descDiv.textContent || descDiv.innerText || 'No detailed description provided.';

        const vidWrap = document.getElementById('previewModalVideoWrap');
        const vidUrl = document.getElementById('previewModalVideoUrl');
        if (course.video_url) {
            vidWrap.classList.remove('d-none');
            vidUrl.href = course.video_url;
        } else {
            vidWrap.classList.add('d-none');
        }

        const curr = Array.isArray(course.curriculum) ? course.curriculum : [];
        document.getElementById('previewModalLectureCount').innerText = curr.length + ' Lectures';
        const currEl = document.getElementById('previewModalCurriculum');
        if (curr.length === 0) {
            currEl.innerHTML = '<div class="alert alert-light border small text-muted mb-0">No sections or video lectures attached yet.</div>';
        } else {
            const grouped = {};
            curr.forEach(item => {
                const sec = item.section_title || 'Course Curriculum';
                if (!grouped[sec]) grouped[sec] = [];
                grouped[sec].push(item);
            });
            currEl.innerHTML = Object.entries(grouped).map(([sec, lecs]) => `
                <div class="border rounded-3 overflow-hidden">
                    <div class="bg-light px-3 py-2 fw-bold text-dark small border-bottom d-flex justify-content-between">
                        <span>${escapeCourseHtml(sec)}</span>
                        <span class="text-muted fw-normal">${lecs.length} lecture(s)</span>
                    </div>
                    <div class="divide-y">
                        ${lecs.map(l => `
                            <div class="px-3 py-2 bg-white border-bottom d-flex justify-content-between align-items-center small">
                                <span><i class="fa-regular fa-circle-play text-primary me-2"></i>${escapeCourseHtml(l.lecture_title)}</span>
                                <span class="text-muted fs-8">${escapeCourseHtml(l.duration || 'Self-paced')}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `).join('');
        }

        document.getElementById('previewModalSellerLogo').src = course.seller_logo;
        document.getElementById('previewModalSellerName').innerText = course.seller_name;
        document.getElementById('previewModalSellerMeta').innerText = (course.seller_code || '') + ' · ' + (course.seller_city || '');
        document.getElementById('previewModalMode').innerText = course.mode || 'Online';
        document.getElementById('previewModalDuration').innerText = course.duration || 'Self-paced';
        document.getElementById('previewModalAccess').innerText = course.access_type || 'Lifetime Access';
        document.getElementById('previewModalCertificate').innerText = course.certificate || 'Yes';
        document.getElementById('previewModalQa').innerText = course.qa_enabled === false ? 'No' : 'Yes';

        const pubLink = document.getElementById('previewModalPublicBtn');
        pubLink.href = course.view_url || ('/course/' + course.slug);
        pubLink.classList.toggle('d-none', !['active', 'approved'].includes(stLower));

        document.getElementById('previewModalApproveForm').action = `/admin/catalog/courses/${course.id}/approve`;
        document.getElementById('previewModalApproveSource').value = course.source || 'modern';

        const modalEl = document.getElementById('adminCoursePreviewModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function openRejectCourseModal(c) {
        const course = c || window.currentInspectedCourse;
        if (!course) return;
        const previewModalEl = document.getElementById('adminCoursePreviewModal');
        const previewInstance = bootstrap.Modal.getInstance(previewModalEl);
        if (previewInstance) previewInstance.hide();

        document.getElementById('rejectCourseModalForm').action = `/admin/catalog/courses/${course.id}/reject`;
        document.getElementById('rejectModalSource').value = course.source || 'modern';
        document.getElementById('rejectModalCourseTitle').innerText = `${course.title} (${course.code})`;
        document.getElementById('rejectReasonInput').value = course.rejection_reason || '';

        const modalEl = document.getElementById('rejectCourseModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function setRejectPreset(text) {
        const box = document.getElementById('rejectReasonInput');
        if (box) {
            box.value = text;
            box.focus();
        }
    }
</script>
@endsection
