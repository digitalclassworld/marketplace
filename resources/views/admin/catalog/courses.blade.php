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
                            <td>
                                <span class="fw-semibold text-dark">{{ number_format($c['enrollments']) }}</span>
                            </td>
                            <td>
                                <span class="text-warning fw-semibold small">
                                    <i class="fa-solid fa-star"></i> {{ number_format($c['rating'], 1) }}
                                    <span class="text-muted fw-normal">({{ $c['reviews_count'] }})</span>
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $statusBadge }} fs-8">{{ $c['status'] }}</span>
                            </td>
                            <td class="text-end" onclick="event.stopPropagation();">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border-0 py-0 px-2" type="button" data-bs-toggle="dropdown">
                                        <i class="fa-solid fa-ellipsis"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 small">
                                        <li><a class="dropdown-item" href="{{ $c['view_url'] ?? route('course.show', $c['slug']) }}" target="_blank"><i class="fa-regular fa-eye me-2 text-primary"></i> View Course Page</a></li>
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="inspectCourse({{ json_encode($c) }})"><i class="fa-solid fa-sliders me-2 text-info"></i> Course Details</a></li>
                                        @if(strtolower($c['status']) === 'pending')
                                            <li>
                                                <form action="{{ route('admin.catalog.courses.approve', $c['id']) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="source" value="{{ $c['source'] ?? 'modern' }}">
                                                    <button type="submit" class="dropdown-item text-success"><i class="fa-solid fa-check me-2"></i> Approve Listing</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form action="{{ route('admin.catalog.courses.reject', $c['id']) }}" method="POST">
                                                    @csrf
                                                    <input type="hidden" name="source" value="{{ $c['source'] ?? 'modern' }}">
                                                    <button type="submit" class="dropdown-item text-danger"><i class="fa-solid fa-xmark me-2"></i> Reject Listing</button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center py-4 text-muted">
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
                <a id="inspViewCourseBtn" href="{{ $firstCourse['view_url'] ?? route('course.show', $firstCourse['slug'] ?? 'digital-marketing-mastery') }}" target="_blank" class="btn btn-primary btn-sm flex-grow-1 fw-bold fs-8">
                    View Course
                </a>
                <button type="button" class="btn btn-outline-secondary btn-sm flex-grow-1 fw-bold fs-8" onclick="alert('Course editor opened.')">
                    Edit Course
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm p-1 px-2" title="More Actions">
                    <i class="fa-solid fa-ellipsis"></i>
                </button>
            </div>
        </div>

        <!-- Inspector Tabs -->
        <div class="inspector-nav-tabs">
            <a href="javascript:void(0)" class="inspector-nav-link active">Overview</a>
            <a href="javascript:void(0)" class="inspector-nav-link">Curriculum</a>
            <a href="javascript:void(0)" class="inspector-nav-link">Reviews</a>
            <a href="javascript:void(0)" class="inspector-nav-link">Enrolled Students</a>
        </div>

        <div class="p-3">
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
                <span class="fw-bold text-dark fs-7">Course Information</span>
                <button type="button" class="btn btn-sm btn-light border py-0 px-2 fs-8 fw-semibold" onclick="alert('Edit Course Info')">
                    <i class="fa-solid fa-pen fs-8 me-1"></i> Edit
                </button>
            </div>

            <div class="border rounded-3 p-2 bg-light mb-3" style="font-size: 0.76rem;">
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span class="text-muted">Title</span>
                    <span class="fw-semibold text-dark" id="infoTitle">{{ $firstCourse['title'] }}</span>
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
                    <form id="inspCourseRejectForm" method="POST" action="{{ route('admin.catalog.courses.reject', $firstCourse['id'] ?? 1) }}" class="d-inline flex-fill">
                        @csrf
                        <input type="hidden" name="source" id="inspRejectSource" value="{{ $firstCourse['source'] ?? 'modern' }}">
                        <button type="submit" class="btn btn-sm btn-outline-danger fw-bold w-100 rounded-start-0">
                            <i class="fa-solid fa-xmark me-1"></i> Reject
                        </button>
                    </form>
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

@endsection

@section('scripts')
<script>
    function adminCoursesJumpToPage(rawVal, maxPages) {
        let p = parseInt(rawVal, 10);
        if (isNaN(p) || p < 1) p = 1;
        if (maxPages && p > maxPages) p = maxPages;
        const url = new URL(window.location.href);
        url.searchParams.set('page', p);
        window.location.href = url.toString();
    }

    function inspectCourse(c, rowEl) {
        if (rowEl) {
            document.querySelectorAll('.course-table-row').forEach(r => r.classList.remove('active-row'));
            rowEl.classList.add('active-row');
        }

        document.getElementById('inspBanner').src = c.banner;
        document.getElementById('inspCourseTitle').innerText = c.title;
        document.getElementById('inspCourseStatus').innerText = c.status;
        document.getElementById('inspCourseMeta').innerText = 'ID: ' + c.code + ' | Listed by: ' + c.seller_name;
        document.getElementById('inspViewCourseBtn').href = c.view_url || ('/course/' + c.slug);
        document.getElementById('inspEnrollments').innerText = parseInt(c.enrollments).toLocaleString();
        document.getElementById('inspRevenue').innerText = c.total_revenue || '₹0';
        document.getElementById('inspRating').innerHTML = '<i class="fa-solid fa-star fs-8"></i> ' + parseFloat(c.rating).toFixed(1) + ' (' + c.reviews_count + ')';
        document.getElementById('inspViews').innerText = c.course_views || '5,000';

        document.getElementById('infoTitle').innerText = c.title;
        document.getElementById('infoCategory').innerText = c.category;
        document.getElementById('infoSubCategory').innerText = c.sub_category || c.category;
        document.getElementById('infoLevel').innerText = c.level;
        document.getElementById('infoLanguage').innerText = c.language;
        document.getElementById('infoPrice').innerText = parseFloat(c.price || 0) <= 0 ? 'Free' : ('₹' + parseInt(c.price, 10).toLocaleString());
        document.getElementById('infoDiscPrice').innerText = parseFloat(c.discount_price || 0) > parseFloat(c.price || 0) ? ('₹' + parseInt(c.discount_price, 10).toLocaleString()) : '—';
        document.getElementById('infoDuration').innerText = c.duration;
        document.getElementById('infoCertificate').innerText = c.certificate;
        document.getElementById('infoMode').innerText = c.mode;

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

        const approveForm = document.getElementById('inspCourseApproveForm');
        if (approveForm) approveForm.action = `/admin/catalog/courses/${c.id}/approve`;
        const approveSource = document.getElementById('inspApproveSource');
        if (approveSource) approveSource.value = c.source || 'modern';
        const rejectForm = document.getElementById('inspCourseRejectForm');
        if (rejectForm) rejectForm.action = `/admin/catalog/courses/${c.id}/reject`;
        const rejectSource = document.getElementById('inspRejectSource');
        if (rejectSource) rejectSource.value = c.source || 'modern';
    }
</script>
@endsection
