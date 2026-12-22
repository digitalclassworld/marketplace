@extends('admin.layouts.admin')

@section('title', 'Users & Members - Super Admin Dashboard')

@section('styles')
<style>
    /* Metric Cards Row */
    .metric-cards-scroll-wrap {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 0.75rem;
        margin-bottom: 1.5rem;
    }

    .user-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.85rem 0.95rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        transition: all 0.2s ease;
        cursor: pointer;
        position: relative;
        text-align: left;
    }

    .user-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.1);
        border-color: #93c5fd;
    }
    .user-stat-card.active-kpi {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
        background: #f8faff;
    }
    .kpi-open-hint {
        margin-left: auto;
        font-size: 0.68rem;
        color: #94a3b8;
        transition: color 0.2s;
    }
    .user-stat-card:hover .kpi-open-hint {
        color: #2563eb;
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
    .icon-purple { background: #f3e8ff; color: #9333ea; }
    .icon-orange { background: #fff7ed; color: #ea580c; }
    .icon-cyan { background: #e0f2fe; color: #0284c7; }
    .icon-green { background: #f0fdf4; color: #16a34a; }
    .icon-emerald { background: #ecfdf5; color: #059669; }
    .icon-pink { background: #fdf2f8; color: #db2777; }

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
    .user-filter-tabs-bar {
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 1.15rem;
        display: flex;
        gap: 1.5rem;
        overflow-x: auto;
    }

    .user-tab-btn {
        padding: 0.65rem 0.2rem;
        font-size: 0.85rem;
        font-weight: 600;
        color: #64748b;
        text-decoration: none;
        position: relative;
        white-space: nowrap;
        transition: all 0.2s;
    }

    .user-tab-btn:hover,
    .user-tab-btn.active {
        color: #0066ff;
    }

    .user-tab-btn.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 2px;
        background: #0066ff;
        border-radius: 999px;
    }

    /* Filter Toolbar */
    .users-filter-toolbar {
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

    .search-user-input-box {
        position: relative;
        flex: 1 1 240px;
    }

    .search-user-input-box input {
        width: 100%;
        padding: 0.4rem 0.75rem 0.4rem 2.1rem;
        font-size: 0.82rem;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        outline: none;
        transition: all 0.2s;
    }

    .search-user-input-box input:focus {
        border-color: #0066ff;
        box-shadow: 0 0 0 2px rgba(0, 102, 255, 0.1);
    }

    .search-user-input-box i {
        position: absolute;
        left: 9px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 0.8rem;
        color: #94a3b8;
    }

    /* Main Table & Inspector Split */
    .users-workspace-grid {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 1.25rem;
        align-items: start;
    }

    .users-table-container {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
    }
    .users-table-container .dropdown-menu {
        z-index: 1085;
    }

    .users-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 0.8rem;
    }

    .users-table th {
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

    .users-table td {
        padding: 0.75rem 0.85rem;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }

    .user-table-row {
        cursor: pointer;
        transition: background-color 0.15s ease;
    }

    .user-table-row:hover {
        background-color: #f8fafc;
    }

    .user-table-row.active-row {
        background-color: #eff6ff !important;
    }

    .user-avatar-xs {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
    }

    /* Type Badges */
    .badge-type-pill {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.2rem 0.55rem;
        border-radius: 999px;
        white-space: nowrap;
    }

    .badge-type-student { background: #e0f2fe; color: #0369a1; }
    .badge-type-professional { background: #f3e8ff; color: #7e22ce; }
    .badge-type-institute { background: #eff6ff; color: #1d4ed8; }
    .badge-type-seller { background: #ffedd5; color: #c2410c; }

    /* Status Badges */
    .badge-status-pill {
        font-size: 0.68rem;
        font-weight: 700;
        padding: 0.18rem 0.5rem;
        border-radius: 6px;
    }

    .badge-status-active { background: #dcfce7; color: #15803d; }
    .badge-status-pending { background: #fef3c7; color: #b45309; }
    .badge-status-inactive { background: #fee2e2; color: #b91c1c; }

    /* Custom Users Pagination */
    .users-pagination-links nav > div:first-child {
        display: none !important;
    }
    .users-pagination-links .pagination {
        margin-bottom: 0;
    }
    .users-pagination-links .page-link {
        padding: 0.25rem 0.55rem;
        font-size: 0.78rem;
        border-radius: 6px;
        margin: 0 1px;
    }

    /* Right-side Inspector Panel */
    .user-inspector-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
        position: sticky;
        top: 85px;
    }

    .inspector-header {
        padding: 1.15rem 1.15rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
    }

    .inspector-avatar-box {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .inspector-avatar-img {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    .inspector-tabs-nav {
        display: flex;
        border-bottom: 1px solid #f1f5f9;
        padding: 0 1.15rem;
        gap: 1rem;
        background: #f8fafc;
    }

    .inspector-tab-link {
        padding: 0.55rem 0.15rem;
        font-size: 0.75rem;
        font-weight: 700;
        color: #64748b;
        text-decoration: none;
        position: relative;
    }

    .inspector-tab-link.active {
        color: #0066ff;
    }

    .inspector-tab-link.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        right: 0;
        height: 2px;
        background: #0066ff;
        border-radius: 999px;
    }

    .inspector-body-content {
        padding: 1.15rem;
    }

    .info-field-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.35rem 0;
        font-size: 0.76rem;
    }

    .info-field-row .lbl {
        color: #64748b;
        font-weight: 500;
    }

    .info-field-row .val {
        color: #0f172a;
        font-weight: 600;
        text-align: right;
    }

    .recent-order-pill {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.5rem 0.65rem;
        margin-bottom: 0.45rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.74rem;
    }

    /* Action Buttons in Inspector */
    .inspector-actions-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.45rem;
        margin-top: 1rem;
    }

    .inspector-actions-grid .btn {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 0.45rem 0.5rem;
        border-radius: 8px;
    }

    /* Dynamic Inspector Components */
    .inspector-tab-pane {
        animation: fadeIn 0.2s ease-in-out;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(4px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .user-timeline-item {
        position: relative;
        padding-left: 2rem;
        padding-bottom: 1.15rem;
    }
    .user-timeline-item:not(:last-child)::before {
        content: '';
        position: absolute;
        left: 0.65rem;
        top: 1.4rem;
        bottom: 0;
        width: 2px;
        background: #e2e8f0;
    }
    .user-timeline-icon {
        position: absolute;
        left: 0;
        top: 0;
        width: 1.35rem;
        height: 1.35rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.65rem;
    }
    .user-order-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.65rem 0.75rem;
        margin-bottom: 0.5rem;
        transition: all 0.15s ease-in-out;
    }
    .user-order-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 2px 6px rgba(0,0,0,0.04);
    }
    .user-review-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.65rem 0.75rem;
        margin-bottom: 0.5rem;
    }
    .user-note-card {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 8px;
        padding: 0.6rem 0.75rem;
        margin-bottom: 0.5rem;
    }

    @media (max-width: 1199px) {
        .metric-cards-scroll-wrap {
            grid-template-columns: repeat(4, 1fr);
        }
        .users-workspace-grid {
            grid-template-columns: 1fr;
        }
        .user-inspector-panel {
            position: static;
        }
    }

    @media (max-width: 767px) {
        .metric-cards-scroll-wrap {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>
@endsection

@section('content')

<!-- ============================================== -->
<!-- PAGE HEADER WITH ACTIONS                       -->
<!-- ============================================== -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 fw-bold text-dark mb-1">Users &amp; Members</h1>
        <p class="text-secondary small mb-0">
            Manage all platform users including students, professionals, businesses and institute representatives.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
        <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-bold" onclick="alert('Import users CSV wizard will open.')">
            <i class="fa-solid fa-download me-1"></i> Import Users
        </button>
        <a href="{{ route('admin.users.export') }}" class="btn btn-outline-secondary btn-sm px-3 fw-bold">
            <i class="fa-solid fa-upload me-1"></i> Export
        </a>
        <button type="button" class="btn btn-primary btn-sm px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fa-solid fa-plus me-1"></i> Add User
        </button>
    </div>
</div>

<!-- ============================================== -->
<!-- 7 METRIC CARDS ROW                             -->
<!-- ============================================== -->
<div class="metric-cards-scroll-wrap">
    <!-- 1. Total Users -->
    <div class="user-stat-card {{ ($currentTab === 'all' && empty($selectedStatus)) ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="all" onclick="openUsersKpiModal('all')" onkeydown="if(event.key==='Enter') openUsersKpiModal('all')">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-blue">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="stat-card-title">Total Users</div>
            <i class="fa-solid fa-up-right-from-square kpi-open-hint" title="View related data"></i>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['total_users'] }}</span>
            <span class="stat-trend-tag trend-up"><i class="fa-solid fa-arrow-up"></i> {{ $stats['users_growth'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['users_sub'] }}</div>
    </div>

    <!-- 2. Students -->
    <div class="user-stat-card {{ $currentTab === 'students' ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="students" onclick="openUsersKpiModal('students')" onkeydown="if(event.key==='Enter') openUsersKpiModal('students')">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-purple">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div class="stat-card-title">Students</div>
            <i class="fa-solid fa-up-right-from-square kpi-open-hint" title="View related data"></i>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['students'] }}</span>
            <span class="stat-trend-tag trend-up"><i class="fa-solid fa-arrow-up"></i> {{ $stats['students_growth'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['students_sub'] }}</div>
    </div>

    <!-- 3. Professionals -->
    <div class="user-stat-card {{ $currentTab === 'professionals' ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="professionals" onclick="openUsersKpiModal('professionals')" onkeydown="if(event.key==='Enter') openUsersKpiModal('professionals')">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-orange">
                <i class="fa-solid fa-briefcase"></i>
            </div>
            <div class="stat-card-title">Professionals</div>
            <i class="fa-solid fa-up-right-from-square kpi-open-hint" title="View related data"></i>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['professionals'] }}</span>
            <span class="stat-trend-tag trend-up"><i class="fa-solid fa-arrow-up"></i> {{ $stats['professionals_growth'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['professionals_sub'] }}</div>
    </div>

    <!-- 4. Institutes -->
    <div class="user-stat-card {{ $currentTab === 'institutes' ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="institutes" onclick="openUsersKpiModal('institutes')" onkeydown="if(event.key==='Enter') openUsersKpiModal('institutes')">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-cyan">
                <i class="fa-solid fa-file-lines"></i>
            </div>
            <div class="stat-card-title">Institutes</div>
            <i class="fa-solid fa-up-right-from-square kpi-open-hint" title="View related data"></i>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['institutes'] }}</span>
            <span class="stat-trend-tag trend-up"><i class="fa-solid fa-arrow-up"></i> {{ $stats['institutes_growth'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['institutes_sub'] }}</div>
    </div>

    <!-- 5. Sellers -->
    <div class="user-stat-card {{ $currentTab === 'sellers' ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="sellers" onclick="openUsersKpiModal('sellers')" onkeydown="if(event.key==='Enter') openUsersKpiModal('sellers')">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-green">
                <i class="fa-solid fa-store"></i>
            </div>
            <div class="stat-card-title">Sellers</div>
            <i class="fa-solid fa-up-right-from-square kpi-open-hint" title="View related data"></i>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['sellers'] }}</span>
            <span class="stat-trend-tag trend-up"><i class="fa-solid fa-arrow-up"></i> {{ $stats['sellers_growth'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['sellers_sub'] }}</div>
    </div>

    <!-- 6. Active Users -->
    <div class="user-stat-card {{ strtolower((string)$selectedStatus) === 'active' ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="active" onclick="openUsersKpiModal('active')" onkeydown="if(event.key==='Enter') openUsersKpiModal('active')">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-emerald">
                <i class="fa-solid fa-user-check"></i>
            </div>
            <div class="stat-card-title">Active Users</div>
            <i class="fa-solid fa-up-right-from-square kpi-open-hint" title="View related data"></i>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['active_users'] }}</span>
            <span class="stat-trend-tag trend-up"><i class="fa-solid fa-arrow-up"></i> {{ $stats['active_growth'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['active_sub'] }}</div>
    </div>

    <!-- 7. Inactive Users -->
    <div class="user-stat-card {{ $currentTab === 'inactive' ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="inactive" onclick="openUsersKpiModal('inactive')" onkeydown="if(event.key==='Enter') openUsersKpiModal('inactive')">
        <div class="stat-card-header">
            <div class="stat-card-icon icon-pink">
                <i class="fa-solid fa-user-xmark"></i>
            </div>
            <div class="stat-card-title">Inactive Users</div>
            <i class="fa-solid fa-up-right-from-square kpi-open-hint" title="View related data"></i>
        </div>
        <div class="stat-card-num-row">
            <span class="stat-main-number">{{ $stats['inactive_users'] }}</span>
            <span class="stat-trend-tag trend-down"><i class="fa-solid fa-arrow-down"></i> {{ $stats['inactive_growth'] }}</span>
        </div>
        <div class="stat-sub-text">{{ $stats['inactive_sub'] }}</div>
    </div>
</div>

<!-- ============================================== -->
<!-- FILTER TABS                                    -->
<!-- ============================================== -->
<div class="user-filter-tabs-bar" data-live-sync="users-tabs">
    <a href="{{ route('admin.users.index', ['tab' => 'all']) }}" class="user-tab-btn {{ $currentTab === 'all' ? 'active' : '' }}">
        All Users ({{ $stats['total_users'] }})
    </a>
    <a href="{{ route('admin.users.index', ['tab' => 'students']) }}" class="user-tab-btn {{ $currentTab === 'students' ? 'active' : '' }}">
        Students ({{ $stats['students'] }})
    </a>
    <a href="{{ route('admin.users.index', ['tab' => 'professionals']) }}" class="user-tab-btn {{ $currentTab === 'professionals' ? 'active' : '' }}">
        Professionals ({{ $stats['professionals'] }})
    </a>
    <a href="{{ route('admin.users.index', ['tab' => 'institutes']) }}" class="user-tab-btn {{ $currentTab === 'institutes' ? 'active' : '' }}">
        Institutes ({{ $stats['institutes'] }})
    </a>
    <a href="{{ route('admin.users.index', ['tab' => 'sellers']) }}" class="user-tab-btn {{ $currentTab === 'sellers' ? 'active' : '' }}">
        Sellers ({{ $stats['sellers'] }})
    </a>
    <a href="{{ route('admin.users.index', ['tab' => 'inactive']) }}" class="user-tab-btn {{ $currentTab === 'inactive' ? 'active' : '' }}">
        Inactive ({{ $stats['inactive_users'] }})
    </a>
</div>

<!-- ============================================== -->
<!-- FILTER TOOLBAR                                 -->
<!-- ============================================== -->
<form action="{{ route('admin.users.index') }}" method="GET" class="users-filter-toolbar" id="usersFilterForm">
    <input type="hidden" name="tab" id="usersTabInput" value="{{ $currentTab }}">

    <!-- Search Box -->
    <div class="search-user-input-box d-flex align-items-center gap-1" style="flex: 1 1 260px;">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" name="search" value="{{ $searchQuery }}" placeholder="Search by name, email, phone, store, or ID...">
        @if(!empty($searchQuery))
            <a href="{{ route('admin.users.index', array_filter(request()->except(['search', 'q']))) }}" class="btn btn-sm btn-link text-muted px-1" title="Clear search"><i class="fa-solid fa-xmark"></i></a>
        @endif
        <button type="submit" class="btn btn-primary btn-sm fw-semibold px-2.5 flex-shrink-0">Search</button>
    </div>

    <!-- User Type -->
    <select name="user_type" class="form-select form-select-sm" style="width: auto;" onchange="if (this.value !== 'All') { document.getElementById('usersTabInput').value = 'all'; } this.form.submit()">
        <option value="All" {{ empty($selectedType) || $selectedType === 'All' ? 'selected' : '' }}>User Type</option>
        <option value="Student" {{ $selectedType === 'Student' ? 'selected' : '' }}>Student</option>
        <option value="Professional" {{ $selectedType === 'Professional' ? 'selected' : '' }}>Professional</option>
        <option value="Institute" {{ $selectedType === 'Institute' ? 'selected' : '' }}>Institute</option>
        <option value="Seller" {{ $selectedType === 'Seller' ? 'selected' : '' }}>Seller</option>
    </select>

    <!-- Status -->
    <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="if (this.value === 'Pending') { document.getElementById('usersTabInput').value = 'all'; } this.form.submit()">
        <option value="All" {{ empty($selectedStatus) || $selectedStatus === 'All' ? 'selected' : '' }}>Status</option>
        <option value="Active" {{ $selectedStatus === 'Active' ? 'selected' : '' }}>Active</option>
        <option value="Pending" {{ $selectedStatus === 'Pending' ? 'selected' : '' }}>Pending</option>
        <option value="Inactive" {{ $selectedStatus === 'Inactive' ? 'selected' : '' }}>Inactive / Blocked</option>
    </select>

    <!-- Location -->
    <select name="location" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
        <option value="All" {{ empty($selectedLoc) || $selectedLoc === 'All' ? 'selected' : '' }}>All Locations</option>
        @foreach(($locationOptions ?? ['Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Mumbai', 'Bengaluru', 'Delhi', 'Pune', 'Hyderabad']) as $locOpt)
            <option value="{{ $locOpt }}" {{ strtolower((string)$selectedLoc) === strtolower($locOpt) ? 'selected' : '' }}>{{ $locOpt }}</option>
        @endforeach
    </select>

    <!-- Joined Date Filter -->
    <select name="date_range" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
        <option value="all" {{ empty($selectedDateRange) || $selectedDateRange === 'all' ? 'selected' : '' }}>All Dates</option>
        <option value="today" {{ ($selectedDateRange ?? '') === 'today' ? 'selected' : '' }}>Today</option>
        <option value="7days" {{ ($selectedDateRange ?? '') === '7days' ? 'selected' : '' }}>Last 7 Days</option>
        <option value="30days" {{ ($selectedDateRange ?? '') === '30days' ? 'selected' : '' }}>Last 30 Days</option>
        <option value="this_month" {{ ($selectedDateRange ?? '') === 'this_month' ? 'selected' : '' }}>This Month</option>
        <option value="3months" {{ ($selectedDateRange ?? '') === '3months' ? 'selected' : '' }}>Last 3 Months</option>
    </select>

    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light border small px-3">
        Reset
    </a>
</form>

<!-- ============================================== -->
<!-- WORKSPACE: TABLE & USER INSPECTOR PANEL        -->
<!-- ============================================== -->
<div class="users-workspace-grid" id="liveSearchResults">

    <!-- LEFT: USERS DATA TABLE -->
    <div class="users-table-container">
        <div class="table-responsive">
            <table class="users-table">
                <thead>
                    <tr>
                        <th style="width: 32px;"><input type="checkbox" class="form-check-input"></th>
                        <th style="width: 36px;">#</th>
                        <th>User</th>
                        <th>Type</th>
                        <th>Contact</th>
                        <th>Location</th>
                        <th>Registered / Approved</th>
                        <th>Status</th>
                        <th>Orders/Activity</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $index => $u)
                        @php
                            $typeClass = match($u['type']) {
                                'Student' => 'badge-type-student',
                                'Professional' => 'badge-type-professional',
                                'Institute' => 'badge-type-institute',
                                default => 'badge-type-seller',
                            };

                            $statusClass = match($u['status']) {
                                'Active' => 'badge-status-active',
                                'Pending' => 'badge-status-pending',
                                default => 'badge-status-inactive',
                            };
                        @endphp
                        <tr class="user-table-row {{ $index === 0 ? 'active-row' : '' }}" 
                            id="rowUser_{{ $u['id'] }}" 
                            onclick="inspectUserById({{ $u['id'] }}, this)">
                            <td onclick="event.stopPropagation();">
                                <input type="checkbox" class="form-check-input">
                            </td>
                            <td class="text-muted small">{{ ($users instanceof \Illuminate\Pagination\LengthAwarePaginator ? $users->firstItem() : 1) + $index }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $u['avatar'] }}" alt="{{ $u['name'] }}" class="user-avatar-xs">
                                    <div>
                                        <div class="fw-bold text-dark fs-7">{{ $u['name'] }}</div>
                                        <div class="text-muted fs-8">ID: {{ $u['code'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge-type-pill {{ $typeClass }}">{{ $u['type'] }}</span>
                            </td>
                            <td>
                                <div class="fs-7 text-dark">{{ $u['email'] }}</div>
                                <div class="text-muted fs-8">{{ $u['phone'] }}</div>
                            </td>
                            <td>
                                <div class="fs-7 text-secondary">{{ $u['location'] }}</div>
                            </td>
                            <td>
                                <div class="fs-8 text-dark"><span class="text-muted">Reg:</span> {{ $u['joined_date'] }}</div>
                                @if(!empty($u['seller_id']))
                                    <div class="fs-8 {{ !empty($u['approved_at_short']) ? 'text-success fw-semibold' : 'text-muted' }}"><span class="text-muted fw-normal">App:</span> {{ $u['approved_at_short'] ?? 'Pending' }}</div>
                                @else
                                    <div class="text-muted fs-8">({{ $u['joined_ago'] }})</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge-status-pill {{ $statusClass }}">{{ $u['status'] }}</span>
                            </td>
                            <td>
                                <div class="fw-bold fs-7 text-dark">{{ $u['orders_summary'] }}</div>
                                <div class="text-muted fs-8">{{ $u['spent_summary'] }}</div>
                            </td>
                            <td class="text-end" onclick="event.stopPropagation();">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border-0 py-0 px-2" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 small">
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="openViewDetailsModalById({{ $u['id'] }})"><i class="fa-regular fa-eye me-2 text-primary"></i> View Details</a></li>
                                        @if(!empty($u['seller_id']))
                                            <li><a class="dropdown-item" href="{{ route('admin.sellers.show', $u['seller_id']) }}"><i class="fa-regular fa-id-card me-2 text-primary"></i> Seller Dossier</a></li>
                                        @endif
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="openEditUserModalById({{ $u['id'] }})"><i class="fa-regular fa-pen-to-square me-2 text-info"></i> Edit User</a></li>
                                        <li><a class="dropdown-item" href="javascript:void(0)" onclick="openSendMessageModalById({{ $u['id'] }})"><i class="fa-regular fa-message me-2 text-success"></i> Send Message</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item {{ !empty($u['is_blocked']) ? 'text-success' : 'text-danger' }}" href="javascript:void(0)" onclick="toggleBlockUserById({{ $u['id'] }})"><i class="fa-solid {{ !empty($u['is_blocked']) ? 'fa-unlock' : 'fa-ban' }} me-2"></i> {{ !empty($u['is_blocked']) ? 'Unblock User' : 'Block User' }}</a></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                <i class="fa-solid fa-users-slash fs-2 mb-2 d-block"></i>
                                No users found matching current filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Pagination Footer -->
        <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2 small">
            <span class="text-muted">
                @if($users instanceof \Illuminate\Pagination\LengthAwarePaginator)
                    Showing {{ $users->firstItem() ?? 0 }} to {{ $users->lastItem() ?? 0 }} of {{ number_format($users->total()) }} users
                @else
                    Showing 1 to {{ count($users) }} of {{ $stats['total_users'] }} users
                @endif
            </span>
            <div class="d-flex align-items-center gap-2">
                @if($users instanceof \Illuminate\Pagination\LengthAwarePaginator && $users->hasPages())
                    <div class="users-pagination-links">
                        {{ $users->links('pagination::bootstrap-5') }}
                    </div>
                @endif
                <div class="d-flex align-items-center gap-1 text-muted ms-2">
                    <span>Show</span>
                    <select class="form-select form-select-sm" style="width: 75px;" onchange="const url = new URL(window.location.href); url.searchParams.set('per_page', this.value); url.searchParams.set('page', 1); window.location.href = url.toString();">
                        <option value="10" {{ ($perPage ?? 20) == 10 ? 'selected' : '' }}>10</option>
                        <option value="20" {{ ($perPage ?? 20) == 20 ? 'selected' : '' }}>20</option>
                        <option value="50" {{ ($perPage ?? 20) == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ ($perPage ?? 20) == 100 ? 'selected' : '' }}>100</option>
                    </select>
                    <span>per page</span>
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: USER INSPECTOR DETAIL PANEL -->
    @php
        $firstUser = $firstUser ?? ($users instanceof \Illuminate\Pagination\LengthAwarePaginator ? $users->first() : ($users[0] ?? null)) ?? [
            'id'             => 0,
            'name'           => 'No member selected',
            'code'           => '-',
            'status'         => '-',
            'type'           => '-',
            'joined_date'    => '-',
            'joined_ago'     => '',
            'email'          => '-',
            'phone'          => '-',
            'location'       => '-',
            'dob'            => '-',
            'gender'         => '-',
            'total_orders'   => 0,
            'total_spent'    => 0,
            'wishlist_count' => 0,
            'avatar'         => 'https://ui-avatars.com/api/?name=Member&background=0066ff&color=fff',
            'recent_orders'  => [],
            'all_orders'     => [],
            'activities'     => [],
            'reviews'        => [],
            'notes'          => [],
        ];
    @endphp
    <div class="user-inspector-panel" id="userInspectorBox">
        <div class="inspector-header">
            <div class="inspector-avatar-box">
                <img id="inspAvatar" src="{{ $firstUser['avatar'] }}" alt="{{ $firstUser['name'] }}" class="inspector-avatar-img">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold text-dark mb-0 fs-7" id="inspName">{{ $firstUser['name'] }}</h6>
                        <span class="badge bg-success-subtle text-success fs-8" id="inspStatusBadge">{{ $firstUser['status'] }}</span>
                    </div>
                    <div class="text-muted fs-8" id="inspSubtitle">{{ $firstUser['type'] }} • ID: {{ $firstUser['code'] }}</div>
                    <div class="text-muted fs-8" id="inspJoined">Joined {{ $firstUser['joined_date'] }} ({{ $firstUser['joined_ago'] }})</div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-light border-0 p-1 text-muted" onclick="document.getElementById('userInspectorBox').classList.toggle('d-none')" title="Close Panel">
                <i class="fa-solid fa-xmark fs-6"></i>
            </button>
        </div>

        <!-- Inspector Tabs: 5 Dynamic Working Tabs -->
        <div class="inspector-tabs-nav" id="userInspectorTabsNav">
            <a href="javascript:void(0)" class="inspector-tab-link active" data-tab="overview" onclick="switchInspectorTab('overview', this)">Overview</a>
            <a href="javascript:void(0)" class="inspector-tab-link" data-tab="activity" onclick="switchInspectorTab('activity', this)">Activity</a>
            <a href="javascript:void(0)" class="inspector-tab-link" data-tab="orders" onclick="switchInspectorTab('orders', this)">Orders (<span id="inspTabOrdersCount">{{ count($firstUser['all_orders'] ?? []) }}</span>)</a>
            <a href="javascript:void(0)" class="inspector-tab-link" data-tab="reviews" onclick="switchInspectorTab('reviews', this)">Reviews (<span id="inspTabReviewsCount">{{ count($firstUser['reviews'] ?? []) }}</span>)</a>
            <a href="javascript:void(0)" class="inspector-tab-link" data-tab="notes" onclick="switchInspectorTab('notes', this)">Notes (<span id="inspTabNotesCount">{{ count($firstUser['notes'] ?? []) }}</span>)</a>
        </div>

        <div class="inspector-body-content">
            <!-- TAB 1: OVERVIEW -->
            <div class="inspector-tab-pane" id="inspPane_overview">
                <!-- Basic Information -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark fs-7">Basic Information</span>
                    <button type="button" class="btn btn-sm btn-light border py-0 px-2 fs-8 fw-semibold" onclick="openEditUserModal(window.currentInspectedUser)">
                        <i class="fa-solid fa-pen fs-8 me-1"></i> Edit
                    </button>
                </div>

                <div class="border rounded-3 p-2 bg-light mb-3">
                    <div class="info-field-row">
                        <span class="lbl">Full Name</span>
                        <span class="val" id="inspFullName">{{ $firstUser['name'] }}</span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">Email</span>
                        <span class="val" id="inspEmail">{{ $firstUser['email'] }}</span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">Mobile</span>
                        <span class="val d-flex align-items-center gap-1">
                            <span id="inspPhone">{{ $firstUser['phone'] }}</span>
                            @php
                                $firstPhone = preg_replace('/[^0-9]/', '', $firstUser['phone'] ?? '');
                                if (strlen($firstPhone) === 10) $firstPhone = '91' . $firstPhone;
                            @endphp
                            <a id="inspWhatsAppLink" href="{{ !empty($firstPhone) ? 'https://wa.me/' . $firstPhone : '#' }}" target="_blank" class="text-success" title="Chat on WhatsApp" style="{{ empty($firstPhone) ? 'display: none;' : '' }}">
                                <i class="fa-brands fa-whatsapp fs-6"></i>
                            </a>
                        </span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">User Type</span>
                        <span class="val text-primary" id="inspType">{{ $firstUser['type'] }}</span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">Location</span>
                        <span class="val" id="inspLocation">{{ $firstUser['location'] }}</span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">Date of Birth</span>
                        <span class="val" id="inspDob">{{ $firstUser['dob'] ?? '01 Jan 2000' }}</span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">Gender</span>
                        <span class="val" id="inspGender">{{ $firstUser['gender'] ?? 'Unspecified' }}</span>
                    </div>
                </div>

                <!-- Account Credentials & Password (Super Admin Access) -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark fs-7"><i class="fa-solid fa-key text-primary me-1"></i> Login Credentials</span>
                    <span class="badge bg-primary-subtle text-primary fs-8">Admin View</span>
                </div>
                <div class="border rounded-3 p-2 bg-light mb-3">
                    <div class="info-field-row">
                        <span class="lbl">Login Email</span>
                        <span class="val text-break" id="inspCredEmail">{{ $firstUser['email'] }}</span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">Password</span>
                        <span class="val d-flex align-items-center gap-1 flex-wrap justify-content-end">
                            <code class="text-dark bg-white border px-1.5 py-0.5 rounded fs-8" id="inspPasswordDisplay">{{ !empty($firstUser['visible_password']) ? '••••••••' : 'Auto-captures on login / Set below' }}</code>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-1.5 fs-8 {{ empty($firstUser['visible_password']) ? 'd-none' : '' }}" id="inspPasswordToggleBtn" onclick="toggleInspPasswordVisibility()" title="Show/Hide Password">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-light border py-0 px-1.5 fs-8 {{ empty($firstUser['visible_password']) ? 'd-none' : '' }}" id="inspPasswordCopyBtn" onclick="copyInspPassword()" title="Copy Password">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                        </span>
                    </div>
                    <div class="mt-2 pt-2 border-top d-flex gap-1">
                        <input type="text" id="inspQuickPasswordInput" class="form-control form-control-sm" placeholder="Set password (min 6)" style="font-size: 0.74rem;">
                        <button type="button" class="btn btn-sm btn-outline-secondary px-2 text-nowrap" id="btnGenQuickPassword" onclick="saveQuickUserPassword(true)" style="font-size: 0.72rem;" title="Generate & Save Password">Gen</button>
                        <button type="button" class="btn btn-sm btn-primary px-2 fw-semibold text-nowrap" id="btnSaveQuickPassword" onclick="saveQuickUserPassword(false)" style="font-size: 0.72rem;">Set</button>
                    </div>
                </div>

                <!-- Seller / Business Details (Shown for Seller & Institute Accounts) -->
                <div id="inspSellerSection" class="{{ empty($firstUser['seller_id']) ? 'd-none' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark fs-7"><i class="fa-solid fa-store text-success me-1"></i> Seller Profile</span>
                        <a id="inspSellerDossierLink" href="{{ !empty($firstUser['seller_id']) ? route('admin.sellers.show', $firstUser['seller_id']) : '#' }}" class="btn btn-sm btn-outline-primary py-0 px-2 fs-8 fw-semibold">
                            Full Dossier &rarr;
                        </a>
                    </div>
                    <div class="border rounded-3 p-2 bg-light mb-3">
                        <div class="info-field-row">
                            <span class="lbl">Seller Code</span>
                            <span class="val font-monospace" id="inspSellerCode">{{ $firstUser['seller_code'] ?? '-' }}</span>
                        </div>
                        <div class="info-field-row">
                            <span class="lbl">Business Name</span>
                            <span class="val" id="inspBusinessName">{{ $firstUser['business_name'] ?? '-' }}</span>
                        </div>
                        <div class="info-field-row">
                            <span class="lbl">Account Type</span>
                            <span class="val" id="inspAccountType">{{ $firstUser['account_type'] ?? '-' }}</span>
                        </div>
                        <div class="info-field-row">
                            <span class="lbl">Seller Status</span>
                            <span class="val" id="inspSellerStatus">{{ $firstUser['seller_status'] ?? '-' }}</span>
                        </div>
                        <div class="info-field-row">
                            <span class="lbl">Verification</span>
                            <span class="val" id="inspVerificationStatus">{{ $firstUser['verification_status'] ?? '-' }}</span>
                        </div>
                        <div class="info-field-row">
                            <span class="lbl">Registered Date</span>
                            <span class="val" id="inspSellerRegisteredAt">{{ $firstUser['registered_at'] ?? ($firstUser['joined_date'] ?? '-') }}</span>
                        </div>
                        <div class="info-field-row">
                            <span class="lbl">Approved Date</span>
                            <span class="val text-success" id="inspSellerApprovedAt">{{ $firstUser['approved_at'] ?? 'Pending / Not Approved' }}</span>
                        </div>
                        <div class="info-field-row">
                            <span class="lbl">Business Contact</span>
                            <span class="val text-break" id="inspBusinessContact">{{ $firstUser['business_phone'] ?? $firstUser['business_email'] ?? '-' }}</span>
                        </div>
                        <div class="info-field-row">
                            <span class="lbl">Catalog Items</span>
                            <span class="val" id="inspCatalogCounts">
                                {{ ($firstUser['courses_count'] ?? 0) }} Courses &bull; {{ ($firstUser['services_count'] ?? 0) }} Services &bull; {{ ($firstUser['products_count'] ?? 0) }} Products &bull; {{ ($firstUser['listings_count'] ?? 0) }} Listings
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Platform Activity -->
                <div class="fw-bold text-dark fs-7 mb-2">Platform Activity</div>
                <div class="border rounded-3 p-2 bg-light mb-3">
                    <div class="info-field-row">
                        <span class="lbl">Total Orders</span>
                        <span class="val" id="inspTotalOrders">: {{ $firstUser['total_orders'] }}</span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">Total Spent</span>
                        <span class="val text-success" id="inspTotalSpent">: ₹{{ number_format((float)$firstUser['total_spent'], 2) }}</span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">Wishlist</span>
                        <span class="val" id="inspWishlist">: {{ $firstUser['wishlist_count'] }} items</span>
                    </div>
                    <div class="info-field-row">
                        <span class="lbl">Last Active</span>
                        <span class="val" id="inspLastActive">: {{ $firstUser['joined_date'] }} ({{ $firstUser['joined_ago'] }})</span>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark fs-7">Recent Orders</span>
                    <a href="javascript:void(0)" onclick="switchInspectorTab('orders')" class="small text-primary text-decoration-none fw-semibold">View All &rarr;</a>
                </div>

                <div id="inspRecentOrders">
                    @forelse(($firstUser['recent_orders'] ?? []) as $ro)
                        <div class="recent-order-pill">
                            <div>
                                <div class="fw-bold text-dark">{{ $ro['title'] }}</div>
                                <div class="text-muted fs-8">{{ $ro['date'] }}</div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-primary">{{ $ro['amount'] }}</div>
                                <span class="badge {{ $ro['status'] === 'Completed' || $ro['status'] === 'Confirmed' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} fs-8">
                                    {{ $ro['status'] }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small p-2 text-center bg-light rounded">No recent orders placed yet.</div>
                    @endforelse
                </div>

                <!-- Quick Actions -->
                <div class="fw-bold text-dark fs-7 mt-3 mb-1">Quick Actions</div>
                <div class="inspector-actions-grid">
                    <button type="button" class="btn btn-outline-success" onclick="openSendMessageModal(window.currentInspectedUser)">
                        <i class="fa-regular fa-message me-1"></i> Message
                    </button>
                    <button type="button" class="btn btn-outline-primary" onclick="switchInspectorTab('orders')">
                        <i class="fa-regular fa-file-lines me-1"></i> View Orders
                    </button>
                    <button type="button" class="btn btn-outline-warning text-dark" onclick="switchInspectorTab('notes')">
                        <i class="fa-regular fa-note-sticky me-1"></i> Add Note
                    </button>
                    <button type="button" class="btn btn-outline-danger" id="inspBlockBtn" onclick="toggleBlockUser(window.currentInspectedUser)">
                        <i class="fa-solid fa-ban me-1"></i> {{ !empty($firstUser['is_blocked']) ? 'Unblock User' : 'Block User' }}
                    </button>
                </div>
            </div>

            <!-- TAB 2: ACTIVITY -->
            <div class="inspector-tab-pane d-none" id="inspPane_activity">
                <div class="d-flex justify-content-between align-items-center mb-2.5">
                    <span class="fw-bold text-dark fs-7">Real-time Activity Timeline</span>
                    <span class="badge bg-light text-secondary border fs-8">Live Feed</span>
                </div>
                <div id="inspActivityTimeline" class="mt-2">
                    @forelse(($firstUser['activities'] ?? []) as $act)
                        <div class="user-timeline-item">
                            <div class="user-timeline-icon {{ $act['bg'] }} {{ $act['color'] }}">
                                <i class="{{ $act['icon'] }}"></i>
                            </div>
                            <div class="fw-bold text-dark fs-7">{{ $act['title'] }}</div>
                            <div class="text-muted fs-8">{{ $act['description'] }}</div>
                            <div class="text-secondary fs-8 mt-0.5"><i class="fa-regular fa-clock me-1"></i>{{ $act['ago'] }} &bull; {{ $act['date'] }}</div>
                        </div>
                    @empty
                        <div class="text-muted small p-3 text-center bg-light rounded">No recorded activity yet.</div>
                    @endforelse
                </div>
            </div>

            <!-- TAB 3: ORDERS -->
            <div class="inspector-tab-pane d-none" id="inspPane_orders">
                <div class="d-flex justify-content-between align-items-center mb-2.5">
                    <span class="fw-bold text-dark fs-7">Orders & Purchases (<span id="inspOrdersHeaderCount">{{ count($firstUser['all_orders'] ?? []) }}</span>)</span>
                    <span class="small text-muted fs-8">Real-time Database</span>
                </div>
                <div id="inspAllOrdersList">
                    @forelse(($firstUser['all_orders'] ?? []) as $ord)
                        <div class="user-order-card">
                            <div class="d-flex align-items-center gap-2 mb-1.5">
                                <img src="{{ $ord['thumbnail'] }}" alt="{{ $ord['title'] }}" style="width: 38px; height: 38px; object-fit: cover; border-radius: 6px;" class="border">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="fw-bold text-dark fs-7 text-truncate" title="{{ $ord['title'] }}">{{ $ord['title'] }}</span>
                                        <span class="fw-bold text-primary fs-7">{{ $ord['amount'] }}</span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between mt-0.5">
                                        <small class="text-muted fs-8">{{ $ord['order_number'] }} &bull; {{ $ord['type'] }}</small>
                                        <span class="badge bg-{{ $ord['status_badge'] }}-subtle text-{{ $ord['status_badge'] }} fs-8">{{ $ord['status'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-muted fs-8 border-top pt-1 mt-1 d-flex justify-content-between">
                                <span><i class="fa-regular fa-calendar me-1"></i>{{ $ord['date'] }}</span>
                                <span>{{ $ord['ago'] }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 bg-light rounded-3 text-muted">
                            <i class="fa-solid fa-cart-shopping fs-2 mb-2 d-block text-secondary opacity-50"></i>
                            <div class="fw-semibold fs-7 text-dark">No orders found</div>
                            <div class="fs-8">This user has not placed or received any orders yet.</div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- TAB 4: REVIEWS -->
            <div class="inspector-tab-pane d-none" id="inspPane_reviews">
                <div class="d-flex justify-content-between align-items-center mb-2.5">
                    <span class="fw-bold text-dark fs-7">Ratings & Reviews (<span id="inspReviewsHeaderCount">{{ count($firstUser['reviews'] ?? []) }}</span>)</span>
                    <span class="small text-muted fs-8">Verified Feedbacks</span>
                </div>
                <div id="inspAllReviewsList">
                    @forelse(($firstUser['reviews'] ?? []) as $rev)
                        <div class="user-review-card">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="text-warning small fs-8">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="fa-solid fa-star{{ $i <= round($rev['rating']) ? '' : '-half-stroke text-muted' }}"></i>
                                    @endfor
                                    <span class="fw-bold text-dark ms-1">{{ number_format($rev['rating'], 1) }}</span>
                                </div>
                                <span class="badge bg-success-subtle text-success fs-8">{{ $rev['status'] }}</span>
                            </div>
                            <div class="fw-bold text-dark fs-7 mb-0.5">{{ $rev['item_title'] }}</div>
                            <p class="text-muted fs-8 mb-1">{{ $rev['text'] }}</p>
                            <div class="text-secondary fs-8"><i class="fa-regular fa-calendar me-1"></i>{{ $rev['date'] }} ({{ $rev['ago'] }})</div>
                        </div>
                    @empty
                        <div class="text-center py-4 bg-light rounded-3 text-muted">
                            <i class="fa-regular fa-star fs-2 mb-2 d-block text-secondary opacity-50"></i>
                            <div class="fw-semibold fs-7 text-dark">No reviews found</div>
                            <div class="fs-8">No ratings or testimonials submitted by this member.</div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- TAB 5: NOTES -->
            <div class="inspector-tab-pane d-none" id="inspPane_notes">
                <div class="d-flex justify-content-between align-items-center mb-2.5">
                    <span class="fw-bold text-dark fs-7">Administrative Notes (<span id="inspNotesHeaderCount">{{ count($firstUser['notes'] ?? []) }}</span>)</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis fs-8">Internal Only</span>
                </div>

                <!-- Add Note Form -->
                <div class="bg-light p-2.5 rounded-3 border mb-3">
                    <label class="form-label fs-8 fw-bold text-dark mb-1">Add Note for this Member</label>
                    <textarea id="inspNewNoteInput" class="form-control form-control-sm mb-2" rows="2" placeholder="e.g. Verified customer address, requested syllabus update..."></textarea>
                    <div class="text-end">
                        <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold" id="btnSaveAdminNote" onclick="saveAdminNote()">
                            <i class="fa-solid fa-plus me-1"></i> Save Note
                        </button>
                    </div>
                </div>

                <!-- Notes List -->
                <div id="inspAllNotesList">
                    @forelse(($firstUser['notes'] ?? []) as $n)
                        <div class="user-note-card" id="userNoteCard_{{ $n['id'] }}">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark fs-8"><i class="fa-solid fa-user-shield text-warning me-1"></i>{{ $n['admin_name'] }}</span>
                                <div class="d-flex align-items-center gap-1.5">
                                    <span class="text-muted fs-8">{{ $n['ago'] }}</span>
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0 border-0" onclick="deleteUserNote({{ $n['id'] }}, this)" title="Delete Note">
                                        <i class="fa-solid fa-trash-can fs-8"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="text-dark fs-8" style="white-space: pre-line;">{{ $n['note'] }}</div>
                            <div class="text-muted mt-1" style="font-size: 0.68rem;">{{ $n['created_at'] }}</div>
                        </div>
                    @empty
                        <div class="text-center py-4 bg-light rounded-3 text-muted" id="inspNoNotesPlaceholder">
                            <i class="fa-regular fa-note-sticky fs-2 mb-2 d-block text-secondary opacity-50"></i>
                            <div class="fw-semibold fs-7 text-dark">No notes added yet</div>
                            <div class="fs-8">Use the field above to record administrative notes.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script type="application/json" id="usersDataMapJson">@json($usersById ?? [])</script>
    <script type="application/json" id="firstUserJson">@json($firstUser)</script>
</div>

<!-- ============================================== -->
<!-- KPI RELATED DATA POPUP MODAL                   -->
<!-- ============================================== -->
<div class="modal fade" id="kpiUsersModal" tabindex="-1" aria-labelledby="kpiUsersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white p-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold fs-6 mb-0" id="kpiUsersModalLabel">
                        <i class="fa-solid fa-users me-2 text-info"></i><span id="kpiModalTitle">Users Breakdown</span>
                    </h5>
                    <div class="text-white-50 small" id="kpiModalSubtitle">Loading related records...</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <!-- Summary Strip + In-Modal Search -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-3 bg-white rounded-3 border">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge bg-primary-subtle text-primary px-2.5 py-1.5 rounded-pill fw-bold" id="kpiModalTotalBadge">0 Total</span>
                        <span class="badge bg-success-subtle text-success px-2.5 py-1.5 rounded-pill fw-bold" id="kpiModalMonthBadge">+0 This Month</span>
                        <div class="d-flex flex-wrap gap-1" id="kpiModalCitiesWrap"></div>
                    </div>
                    <div class="input-group input-group-sm" style="max-width: 280px;">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" id="kpiModalSearchInput" class="form-control border-start-0" placeholder="Search name, email, city, code..." oninput="debouncedKpiModalSearch()">
                    </div>
                </div>

                <!-- Users Data Table -->
                <div class="bg-white rounded-3 border overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Member</th>
                                    <th>Contact</th>
                                    <th>Role / Business</th>
                                    <th>City</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody id="kpiModalTableBody">
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                        Loading related users...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top d-flex flex-wrap align-items-center justify-content-between gap-2 px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-muted" id="kpiModalPageInfo">Showing 0 results</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" id="kpiModalPrevBtn" onclick="changeKpiModalPage(-1)" disabled>&larr; Prev</button>
                        <button type="button" class="btn btn-outline-secondary" id="kpiModalNextBtn" onclick="changeKpiModalPage(1)" disabled>Next &rarr;</button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.users.index') }}" id="kpiModalFilterLink" class="btn btn-sm btn-primary fw-semibold px-3">
                        <i class="fa-solid fa-filter me-1"></i> Open in Main Table
                    </a>
                    <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- ADD USER MODAL                                 -->
<!-- ============================================== -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white p-3 px-4">
                <h5 class="modal-title fw-bold fs-6" id="addUserModalLabel">
                    <i class="fa-solid fa-user-plus me-2"></i> Add New Platform Member
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Full Name *</label>
                        <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g. Anand Kumar">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Email Address *</label>
                        <input type="email" name="email" class="form-control form-control-sm" required placeholder="anand@example.com">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">Mobile Number</label>
                            <input type="tel" name="phone" class="form-control form-control-sm" placeholder="+91 98765 43210">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-dark">User Role *</label>
                            <select name="role" class="form-select form-select-sm" required>
                                <option value="user" selected>Student / Learner</option>
                                <option value="seller">Seller / Institute / Partner</option>
                                <option value="superadmin">Super Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Temporary Password *</label>
                        <input type="password" name="password" class="form-control form-control-sm" required value="Password@123">
                        <small class="text-muted fs-8">Default is Password@123. User will be asked to change on first login.</small>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3">
                    <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary px-4 fw-bold">Create Member</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- EDIT USER & CREDENTIALS MODAL                  -->
<!-- ============================================== -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white p-3 px-4">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="fa-regular fa-pen-to-square me-2"></i> Edit Member &amp; Credentials
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editUserForm" method="POST" action="#">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Full Name *</label>
                            <input type="text" name="name" id="editUserName" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Email Address *</label>
                            <input type="email" name="email" id="editUserEmail" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Mobile Number</label>
                            <input type="text" name="phone" id="editUserPhone" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Role *</label>
                            <select name="role" id="editUserRole" class="form-select form-select-sm" required>
                                <option value="customer">Customer / Student</option>
                                <option value="user">Member (User)</option>
                                <option value="professional">Professional</option>
                                <option value="seller">Seller / Institute</option>
                                <option value="superadmin">Super Admin</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Set New Password</label>
                            <input type="text" name="new_password" id="editUserNewPassword" class="form-control form-control-sm" placeholder="Leave blank to keep current">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">City</label>
                            <input type="text" name="city" id="editUserCity" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">State</label>
                            <input type="text" name="state" id="editUserState" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div id="editSellerFieldsWrap" class="mt-3 pt-3 border-top d-none">
                        <div class="fw-bold small text-primary mb-2"><i class="fa-solid fa-store me-1"></i> Seller Business Information</div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Business Name</label>
                                <input type="text" name="business_name" id="editSellerBusinessName" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Seller Status</label>
                                <select name="seller_status" id="editSellerStatus" class="form-select form-select-sm">
                                    <option value="Active">Active</option>
                                    <option value="Pending Approval">Pending Approval</option>
                                    <option value="Suspended">Suspended</option>
                                    <option value="Rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Business Email</label>
                                <input type="email" name="business_email" id="editSellerBusinessEmail" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Business Phone</label>
                                <input type="text" name="business_phone" id="editSellerBusinessPhone" class="form-control form-control-sm">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-dark">Address</label>
                                <input type="text" name="address" id="editSellerAddress" class="form-control form-control-sm">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3">
                    <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary px-4 fw-bold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- VIEW FULL USER / SELLER DETAILS MODAL          -->
<!-- ============================================== -->
<div class="modal fade" id="viewUserDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-primary text-white p-3 px-4">
                <div class="d-flex align-items-center gap-3">
                    <img id="vdAvatar" src="" alt="Avatar" class="rounded-circle border border-2 border-white object-fit-cover" style="width: 44px; height: 44px;">
                    <div>
                        <h5 class="modal-title fw-bold fs-6 mb-0" id="vdName">Member Details</h5>
                        <div class="small text-white-50" id="vdSubtitle">-</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light h-100 small">
                            <div class="fw-bold text-dark mb-2"><i class="fa-regular fa-id-badge text-primary me-1"></i> Member Information</div>
                            <div class="mb-1"><span class="text-muted">Full Name:</span> <strong class="text-dark" id="vdFullName">-</strong></div>
                            <div class="mb-1"><span class="text-muted">Member ID:</span> <strong class="text-dark font-monospace" id="vdCode">-</strong></div>
                            <div class="mb-1"><span class="text-muted">Role / Type:</span> <strong class="text-primary" id="vdRoleType">-</strong></div>
                            <div class="mb-1"><span class="text-muted">Status:</span> <strong id="vdStatus">-</strong></div>
                            <div class="mb-1"><span class="text-muted">Phone:</span> <strong class="text-dark" id="vdPhone">-</strong></div>
                            <div class="mb-1"><span class="text-muted">Location:</span> <strong class="text-dark" id="vdLocation">-</strong></div>
                            <div><span class="text-muted">Joined:</span> <strong class="text-dark" id="vdJoined">-</strong></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 bg-light h-100 small">
                            <div class="fw-bold text-dark mb-2"><i class="fa-solid fa-key text-warning me-1"></i> Login Credentials &amp; Password</div>
                            <div class="mb-2"><span class="text-muted">Login Email:</span> <strong class="text-dark text-break" id="vdEmail">-</strong></div>
                            <div class="mb-2">
                                <span class="text-muted d-block mb-1">Password:</span>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <code class="bg-white border px-2 py-1 rounded text-dark fw-bold" id="vdPasswordText">••••••••</code>
                                    <button type="button" class="btn btn-sm btn-light border py-0 px-2" id="vdTogglePwdBtn" onclick="toggleVdPassword()" title="Show / Hide Password">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 d-none" id="vdCopyPwdBtn" onclick="copyVdPassword()"><i class="fa-regular fa-copy me-1"></i>Copy</button>
                                </div>
                            </div>
                            <div class="pt-2 mt-2 border-top">
                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.74rem;">Set / Reset Login Password</label>
                                <div class="d-flex gap-2">
                                    <input type="text" id="vdNewPasswordInput" class="form-control form-control-sm" placeholder="Enter new password (min 6 chars)">
                                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold text-nowrap" id="btnVdGenPassword" onclick="saveVdPassword(true)" title="Generate & save a readable password">Generate &amp; Save</button>
                                    <button type="button" class="btn btn-sm btn-primary fw-semibold text-nowrap" id="btnVdSavePassword" onclick="saveVdPassword(false)">Update</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="vdSellerBox" class="mt-3 border rounded-3 p-3 bg-white d-none small">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="fw-bold text-dark"><i class="fa-solid fa-store text-success me-1"></i> Complete Seller Business Details</div>
                        <a href="#" id="vdDossierLink" class="btn btn-sm btn-outline-primary fw-semibold py-0 px-2">Open Full Seller Dossier &rarr;</a>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6"><span class="text-muted">Business Name:</span> <strong class="text-dark" id="vdBizName">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Seller Code:</span> <strong class="text-dark font-monospace" id="vdSellerCode">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Account Type:</span> <strong class="text-dark" id="vdAccType">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Verification:</span> <strong class="text-dark" id="vdVerification">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Registered Date:</span> <strong class="text-dark" id="vdRegisteredAt">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Approved Date:</span> <strong class="text-success" id="vdApprovedAt">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Business Email:</span> <strong class="text-dark text-break" id="vdBizEmail">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Business Phone:</span> <strong class="text-dark" id="vdBizPhone">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Website:</span> <strong class="text-dark text-break" id="vdWebsite">-</strong></div>
                        <div class="col-md-6"><span class="text-muted">Catalog:</span> <strong class="text-dark" id="vdCatalog">-</strong></div>
                        <div class="col-12"><span class="text-muted">Address:</span> <strong class="text-dark" id="vdAddress">-</strong></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light p-3 d-flex justify-content-between">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-info fw-semibold" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('viewUserDetailsModal')).hide(); openEditUserModalById(window.currentInspectedUser?.id);">
                        <i class="fa-regular fa-pen-to-square me-1"></i> Edit Member
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success fw-semibold" onclick="bootstrap.Modal.getOrCreateInstance(document.getElementById('viewUserDetailsModal')).hide(); openSendMessageModalById(window.currentInspectedUser?.id);">
                        <i class="fa-regular fa-message me-1"></i> Send Message
                    </button>
                </div>
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- SEND MESSAGE MODAL                             -->
<!-- ============================================== -->
<div class="modal fade" id="sendMessageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-success text-white p-3 px-4">
                <h5 class="modal-title fw-bold fs-6">
                    <i class="fa-regular fa-message me-2"></i> Send Message to <span id="msgRecipientName">Member</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="sendMessageForm" onsubmit="submitSendMessageForm(event)">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Subject</label>
                        <input type="text" id="msgSubjectInput" class="form-control form-control-sm" value="Message from Super Admin">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-dark">Message *</label>
                        <textarea id="msgBodyInput" class="form-control form-control-sm" rows="4" required placeholder="Type your message to the member or seller..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3">
                    <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success px-4 fw-bold" id="btnSubmitAdminMessage">
                        <i class="fa-solid fa-paper-plane me-1"></i> Send Message
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    window.usersDataMap = @json($usersById ?? []);
    window.currentInspectedUser = @json($firstUser);
    window.inspPasswordRevealed = false;
    window.vdPasswordRevealed = false;

    window.dcOnLiveSearchUpdated = function () {
        try {
            const mapNode = document.getElementById('usersDataMapJson');
            if (mapNode && mapNode.textContent) {
                window.usersDataMap = JSON.parse(mapNode.textContent) || {};
            }
            const firstNode = document.getElementById('firstUserJson');
            if (firstNode && firstNode.textContent) {
                window.currentInspectedUser = JSON.parse(firstNode.textContent) || null;
            }
            const firstRow = document.querySelector('#liveSearchResults .user-table-row');
            if (firstRow) {
                firstRow.click();
            }
        } catch (e) {}
    };

    function getUserById(userId) {
        if (!userId) return null;
        return window.usersDataMap[userId] || window.usersDataMap[String(userId)] || (window.currentInspectedUser && String(window.currentInspectedUser.id) === String(userId) ? window.currentInspectedUser : null);
    }

    function inspectUserById(userId, rowElem) {
        const u = getUserById(userId);
        if (u) inspectUser(u, rowElem || document.getElementById('rowUser_' + userId));
    }

    function openEditUserModalById(userId) {
        const u = getUserById(userId);
        if (u) openEditUserModal(u);
    }

    function openSendMessageModalById(userId) {
        const u = getUserById(userId);
        if (u) openSendMessageModal(u);
    }

    function toggleBlockUserById(userId) {
        const u = getUserById(userId);
        if (u) toggleBlockUser(u);
    }

    function openViewDetailsModalById(userId) {
        const u = getUserById(userId);
        if (!u) return;
        inspectUser(u, document.getElementById('rowUser_' + userId));

        document.getElementById('vdAvatar').src = u.avatar || '';
        document.getElementById('vdName').textContent = u.name || 'Member';
        document.getElementById('vdSubtitle').textContent = `${u.type || 'Member'} • ID: ${u.code || ''}`;
        document.getElementById('vdFullName').textContent = u.name || '-';
        document.getElementById('vdCode').textContent = u.code || '-';
        document.getElementById('vdRoleType').textContent = `${u.type || '-'} (${u.role || 'user'})`;
        document.getElementById('vdStatus').textContent = u.status || 'Active';
        document.getElementById('vdPhone').textContent = u.phone || 'N/A';
        document.getElementById('vdLocation').textContent = u.location || '-';
        document.getElementById('vdJoined').textContent = `${u.joined_date || '-'} (${u.joined_ago || ''})`;
        document.getElementById('vdEmail').textContent = u.email || '-';
        document.getElementById('vdNewPasswordInput').value = '';

        const pwdText = document.getElementById('vdPasswordText');
        const toggleBtn = document.getElementById('vdTogglePwdBtn');
        const copyBtn = document.getElementById('vdCopyPwdBtn');
        window.vdPasswordRevealed = false;
        if (u.visible_password) {
            pwdText.textContent = '••••••••';
            if (toggleBtn) {
                toggleBtn.classList.remove('d-none');
                toggleBtn.innerHTML = '<i class="fa-regular fa-eye"></i>';
                toggleBtn.title = 'Click eye to reveal password';
            }
            if (copyBtn) copyBtn.classList.remove('d-none');
        } else {
            pwdText.textContent = 'Hidden (legacy bcrypt — auto-captures on login or set below)';
            if (toggleBtn) {
                toggleBtn.classList.remove('d-none');
                toggleBtn.innerHTML = '<i class="fa-regular fa-eye"></i>';
                toggleBtn.title = 'Set password below so Super Admin can view it';
            }
            if (copyBtn) copyBtn.classList.add('d-none');
        }

        const sellerBox = document.getElementById('vdSellerBox');
        if (sellerBox) {
            if (u.seller_id) {
                sellerBox.classList.remove('d-none');
                document.getElementById('vdDossierLink').href = `{{ url('admin/sellers') }}/${u.seller_id}`;
                document.getElementById('vdBizName').textContent = u.business_name || u.name || '-';
                document.getElementById('vdSellerCode').textContent = u.seller_code || u.code || '-';
                document.getElementById('vdAccType').textContent = u.account_type || '-';
                document.getElementById('vdVerification').textContent = u.verification_status || '-';
                document.getElementById('vdRegisteredAt').textContent = u.registered_at || u.joined_date || '-';
                document.getElementById('vdApprovedAt').textContent = u.approved_at || 'Pending / Not Approved';
                document.getElementById('vdBizEmail').textContent = u.business_email || u.email || '-';
                document.getElementById('vdBizPhone').textContent = u.business_phone || u.phone || '-';
                document.getElementById('vdWebsite').textContent = u.website || 'Not provided';
                document.getElementById('vdCatalog').textContent = `${u.courses_count || 0} Courses • ${u.services_count || 0} Services • ${u.products_count || 0} Products • ${u.listings_count || 0} Listings`;
                document.getElementById('vdAddress').textContent = u.address || u.location || '-';
            } else {
                sellerBox.classList.add('d-none');
            }
        }

        const modalEl = document.getElementById('viewUserDetailsModal');
        if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function toggleVdPassword() {
        const u = window.currentInspectedUser;
        const pwdText = document.getElementById('vdPasswordText');
        const toggleBtn = document.getElementById('vdTogglePwdBtn');
        if (!u) return;
        if (!u.visible_password) {
            const input = document.getElementById('vdNewPasswordInput');
            if (input) {
                input.focus();
                input.classList.add('border-primary');
                setTimeout(() => input.classList.remove('border-primary'), 1800);
            }
            if (pwdText) pwdText.textContent = 'Legacy hash cannot be reversed — enter new password below';
            return;
        }
        window.vdPasswordRevealed = !window.vdPasswordRevealed;
        if (pwdText) pwdText.textContent = window.vdPasswordRevealed ? u.visible_password : '••••••••';
        if (toggleBtn) toggleBtn.innerHTML = window.vdPasswordRevealed ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
    }

    function copyVdPassword() {
        const u = window.currentInspectedUser;
        if (!u || !u.visible_password) return;
        navigator.clipboard?.writeText(u.visible_password);
        const btn = document.getElementById('vdCopyPwdBtn');
        if (btn) {
            btn.innerHTML = '<i class="fa-solid fa-check text-success me-1"></i>Copied';
            setTimeout(() => { btn.innerHTML = '<i class="fa-regular fa-copy me-1"></i>Copy'; }, 1500);
        }
    }

    async function saveVdPassword(autoGenerate = false) {
        const u = window.currentInspectedUser;
        const input = document.getElementById('vdNewPasswordInput');
        if (!u || !u.id || !input) return;
        let newPass = input.value.trim();
        if (autoGenerate) {
            const rand = Math.floor(1000 + Math.random() * 9000);
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
            const prefix = chars[Math.floor(Math.random() * chars.length)] + chars[Math.floor(Math.random() * chars.length)] + chars[Math.floor(Math.random() * chars.length)];
            newPass = 'Dc' + prefix + '@' + rand;
            input.value = newPass;
        }
        if (newPass.length < 6) {
            alert('Password must be at least 6 characters.');
            input.focus();
            return;
        }
        const btn = document.getElementById('btnVdSavePassword');
        const genBtn = document.getElementById('btnVdGenPassword');
        if (btn) btn.disabled = true;
        if (genBtn) genBtn.disabled = true;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ url('admin/users') }}/${u.id}/password`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ password: newPass })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                u.visible_password = data.visible_password || newPass;
                if (window.usersDataMap[u.id]) window.usersDataMap[u.id].visible_password = u.visible_password;
                window.vdPasswordRevealed = true;
                document.getElementById('vdPasswordText').textContent = u.visible_password;
                const vdToggle = document.getElementById('vdTogglePwdBtn');
                if (vdToggle) vdToggle.innerHTML = '<i class="fa-regular fa-eye-slash"></i>';
                document.getElementById('vdCopyPwdBtn')?.classList.remove('d-none');
                window.inspPasswordRevealed = true;
                renderInspPasswordField(u.visible_password);
                input.value = '';
            } else {
                alert(data.message || 'Failed to update password.');
            }
        } catch (err) {
            alert('Network error while updating password.');
        } finally {
            if (btn) btn.disabled = false;
            if (genBtn) genBtn.disabled = false;
        }
    }

    // Switch between the 5 Inspector Tabs
    function switchInspectorTab(tabName, linkElem) {
        // 1. Update navigation links
        document.querySelectorAll('#userInspectorTabsNav .inspector-tab-link').forEach(link => {
            link.classList.remove('active');
        });

        if (linkElem) {
            linkElem.classList.add('active');
        } else {
            const matchingLink = document.querySelector(`#userInspectorTabsNav .inspector-tab-link[data-tab="${tabName}"]`);
            if (matchingLink) matchingLink.classList.add('active');
        }

        // 2. Hide all tab panes
        document.querySelectorAll('#userInspectorBox .inspector-tab-pane').forEach(pane => {
            pane.classList.add('d-none');
        });

        // 3. Show target pane
        const target = document.getElementById('inspPane_' + tabName);
        if (target) {
            target.classList.remove('d-none');
        }
    }

    // Inspect user when clicked from table or dropdown
    function inspectUser(u, rowElem) {
        if (rowElem) {
            document.querySelectorAll('.user-table-row').forEach(r => r.classList.remove('active-row'));
            rowElem.classList.add('active-row');
        }

        window.currentInspectedUser = u;

        // 1. Header Information
        document.getElementById('inspAvatar').src = u.avatar;
        document.getElementById('inspName').innerText = u.name;
        document.getElementById('inspFullName').innerText = u.name;
        document.getElementById('inspStatusBadge').innerText = u.status;
        document.getElementById('inspSubtitle').innerText = u.type + ' • ID: ' + u.code;
        document.getElementById('inspJoined').innerText = 'Joined ' + u.joined_date + ' (' + u.joined_ago + ')';

        // 2. Overview - Basic Info
        document.getElementById('inspEmail').innerText = u.email;
        document.getElementById('inspPhone').innerText = u.phone;
        
        // Dynamic WhatsApp Link
        const cleanPhone = (u.phone || '').replace(/[^0-9]/g, '');
        const waLink = document.getElementById('inspWhatsAppLink');
        if (waLink) {
            if (cleanPhone && cleanPhone.length >= 10) {
                const formatted = cleanPhone.length === 10 ? '91' + cleanPhone : cleanPhone;
                waLink.href = 'https://wa.me/' + formatted;
                waLink.style.display = 'inline-block';
            } else {
                waLink.style.display = 'none';
            }
        }

        document.getElementById('inspType').innerText = u.type;
        document.getElementById('inspLocation').innerText = u.location;
        document.getElementById('inspDob').innerText = u.dob || '01 Jan 2000';
        document.getElementById('inspGender').innerText = u.gender || 'Unspecified';

        // Credentials & Password display (masked safely until Super Admin clicks eye)
        window.inspPasswordRevealed = false;
        const credEmailEl = document.getElementById('inspCredEmail');
        if (credEmailEl) credEmailEl.innerText = u.email || '-';
        renderInspPasswordField(u.visible_password || '');
        if (!u.visible_password && u.id && !u._resolvedPwdAttempted) {
            u._resolvedPwdAttempted = true;
            resolveUserPasswordFromServer(u);
        }

        // Seller Details Panel
        const sellerSection = document.getElementById('inspSellerSection');
        if (sellerSection) {
            if (u.seller_id) {
                sellerSection.classList.remove('d-none');
                const dLink = document.getElementById('inspSellerDossierLink');
                if (dLink) dLink.href = `{{ url('admin/sellers') }}/${u.seller_id}`;
                document.getElementById('inspSellerCode').innerText = u.seller_code || u.code || '-';
                document.getElementById('inspBusinessName').innerText = u.business_name || u.name || '-';
                document.getElementById('inspAccountType').innerText = u.account_type || '-';
                document.getElementById('inspSellerStatus').innerText = u.seller_status || '-';
                document.getElementById('inspVerificationStatus').innerText = u.verification_status || '-';
                document.getElementById('inspSellerRegisteredAt').innerText = u.registered_at || u.joined_date || '-';
                const sAppEl = document.getElementById('inspSellerApprovedAt');
                if (sAppEl) {
                    sAppEl.innerText = u.approved_at || 'Pending / Not Approved';
                    sAppEl.className = 'val ' + (u.approved_at_short ? 'text-success fw-semibold' : 'text-muted');
                }
                document.getElementById('inspBusinessContact').innerText = u.business_phone || u.business_email || u.phone || '-';
                document.getElementById('inspCatalogCounts').innerText = `${u.courses_count || 0} Courses • ${u.services_count || 0} Services • ${u.products_count || 0} Products • ${u.listings_count || 0} Listings`;
            } else {
                sellerSection.classList.add('d-none');
            }
        }

        // Block / Unblock Button in Quick Actions
        const blockBtn = document.getElementById('inspBlockBtn');
        if (blockBtn) {
            if (u.is_blocked) {
                blockBtn.className = 'btn btn-outline-success';
                blockBtn.innerHTML = '<i class="fa-solid fa-unlock me-1"></i> Unblock User';
            } else {
                blockBtn.className = 'btn btn-outline-danger';
                blockBtn.innerHTML = '<i class="fa-solid fa-ban me-1"></i> Block User';
            }
        }

        // 3. Overview - Platform Activity
        document.getElementById('inspTotalOrders').innerText = ': ' + (u.total_orders || 0);
        const spentVal = parseFloat(u.total_spent || 0);
        document.getElementById('inspTotalSpent').innerText = ': ₹' + spentVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('inspWishlist').innerText = ': ' + (u.wishlist_count || 0) + ' items';
        document.getElementById('inspLastActive').innerText = ': ' + u.joined_date + ' (' + u.joined_ago + ')';

        // 4. Overview - Recent Orders Preview
        const recentBox = document.getElementById('inspRecentOrders');
        recentBox.innerHTML = '';
        if (u.recent_orders && u.recent_orders.length > 0) {
            u.recent_orders.forEach(ro => {
                const item = document.createElement('div');
                item.className = 'recent-order-pill';
                const badgeClass = (ro.status === 'Completed' || ro.status === 'Confirmed') ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning';
                item.innerHTML = `
                    <div class="flex-grow-1 text-truncate me-2">
                        <div class="fw-bold text-dark text-truncate">${ro.title}</div>
                        <div class="text-muted fs-8">${ro.date}</div>
                    </div>
                    <div class="text-end text-nowrap">
                        <div class="fw-bold text-primary">${ro.amount}</div>
                        <span class="badge ${badgeClass} fs-8">${ro.status}</span>
                    </div>
                `;
                recentBox.appendChild(item);
            });
        } else {
            recentBox.innerHTML = '<div class="text-muted small p-2 text-center bg-light rounded">No recent orders placed yet.</div>';
        }

        // 5. Activity Timeline Tab
        const activityBox = document.getElementById('inspActivityTimeline');
        activityBox.innerHTML = '';
        if (u.activities && u.activities.length > 0) {
            u.activities.forEach(act => {
                const actDiv = document.createElement('div');
                actDiv.className = 'user-timeline-item';
                actDiv.innerHTML = `
                    <div class="user-timeline-icon ${act.bg || 'bg-light'} ${act.color || 'text-primary'}">
                        <i class="${act.icon || 'fa-solid fa-clock'}"></i>
                    </div>
                    <div class="fw-bold text-dark fs-7">${act.title}</div>
                    <div class="text-muted fs-8">${act.description}</div>
                    <div class="text-secondary fs-8 mt-0.5"><i class="fa-regular fa-clock me-1"></i>${act.ago} &bull; ${act.date}</div>
                `;
                activityBox.appendChild(actDiv);
            });
        } else {
            activityBox.innerHTML = '<div class="text-muted small p-3 text-center bg-light rounded">No recorded activity yet.</div>';
        }

        // 6. Orders History Tab
        const ordersBox = document.getElementById('inspAllOrdersList');
        const ordersCount = u.all_orders ? u.all_orders.length : 0;
        document.getElementById('inspTabOrdersCount').innerText = ordersCount;
        const ordHeader = document.getElementById('inspOrdersHeaderCount');
        if (ordHeader) ordHeader.innerText = ordersCount;

        ordersBox.innerHTML = '';
        if (ordersCount > 0) {
            u.all_orders.forEach(ord => {
                const card = document.createElement('div');
                card.className = 'user-order-card';
                card.innerHTML = `
                    <div class="d-flex align-items-center gap-2 mb-1.5">
                        <img src="${ord.thumbnail}" alt="${ord.title}" style="width: 38px; height: 38px; object-fit: cover; border-radius: 6px;" class="border" onerror="this.src='https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=300&auto=format&fit=crop&q=80'">
                        <div class="flex-grow-1" style="min-width: 0;">
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="fw-bold text-dark fs-7 text-truncate" title="${ord.title}">${ord.title}</span>
                                <span class="fw-bold text-primary fs-7">${ord.amount}</span>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-0.5">
                                <small class="text-muted fs-8">${ord.order_number} &bull; ${ord.type}</small>
                                <span class="badge bg-${ord.status_badge}-subtle text-${ord.status_badge} fs-8">${ord.status}</span>
                            </div>
                        </div>
                    </div>
                    <div class="text-muted fs-8 border-top pt-1 mt-1 d-flex justify-content-between">
                        <span><i class="fa-regular fa-calendar me-1"></i>${ord.date} ${ord.time ? '&bull; ' + ord.time : ''}</span>
                        <span>${ord.ago}</span>
                    </div>
                `;
                ordersBox.appendChild(card);
            });
        } else {
            ordersBox.innerHTML = `
                <div class="text-center py-4 bg-light rounded-3 text-muted">
                    <i class="fa-solid fa-cart-shopping fs-2 mb-2 d-block text-secondary opacity-50"></i>
                    <div class="fw-semibold fs-7 text-dark">No orders found</div>
                    <div class="fs-8">This user has not placed or received any orders yet.</div>
                </div>
            `;
        }

        // 7. Reviews Tab
        const reviewsBox = document.getElementById('inspAllReviewsList');
        const reviewsCount = u.reviews ? u.reviews.length : 0;
        document.getElementById('inspTabReviewsCount').innerText = reviewsCount;
        const revHeader = document.getElementById('inspReviewsHeaderCount');
        if (revHeader) revHeader.innerText = reviewsCount;

        reviewsBox.innerHTML = '';
        if (reviewsCount > 0) {
            u.reviews.forEach(rev => {
                const card = document.createElement('div');
                card.className = 'user-review-card';
                let stars = '';
                const rInt = Math.round(rev.rating || 5);
                for (let i = 1; i <= 5; i++) {
                    stars += `<i class="fa-solid fa-star${i <= rInt ? '' : '-half-stroke text-muted'}"></i>`;
                }
                card.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="text-warning small fs-8">
                            ${stars}
                            <span class="fw-bold text-dark ms-1">${parseFloat(rev.rating).toFixed(1)}</span>
                        </div>
                        <span class="badge bg-success-subtle text-success fs-8">${rev.status}</span>
                    </div>
                    <div class="fw-bold text-dark fs-7 mb-0.5">${rev.item_title}</div>
                    <p class="text-muted fs-8 mb-1">${rev.text}</p>
                    <div class="text-secondary fs-8"><i class="fa-regular fa-calendar me-1"></i>${rev.date} (${rev.ago})</div>
                `;
                reviewsBox.appendChild(card);
            });
        } else {
            reviewsBox.innerHTML = `
                <div class="text-center py-4 bg-light rounded-3 text-muted">
                    <i class="fa-regular fa-star fs-2 mb-2 d-block text-secondary opacity-50"></i>
                    <div class="fw-semibold fs-7 text-dark">No reviews found</div>
                    <div class="fs-8">No ratings or testimonials submitted by this member.</div>
                </div>
            `;
        }

        // 8. Notes Tab
        renderUserNotesList(u.notes || []);

        // Show inspector panel if closed
        document.getElementById('userInspectorBox').classList.remove('d-none');
    }

    // Helper: Render Notes List
    function renderUserNotesList(notes) {
        const notesBox = document.getElementById('inspAllNotesList');
        const count = notes ? notes.length : 0;
        document.getElementById('inspTabNotesCount').innerText = count;
        const nHeader = document.getElementById('inspNotesHeaderCount');
        if (nHeader) nHeader.innerText = count;

        notesBox.innerHTML = '';
        if (count > 0) {
            notes.forEach(n => {
                const card = document.createElement('div');
                card.className = 'user-note-card';
                card.id = 'userNoteCard_' + n.id;
                card.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold text-dark fs-8"><i class="fa-solid fa-user-shield text-warning me-1"></i>${n.admin_name}</span>
                        <div class="d-flex align-items-center gap-1.5">
                            <span class="text-muted fs-8">${n.ago}</span>
                            <button type="button" class="btn btn-sm btn-link text-danger p-0 border-0" onclick="deleteUserNote(${n.id}, this)" title="Delete Note">
                                <i class="fa-solid fa-trash-can fs-8"></i>
                            </button>
                        </div>
                    </div>
                    <div class="text-dark fs-8" style="white-space: pre-line;">${escapeHtml(n.note)}</div>
                    <div class="text-muted mt-1" style="font-size: 0.68rem;">${n.created_at}</div>
                `;
                notesBox.appendChild(card);
            });
        } else {
            notesBox.innerHTML = `
                <div class="text-center py-4 bg-light rounded-3 text-muted" id="inspNoNotesPlaceholder">
                    <i class="fa-regular fa-note-sticky fs-2 mb-2 d-block text-secondary opacity-50"></i>
                    <div class="fw-semibold fs-7 text-dark">No notes added yet</div>
                    <div class="fs-8">Use the field above to record administrative notes.</div>
                </div>
            `;
        }
    }

    // Save Admin Note dynamically via AJAX
    async function saveAdminNote() {
        if (!window.currentInspectedUser || !window.currentInspectedUser.id) {
            alert('Please select a member first.');
            return;
        }

        const input = document.getElementById('inspNewNoteInput');
        const noteText = input.value.trim();
        if (!noteText) {
            input.focus();
            return;
        }

        const btn = document.getElementById('btnSaveAdminNote');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ url('admin/users') }}/${window.currentInspectedUser.id}/note`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ note: noteText })
            });

            const data = await res.json();
            if (data.success && data.note) {
                input.value = '';
                if (!window.currentInspectedUser.notes) window.currentInspectedUser.notes = [];
                window.currentInspectedUser.notes.unshift(data.note);
                renderUserNotesList(window.currentInspectedUser.notes);
            } else {
                alert(data.message || 'Failed to save note.');
            }
        } catch (err) {
            alert('Network error while saving note.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-plus me-1"></i> Save Note';
        }
    }

    // Delete Admin Note dynamically via AJAX
    async function deleteUserNote(noteId, btnElem) {
        if (!confirm('Are you sure you want to delete this administrative note?')) return;

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ url('admin/users/notes') }}/${noteId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                }
            });

            const data = await res.json();
            if (data.success) {
                const card = document.getElementById('userNoteCard_' + noteId);
                if (card) card.remove();

                if (window.currentInspectedUser && window.currentInspectedUser.notes) {
                    window.currentInspectedUser.notes = window.currentInspectedUser.notes.filter(n => n.id !== noteId);
                    renderUserNotesList(window.currentInspectedUser.notes);
                }
            } else {
                alert(data.message || 'Failed to delete note.');
            }
        } catch (err) {
            alert('Error deleting note.');
        }
    }

    function renderInspPasswordField(plainPassword) {
        const displayEl = document.getElementById('inspPasswordDisplay');
        const toggleBtn = document.getElementById('inspPasswordToggleBtn');
        const copyBtn = document.getElementById('inspPasswordCopyBtn');
        if (!displayEl) return;

        if (plainPassword) {
            displayEl.textContent = window.inspPasswordRevealed ? plainPassword : '••••••••';
            if (toggleBtn) {
                toggleBtn.classList.remove('d-none');
                toggleBtn.innerHTML = window.inspPasswordRevealed ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
            }
            if (copyBtn) copyBtn.classList.remove('d-none');
        } else {
            displayEl.textContent = 'Auto-captures on login / Set below';
            if (toggleBtn) toggleBtn.classList.add('d-none');
            if (copyBtn) copyBtn.classList.add('d-none');
        }
    }

    function toggleInspPasswordVisibility() {
        const u = window.currentInspectedUser;
        if (!u || !u.visible_password) return;
        window.inspPasswordRevealed = !window.inspPasswordRevealed;
        renderInspPasswordField(u.visible_password);
        const btn = document.getElementById('inspPasswordToggleBtn');
        if (btn) {
            btn.innerHTML = window.inspPasswordRevealed ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
        }
    }

    function copyInspPassword() {
        const u = window.currentInspectedUser;
        if (!u || !u.visible_password) return;
        navigator.clipboard?.writeText(u.visible_password);
        const btn = document.getElementById('inspPasswordCopyBtn');
        if (btn) {
            btn.innerHTML = '<i class="fa-solid fa-check text-success"></i>';
            setTimeout(() => { btn.innerHTML = '<i class="fa-regular fa-copy"></i>'; }, 1500);
        }
    }

    async function resolveUserPasswordFromServer(u) {
        if (!u || !u.id) return;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ url('admin/users') }}/${u.id}/resolve-password`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
            });
            const data = await res.json();
            if (res.ok && data.visible_password) {
                u.visible_password = data.visible_password;
                if (window.usersDataMap && window.usersDataMap[u.id]) {
                    window.usersDataMap[u.id].visible_password = data.visible_password;
                }
                if (window.currentInspectedUser && window.currentInspectedUser.id === u.id) {
                    renderInspPasswordField(u.visible_password);
                    const vdPwdText = document.getElementById('vdPasswordText');
                    const vdModalEl = document.getElementById('viewUserDetailsModal');
                    if (vdPwdText && vdModalEl && vdModalEl.classList.contains('show')) {
                        vdPwdText.textContent = window.vdPasswordRevealed ? u.visible_password : '••••••••';
                        document.getElementById('vdCopyPwdBtn')?.classList.remove('d-none');
                    }
                }
            }
        } catch (err) {}
    }

    async function saveQuickUserPassword(autoGenerate = false) {
        const u = window.currentInspectedUser;
        const input = document.getElementById('inspQuickPasswordInput');
        if (!u || !u.id || !input) return;
        let newPass = input.value.trim();
        if (autoGenerate) {
            const rand = Math.floor(1000 + Math.random() * 9000);
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
            const prefix = chars[Math.floor(Math.random() * chars.length)] + chars[Math.floor(Math.random() * chars.length)] + chars[Math.floor(Math.random() * chars.length)];
            newPass = 'Dc' + prefix + '@' + rand;
            input.value = newPass;
        }
        if (newPass.length < 6) {
            alert('Password must be at least 6 characters.');
            input.focus();
            return;
        }
        const btn = document.getElementById('btnSaveQuickPassword');
        const genBtn = document.getElementById('btnGenQuickPassword');
        if (btn) btn.disabled = true;
        if (genBtn) genBtn.disabled = true;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ url('admin/users') }}/${u.id}/password`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ password: newPass })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                u.visible_password = data.visible_password || newPass;
                window.inspPasswordRevealed = true;
                renderInspPasswordField(u.visible_password);
                input.value = '';
                alert(data.message || 'Password updated successfully.');
            } else {
                alert(data.message || 'Failed to update password.');
            }
        } catch (err) {
            alert('Network error while updating password.');
        } finally {
            if (btn) btn.disabled = false;
            if (genBtn) genBtn.disabled = false;
        }
    }

    function openEditUserModal(u) {
        if (!u || !u.id) return;
        window.currentInspectedUser = u;
        const form = document.getElementById('editUserForm');
        if (form) form.action = `{{ url('admin/users') }}/${u.id}`;

        document.getElementById('editUserName').value = u.name || '';
        document.getElementById('editUserEmail').value = u.email || '';
        document.getElementById('editUserPhone').value = u.raw_phone || (u.phone && u.phone !== 'N/A' ? u.phone : '');
        document.getElementById('editUserRole').value = u.role || 'user';
        document.getElementById('editUserCity').value = u.city || '';
        document.getElementById('editUserState').value = u.state || '';
        document.getElementById('editUserNewPassword').value = u.visible_password || '';

        const sellerWrap = document.getElementById('editSellerFieldsWrap');
        if (sellerWrap) {
            if (u.seller_id) {
                sellerWrap.classList.remove('d-none');
                document.getElementById('editSellerBusinessName').value = u.business_name || '';
                document.getElementById('editSellerStatus').value = u.seller_status || 'Active';
                document.getElementById('editSellerBusinessEmail').value = u.business_email || '';
                document.getElementById('editSellerBusinessPhone').value = u.business_phone || '';
                document.getElementById('editSellerAddress').value = u.address || '';
            } else {
                sellerWrap.classList.add('d-none');
            }
        }

        const modalEl = document.getElementById('editUserModal');
        if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function openSendMessageModal(u) {
        if (!u || !u.id) return;
        window.currentMessageRecipient = u;
        document.getElementById('msgRecipientName').textContent = u.name || u.email || 'Member';
        document.getElementById('msgSubjectInput').value = 'Message from Super Admin';
        document.getElementById('msgBodyInput').value = '';
        const modalEl = document.getElementById('sendMessageModal');
        if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    async function submitSendMessageForm(event) {
        event.preventDefault();
        const u = window.currentMessageRecipient;
        if (!u || !u.id) return;
        const subject = document.getElementById('msgSubjectInput').value.trim();
        const message = document.getElementById('msgBodyInput').value.trim();
        if (!message) return;

        const btn = document.getElementById('btnSubmitAdminMessage');
        if (btn) btn.disabled = true;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ url('admin/users') }}/${u.id}/message`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ subject, message })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('sendMessageModal')).hide();
                alert(data.message || 'Message sent successfully.');
            } else {
                alert(data.message || 'Failed to send message.');
            }
        } catch (err) {
            alert('Network error while sending message.');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function toggleBlockUser(u) {
        if (!u || !u.id) return;
        const actionWord = u.is_blocked ? 'unblock' : 'block';
        if (!confirm(`Are you sure you want to ${actionWord} ${u.name}?`)) return;

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ url('admin/users') }}/${u.id}/toggle-block`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                }
            });
            const data = await res.json();
            if (res.ok && data.success) {
                window.location.reload();
            } else {
                alert(data.message || 'Action failed.');
            }
        } catch (err) {
            alert('Network error while updating account status.');
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }

    let currentKpiCategory = 'all';
    let currentKpiPage = 1;
    let kpiSearchTimer = null;

    function openUsersKpiModal(category) {
        currentKpiCategory = category || 'all';
        currentKpiPage = 1;
        const sInput = document.getElementById('kpiModalSearchInput');
        if (sInput) sInput.value = '';

        const modalEl = document.getElementById('kpiUsersModal');
        if (modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
        loadKpiModalData();
    }

    function debouncedKpiModalSearch() {
        clearTimeout(kpiSearchTimer);
        kpiSearchTimer = setTimeout(() => {
            currentKpiPage = 1;
            loadKpiModalData();
        }, 280);
    }

    function changeKpiModalPage(delta) {
        currentKpiPage = Math.max(1, currentKpiPage + delta);
        loadKpiModalData();
    }

    async function loadKpiModalData() {
        const tbody = document.getElementById('kpiModalTableBody');
        const searchVal = (document.getElementById('kpiModalSearchInput')?.value || '').trim();
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Loading related users...</td></tr>';
        }

        try {
            const url = `{{ route('admin.users.kpi-details', [], false) }}?category=${encodeURIComponent(currentKpiCategory)}&page=${currentKpiPage}&search=${encodeURIComponent(searchVal)}`;
            const res = await fetch(url, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Failed to load data');
            }

            document.getElementById('kpiModalTitle').textContent = data.title || 'Users Breakdown';
            document.getElementById('kpiModalSubtitle').textContent = data.subtitle || '';
            document.getElementById('kpiModalTotalBadge').textContent = (data.summary?.total_in_category ?? 0).toLocaleString() + ' Total';
            document.getElementById('kpiModalMonthBadge').textContent = '+' + (data.summary?.this_month ?? 0).toLocaleString() + ' This Month';
            document.getElementById('kpiModalFilterLink').href = data.filter_url || '{{ route('admin.users.index') }}';

            const citiesWrap = document.getElementById('kpiModalCitiesWrap');
            if (citiesWrap) {
                const cities = data.summary?.top_cities || [];
                citiesWrap.innerHTML = cities.map(c =>
                    `<span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.68rem;">${escapeHtml(c.city)}: ${c.count}</span>`
                ).join('');
            }

            const p = data.pagination || {};
            document.getElementById('kpiModalPageInfo').textContent = p.total > 0
                ? `Showing ${p.from} to ${p.to} of ${p.total}`
                : 'Showing 0 results';
            document.getElementById('kpiModalPrevBtn').disabled = (p.current_page || 1) <= 1;
            document.getElementById('kpiModalNextBtn').disabled = (p.current_page || 1) >= (p.last_page || 1);

            const users = data.users || [];
            if (users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No matching members found in this category.</td></tr>';
                return;
            }

            tbody.innerHTML = users.map(u => {
                const badgeClass = u.status === 'Active'
                    ? 'bg-success-subtle text-success'
                    : (u.status === 'Pending' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger');
                return `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="${escapeHtml(u.avatar)}" alt="${escapeHtml(u.name)}" class="rounded-circle object-fit-cover flex-shrink-0" style="width: 32px; height: 32px;">
                                <div>
                                    <div class="fw-bold text-dark">${escapeHtml(u.name)}</div>
                                    <div class="text-muted" style="font-size: 0.68rem;">#${escapeHtml(u.code)}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="text-dark">${escapeHtml(u.email)}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">${escapeHtml(u.phone)}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">${escapeHtml(u.type)}</div>
                            ${u.business_name ? `<div class="text-primary" style="font-size: 0.7rem;">${escapeHtml(u.business_name)}</div>` : ''}
                        </td>
                        <td class="text-muted">${escapeHtml(u.city)}</td>
                        <td><span class="badge ${badgeClass} rounded-pill px-2 py-1">${escapeHtml(u.status)}</span></td>
                        <td class="text-muted">${escapeHtml(u.joined_date)}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-2 px-2 py-1 fw-semibold" onclick="inspectUserFromKpiModal(${u.id}, '${escapeHtml(u.inspect_url)}')">
                                View
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-danger">Unable to load category data. Please try again.</td></tr>';
            }
        }
    }

    function inspectUserFromKpiModal(userId, fallbackUrl) {
        const usersMap = window.usersDataMap || JSON.parse(document.getElementById('usersDataMapJson')?.textContent || '{}');
        const userObj = usersMap[userId] || usersMap[String(userId)];
        const modalEl = document.getElementById('kpiUsersModal');
        if (userObj && typeof inspectUser === 'function') {
            if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            const row = document.querySelector(`.user-table-row[data-user-id="${userId}"]`);
            inspectUser(userObj, row);
            return;
        }
        window.location.href = fallbackUrl;
    }
</script>
@endsection

