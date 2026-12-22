@extends('admin.layouts.admin')

@section('title', ($isPendingTab ? 'Pending Seller Approvals' : 'Sellers Management') . ' - Super Admin')

@section('styles')
<style>
    .seller-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.1rem 1.25rem;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        position: relative;
        cursor: pointer;
    }
    .seller-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.1);
        border-color: #93c5fd;
    }
    .seller-kpi-card.active-kpi {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
        background: #f8faff;
    }
    .kpi-icon-circle {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .kpi-icon-blue { background: #eff6ff; color: #2563eb; }
    .kpi-icon-green { background: #ecfdf5; color: #059669; }
    .kpi-icon-amber { background: #fffbeb; color: #d97706; }
    .kpi-icon-rose { background: #fff1f2; color: #e11d48; }
    .kpi-icon-purple { background: #f5f3ff; color: #7c3aed; }
    .kpi-icon-sky { background: #f0f9ff; color: #0284c7; }

    .nav-tabs-sellers {
        border-bottom: 2px solid #e2e8f0;
        gap: 0.25rem;
    }
    .nav-tabs-sellers .nav-link {
        border: none;
        color: #64748b;
        font-weight: 600;
        font-size: 0.85rem;
        padding: 0.65rem 1.15rem;
        border-radius: 8px 8px 0 0;
        background: transparent;
        transition: all 0.15s ease;
        text-decoration: none;
        position: relative;
    }
    .nav-tabs-sellers .nav-link:hover {
        color: #0f172a;
        background: #f8fafc;
    }
    .nav-tabs-sellers .nav-link.active {
        color: #0066ff;
        background: transparent;
        font-weight: 700;
    }
    .nav-tabs-sellers .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        right: 0;
        height: 2px;
        background-color: #0066ff;
    }

    .status-pill {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.2rem 0.65rem;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .status-pill.active { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
    .status-pill.pending { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
    .status-pill.suspended { background: #fff1f2; color: #e11d48; border: 1px solid #fecdd3; }
    .status-pill.rejected { background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; }

    .type-badge {
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.2rem 0.55rem;
        border-radius: 6px;
        background: #f1f5f9;
        color: #334155;
    }
    .type-badge.institute { background: #eff6ff; color: #1d4ed8; }
    .type-badge.individual { background: #fdf2f8; color: #be185d; }
    .type-badge.agency { background: #f0fdf4; color: #15803d; }
    .type-badge.company { background: #fff7ed; color: #c2410c; }

    .seller-row {
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .seller-row:hover {
        background-color: #f8fafc;
    }
    .seller-row.selected-row {
        background-color: #eff6ff;
    }

    .inspector-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        position: sticky;
        top: 80px;
    }
    .stat-metric-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.75rem;
    }

    /* Custom Sellers Pagination */
    .sellers-pagination-links nav > div:first-child {
        display: none !important;
    }
    .sellers-pagination-links .pagination {
        margin-bottom: 0;
    }
    .sellers-pagination-links .page-link {
        padding: 0.25rem 0.55rem;
        font-size: 0.78rem;
        border-radius: 6px;
        margin: 0 1px;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-0">

    <!-- Header matching Screenshot 2 -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">Sellers Management</h4>
            <p class="text-muted small mb-0">Manage all sellers, stores, approvals, verifications and performance.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.coming-soon', 'export-sellers') }}" class="btn btn-outline-secondary btn-sm px-3 fw-medium">
                <i class="fa-solid fa-arrow-up-from-bracket me-1 text-muted"></i> Export
            </a>
            <a href="{{ route('seller.register') }}" target="_blank" class="btn btn-primary btn-sm px-3 fw-medium">
                <i class="fa-solid fa-plus me-1"></i> Add Seller
            </a>
        </div>
    </div>

    <!-- 6 KPI Metrics Cards (Interactive with Live Breakdown Modal) -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Total Sellers -->
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="seller-kpi-card h-100 {{ (!request('status') || request('status') === 'all') && !request('tab') ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="all" onclick="openSellersKpiModal('all')" onkeydown="if(event.key==='Enter') openSellersKpiModal('all')">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Total Sellers</span>
                    <div class="kpi-icon-circle kpi-icon-blue">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="fs-4 fw-bold text-dark">{{ $stats['total'] ?? '0' }}</span>
                    <span class="badge bg-success-subtle text-success small fw-semibold">↑ {{ $stats['total_growth'] ?? '0%' }}</span>
                </div>
                <div class="text-muted d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                    <span>{{ $stats['total_sub'] ?? '+0 this month' }}</span>
                    <i class="fa-solid fa-up-right-from-square opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Card 2: Active Sellers -->
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="seller-kpi-card h-100 {{ request('status') === 'active' || request('tab') === 'active' ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="active" onclick="openSellersKpiModal('active')" onkeydown="if(event.key==='Enter') openSellersKpiModal('active')">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Active Sellers</span>
                    <div class="kpi-icon-circle kpi-icon-green">
                        <i class="fa-solid fa-check"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="fs-4 fw-bold text-dark">{{ $stats['active'] ?? '0' }}</span>
                    <span class="badge bg-success-subtle text-success small fw-semibold">↑ {{ $stats['active_growth'] ?? '0%' }}</span>
                </div>
                <div class="text-muted d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                    <span>{{ $stats['active_sub'] ?? '0% of total' }}</span>
                    <i class="fa-solid fa-up-right-from-square opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Card 3: Pending Approval -->
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="seller-kpi-card h-100 {{ request('status') === 'pending' || request('tab') === 'pending' ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="pending" onclick="openSellersKpiModal('pending')" onkeydown="if(event.key==='Enter') openSellersKpiModal('pending')">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Pending Approval</span>
                    <div class="kpi-icon-circle kpi-icon-amber">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="fs-4 fw-bold text-dark">{{ $stats['pending'] ?? '0' }}</span>
                    @if(!empty($stats['pending']) && $stats['pending'] != '0')
                        <span class="badge bg-warning-subtle text-warning small fw-semibold">↑ {{ $stats['pending_growth'] ?? '0%' }}</span>
                    @endif
                </div>
                <div class="text-muted d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                    <span>{{ $stats['pending_sub'] ?? 'Needs review' }}</span>
                    <i class="fa-solid fa-up-right-from-square opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Card 4: Suspended -->
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="seller-kpi-card h-100 {{ request('status') === 'suspended' || request('tab') === 'suspended' ? 'active-kpi' : '' }}" role="button" tabindex="0" data-kpi-category="suspended" onclick="openSellersKpiModal('suspended')" onkeydown="if(event.key==='Enter') openSellersKpiModal('suspended')">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Suspended</span>
                    <div class="kpi-icon-circle kpi-icon-rose">
                        <i class="fa-solid fa-ban"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="fs-4 fw-bold text-dark">{{ $stats['suspended'] ?? '0' }}</span>
                </div>
                <div class="text-muted d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                    <span>{{ $stats['suspended_sub'] ?? 'None suspended' }}</span>
                    <i class="fa-solid fa-up-right-from-square opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Card 5: Total Revenue -->
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="seller-kpi-card h-100" role="button" tabindex="0" data-kpi-category="revenue" onclick="openSellersKpiModal('revenue')" onkeydown="if(event.key==='Enter') openSellersKpiModal('revenue')">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Total Revenue</span>
                    <div class="kpi-icon-circle kpi-icon-purple">
                        <i class="fa-solid fa-indian-rupee-sign"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="fs-4 fw-bold text-dark">{{ $stats['total_revenue'] ?? '₹0.00' }}</span>
                    @if(!empty($stats['revenue_growth']) && $stats['revenue_growth'] != '0%')
                        <span class="badge bg-success-subtle text-success small fw-semibold">↑ {{ $stats['revenue_growth'] }}</span>
                    @endif
                </div>
                <div class="text-muted d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                    <span>{{ $stats['revenue_sub'] ?? '+₹0.00 this month' }}</span>
                    <i class="fa-solid fa-up-right-from-square opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Card 6: Payout Due -->
        <div class="col-12 col-sm-6 col-xl-2">
            <div class="seller-kpi-card h-100" role="button" tabindex="0" data-kpi-category="payout_due" onclick="openSellersKpiModal('payout_due')" onkeydown="if(event.key==='Enter') openSellersKpiModal('payout_due')">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-medium">Payout Due</span>
                    <div class="kpi-icon-circle kpi-icon-blue">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="fs-4 fw-bold text-dark">{{ $stats['payout_due'] ?? '₹0.00' }}</span>
                </div>
                <div class="text-muted d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                    <span>Pending settlements</span>
                    <i class="fa-solid fa-up-right-from-square opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs matching Screenshot 2 -->
    <div class="mb-3" data-live-sync="sellers-tabs">
        <nav class="nav nav-tabs-sellers">
            <a href="{{ route('admin.sellers.index') }}" class="nav-link {{ (!request('status') || request('status') === 'all') && !request('tab') ? 'active' : '' }}">
                All Sellers ({{ number_format($counts['all'] ?? 0) }})
            </a>
            <a href="{{ route('admin.sellers.index', ['status' => 'pending']) }}" class="nav-link {{ request('status') === 'pending' || request('tab') === 'pending' ? 'active' : '' }}">
                Pending ({{ number_format($counts['pending'] ?? 0) }})
            </a>
            <a href="{{ route('admin.sellers.index', ['status' => 'active']) }}" class="nav-link {{ request('status') === 'active' || request('tab') === 'active' ? 'active' : '' }}">
                Active ({{ number_format($counts['active'] ?? 0) }})
            </a>
            <a href="{{ route('admin.sellers.index', ['status' => 'suspended']) }}" class="nav-link {{ request('status') === 'suspended' || request('tab') === 'suspended' ? 'active' : '' }}">
                Suspended ({{ number_format($counts['suspended'] ?? 0) }})
            </a>
            <a href="{{ route('admin.sellers.index', ['status' => 'top_sellers']) }}" class="nav-link {{ request('status') === 'top_sellers' ? 'active' : '' }}">
                Top Sellers ({{ number_format($counts['top_sellers'] ?? 0) }})
            </a>
            <a href="{{ route('admin.sellers.index', ['status' => 'new_sellers']) }}" class="nav-link {{ request('status') === 'new_sellers' ? 'active' : '' }}">
                New Sellers ({{ number_format($counts['new_sellers'] ?? 0) }})
            </a>
        </nav>
    </div>

    <!-- Filter & Search Toolbar matching Screenshot 2 -->
    <div class="bg-white p-3 rounded-3 border mb-3">
        <form method="GET" action="{{ route('admin.sellers.index') }}" class="row g-2 align-items-center" id="sellersFilterForm">
            <!-- Search box -->
            <div class="col-12 col-lg-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-transparent border-end-0 text-muted">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" name="q" value="{{ request('q') ?: request('search') }}" class="form-control border-start-0 ps-0" placeholder="Search name, email, mobile, code, store...">
                    @if(request('q') ?: request('search'))
                        <a href="{{ route('admin.sellers.index', array_filter(request()->except(['q', 'search']))) }}" class="input-group-text bg-white border-start-0 text-muted text-decoration-none" title="Clear search">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    @endif
                    <button type="submit" class="btn btn-primary px-2.5 fw-semibold">Search</button>
                </div>
            </div>

            <!-- Category -->
            <div class="col-6 col-lg-2">
                <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all">All Categories</option>
                    <option value="Courses" {{ request('category') === 'Courses' ? 'selected' : '' }}>Courses</option>
                    <option value="Services" {{ request('category') === 'Services' ? 'selected' : '' }}>Services</option>
                    <option value="Products" {{ request('category') === 'Products' ? 'selected' : '' }}>Products</option>
                </select>
            </div>

            <!-- Type -->
            <div class="col-6 col-lg-2">
                <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all">All Types</option>
                    <option value="Institute" {{ request('type') === 'Institute' ? 'selected' : '' }}>Institute</option>
                    <option value="Individual" {{ request('type') === 'Individual' ? 'selected' : '' }}>Individual</option>
                    <option value="Agency" {{ request('type') === 'Agency' ? 'selected' : '' }}>Agency</option>
                    <option value="Company" {{ request('type') === 'Company' ? 'selected' : '' }}>Company</option>
                </select>
            </div>

            <!-- Status Dropdown -->
            <div class="col-6 col-lg-1">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" {{ (!request('status') || request('status') === 'all') ? 'selected' : '' }}>All Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="top_sellers" {{ request('status') === 'top_sellers' ? 'selected' : '' }}>Top Verified</option>
                    <option value="new_sellers" {{ request('status') === 'new_sellers' ? 'selected' : '' }}>New Sellers</option>
                </select>
            </div>

            <!-- Location Dropdown -->
            <div class="col-6 col-lg-2">
                <select name="location" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all">All Locations</option>
                    @foreach(['Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Mumbai', 'Bengaluru', 'Pune', 'Delhi', 'Hyderabad', 'Indore', 'Jaipur'] as $locOpt)
                        <option value="{{ $locOpt }}" {{ strtolower((string)$selectedLoc) === strtolower($locOpt) ? 'selected' : '' }}>{{ $locOpt }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Joined Date Filter -->
            <div class="col-8 col-lg-1">
                <select name="date_range" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" {{ ($dateRange ?? 'all') === 'all' ? 'selected' : '' }}>All Dates</option>
                    <option value="today" {{ ($dateRange ?? '') === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="7days" {{ ($dateRange ?? '') === '7days' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="30days" {{ ($dateRange ?? '') === '30days' ? 'selected' : '' }}>Last 30 Days</option>
                    <option value="this_month" {{ ($dateRange ?? '') === 'this_month' ? 'selected' : '' }}>This Month</option>
                    <option value="3months" {{ ($dateRange ?? '') === '3months' ? 'selected' : '' }}>Last 3 Months</option>
                </select>
            </div>

            <!-- Reset -->
            <div class="col-4 col-lg-1 text-end">
                <a href="{{ route('admin.sellers.index') }}" class="btn btn-sm btn-link text-decoration-none text-muted p-0">Reset</a>
            </div>
        </form>
    </div>

    <!-- Main Content Area: Table + Right Inspector Panel -->
    <div class="row g-3" id="liveSearchResults">
        <!-- Left: Sellers Table -->
        <div class="col-12 col-xl-8">
            <div class="bg-white border rounded-3 shadow-sm overflow-hidden">
                @include('admin.partials.bulk-approve-bar', ['entity' => 'sellers', 'label' => 'Sellers', 'pendingCount' => $counts['pending'] ?? 0])
                <div class="table-responsive">
                    <table class="table align-middle table-hover mb-0" id="sellersTable">
                        <thead class="table-light text-muted small">
                            <tr>
                                <th style="width: 32px;"><input type="checkbox" class="form-check-input" id="checkAll" onchange="toggleAllBulkCheckboxes(this, 'sellers', '.bulk-row-check-sellers')"></th>
                                <th style="width: 36px;">#</th>
                                <th>Seller / Store</th>
                                <th>Type</th>
                                <th>Category</th>
                                <th>Location</th>
                                <th class="text-center">Products</th>
                                <th>Status</th>
                                <th>Registered / Approved</th>
                                <th>Revenue</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @php $sellersPayloadMap = []; @endphp
                            @forelse($sellers as $idx => $s)
                                @php
                                    $id = is_array($s) ? ($s['id'] ?? $idx + 1) : $s->id;
                                    $name = is_array($s) ? ($s['name'] ?? 'Store') : ($s->businessDetail?->business_name ?? $s->user?->name ?? 'Store');
                                    $sellerCode = is_array($s)
                                        ? (($s['seller_code'] ?? '') ?: ('DC-SELL-' . str_pad($id, 6, '0', STR_PAD_LEFT)))
                                        : (($s->seller_code ?? '') ?: ('DC-SELL-' . str_pad($id, 6, '0', STR_PAD_LEFT)));
                                    $email = is_array($s) ? ($s['email'] ?? '') : ($s->user?->email ?? ($s->businessDetail?->business_email ?? ''));
                                    $mobile = is_array($s) ? ($s['mobile'] ?? '+91 98765 00000') : ($s->user?->phone ?? '+91 98765 00000');
                                    $type = is_array($s) ? ($s['type'] ?? 'Institute') : ucfirst($s->account_type ?? 'Institute');
                                    $category = is_array($s) ? ($s['category'] ?? 'Courses, Services') : 'Courses, Services';
                                    $location = is_array($s) ? ($s['location'] ?? 'Ahmedabad, Gujarat') : (($s->businessDetail?->city ?? 'Ahmedabad') . ', ' . ($s->businessDetail?->state ?? 'Gujarat'));
                                    $productsCount = is_array($s) ? ($s['products_count'] ?? 10) : 5;
                                    $rawStatus = is_array($s) ? ($s['status'] ?? 'Active') : ($s->seller_status ?? 'Pending');
                                    $statusText = in_array(strtolower($rawStatus), ['active']) ? 'Active' : (in_array(strtolower($rawStatus), ['suspended']) ? 'Suspended' : 'Pending');
                                    $joinedOn = is_array($s) ? ($s['joined_on'] ?? 'Recent') : (($s->registration_date ?: $s->created_at)?->format('d M Y, h:i A') ?? 'Recent');
                                    $registeredShort = is_array($s) ? ($s['registered_short'] ?? $joinedOn) : (($s->registration_date ?: $s->created_at)?->format('d M Y') ?? 'Recent');
                                    $approvedAt = is_array($s) ? ($s['approved_at'] ?? 'Pending / Not Approved') : ($s->approved_at ? $s->approved_at->format('d M Y, h:i A') : 'Pending / Not Approved');
                                    $approvedShort = is_array($s) ? ($s['approved_short'] ?? '—') : ($s->approved_at ? $s->approved_at->format('d M Y') : '—');
                                    $revenue = is_array($s) ? ($s['revenue'] ?? '₹45,000') : '₹45,000';
                                    $totalOrders = is_array($s) ? ($s['total_orders'] ?? 120) : 120;
                                    $rating = is_array($s) ? ($s['rating'] ?? 4.8) : 4.8;
                                    $reviewsCount = is_array($s) ? ($s['reviews_count'] ?? 420) : 35;
                                    $branchesCount = is_array($s) ? ($s['branches_count'] ?? 1) : 1;
                                    $address = is_array($s) ? ($s['address'] ?? ($location)) : ($s->businessDetail?->address ?? $location);
                                    $logo = is_array($s) ? ($s['logo'] ?? '') : '';
                                    if (!$logo) {
                                        $logo = 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=0066ff&color=fff';
                                    }
                                    $storeSlug = is_array($s) ? ($s['store_slug'] ?? \Illuminate\Support\Str::slug($name)) : \Illuminate\Support\Str::slug($name);
                                    $isVerified = is_array($s) ? !empty($s['is_verified']) : ($s->verification_status === \App\Models\Seller::VERIFICATION_VERIFIED);

                                    $typeClass = match(strtolower($type)) {
                                        'institute' => 'institute',
                                        'individual' => 'individual',
                                        'agency' => 'agency',
                                        'company' => 'company',
                                        default => '',
                                    };
                                    $statusClass = match(strtolower($statusText)) {
                                        'active' => 'active',
                                        'pending' => 'pending',
                                        'suspended' => 'suspended',
                                        default => 'rejected',
                                    };

                                    $sellerPayload = [
                                        'id' => $id,
                                        'user_id' => is_array($s) ? ($s['user_id'] ?? null) : $s->user_id,
                                        'name' => $name,
                                        'owner_name' => is_array($s) ? ($s['owner_name'] ?? $name) : ($s->user?->name ?? $name),
                                        'seller_code' => $sellerCode,
                                        'email' => $email,
                                        'mobile' => $mobile,
                                        'visible_password' => is_array($s) ? ($s['visible_password'] ?? null) : $s->user?->getAdminVisiblePassword(),
                                        'type' => $type,
                                        'category' => $category,
                                        'location' => $location,
                                        'products_count' => $productsCount,
                                        'status' => $statusText,
                                        'joined_on' => $joinedOn,
                                        'registered_short' => $registeredShort,
                                        'approved_at' => $approvedAt,
                                        'approved_short' => $approvedShort,
                                        'revenue' => $revenue,
                                        'total_orders' => $totalOrders,
                                        'rating' => $rating,
                                        'reviews_count' => $reviewsCount,
                                        'branches_count' => $branchesCount,
                                        'address' => $address,
                                        'logo' => $logo,
                                        'store_slug' => $storeSlug,
                                        'is_verified' => $isVerified,
                                    ];
                                    $sellersPayloadMap[$id] = $sellerPayload;
                                @endphp
                                <tr class="seller-row {{ $idx === 0 ? 'selected-row' : '' }}" onclick="inspectSellerById({{ $id }}, this)" ondblclick="window.location='{{ route('admin.sellers.show', $id) }}'" title="Click to inspect, double-click for full dossier">
                                    <td onclick="event.stopPropagation();"><input type="checkbox" class="form-check-input bulk-row-check-sellers" value="{{ $id }}" onchange="refreshBulkApproveState('sellers', '.bulk-row-check-sellers')"></td>
                                    <td class="text-muted">{{ ($sellers instanceof \Illuminate\Pagination\LengthAwarePaginator ? $sellers->firstItem() : 1) + $idx }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="{{ $logo }}" alt="{{ $name }}" class="rounded border" style="width: 38px; height: 38px; object-fit: contain; background: #f8fafc;">
                                            <div>
                                                <div class="d-flex align-items-center gap-1">
                                                    <a href="{{ route('admin.sellers.show', $id) }}" class="fw-semibold text-dark text-decoration-none hover-primary" title="Open Full Seller Dossier">{{ $name }}</a>
                                                    @if($isVerified)
                                                        <i class="fa-solid fa-circle-check text-primary" style="font-size: 0.8rem;" title="Verified Seller"></i>
                                                    @endif
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge bg-light text-muted border py-0 px-1 font-monospace" style="font-size: 0.65rem;">{{ $sellerCode }}</span>
                                                    <span class="text-muted" style="font-size: 0.75rem;">{{ $email }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="type-badge {{ $typeClass }}">{{ $type }}</span>
                                    </td>
                                    <td>
                                        <span class="text-dark">{{ $category }}</span>
                                    </td>
                                    <td>
                                        <span class="text-muted">{{ $location }}</span>
                                    </td>
                                    <td class="text-center fw-semibold">
                                        {{ $productsCount }}
                                    </td>
                                    <td>
                                        <span class="status-pill {{ $statusClass }}">
                                            <i class="fa-solid fa-circle" style="font-size: 0.4rem;"></i>
                                            {{ $statusText }}
                                        </span>
                                    </td>
                                    <td style="font-size: 0.76rem; white-space: nowrap;">
                                        <div class="text-dark"><span class="text-muted">Reg:</span> {{ $registeredShort }}</div>
                                        <div class="{{ $approvedShort !== '—' ? 'text-success fw-semibold' : 'text-muted' }}"><span class="text-muted fw-normal">App:</span> {{ $approvedShort }}</div>
                                    </td>
                                    <td class="fw-bold text-dark">
                                        {{ $revenue }}
                                    </td>
                                    <td class="text-end" onclick="event.stopPropagation();">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-light border-0 py-0 px-2" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'>
                                                <i class="fa-solid fa-ellipsis"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                <li>
                                                    <a class="dropdown-item small" href="{{ url('/sellers/' . $storeSlug) }}" target="_blank">
                                                        <i class="fa-solid fa-arrow-up-right-from-square me-2 text-primary"></i> View Public Store
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item small" href="{{ route('admin.sellers.show', $id) }}">
                                                        <i class="fa-regular fa-id-card me-2 text-info"></i> Full Seller Dossier
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider my-1"></li>
                                                @if(strtolower($statusText) === 'pending')
                                                    <li>
                                                        <form method="POST" action="{{ route('admin.sellers.approve', $id) }}">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item small text-success">
                                                                <i class="fa-solid fa-check me-2"></i> Approve Seller
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form method="POST" action="{{ route('admin.sellers.reject', $id) }}">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item small text-danger">
                                                                <i class="fa-solid fa-xmark me-2"></i> Reject Application
                                                            </button>
                                                        </form>
                                                    </li>
                                                @elseif(strtolower($statusText) === 'active')
                                                    <li>
                                                        <form method="POST" action="{{ route('admin.sellers.suspend', $id) }}">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item small text-danger">
                                                                <i class="fa-solid fa-ban me-2"></i> Suspend Seller
                                                            </button>
                                                        </form>
                                                    </li>
                                                @else
                                                    <li>
                                                        <form method="POST" action="{{ route('admin.sellers.reactivate', $id) }}">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item small text-success">
                                                                <i class="fa-solid fa-rotate-left me-2"></i> Reactivate Seller
                                                            </button>
                                                        </form>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-store fs-1 mb-2 text-muted"></i>
                                        <p class="mb-0">No sellers found matching the selected filter criteria.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer Pagination Bar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center p-3 border-top bg-light small gap-2">
                    <span class="text-muted">
                        @if($sellers instanceof \Illuminate\Pagination\LengthAwarePaginator)
                            Showing {{ $sellers->firstItem() ?? 0 }} to {{ $sellers->lastItem() ?? 0 }} of {{ number_format($sellers->total()) }} sellers
                        @else
                            Showing 1 to {{ count($sellers) }} of {{ number_format($counts['all'] ?? 0) }} sellers
                        @endif
                    </span>
                    <div class="d-flex align-items-center gap-2">
                        @if($sellers instanceof \Illuminate\Pagination\LengthAwarePaginator && $sellers->hasPages())
                            <div class="sellers-pagination-links">
                                {{ $sellers->links('pagination::bootstrap-5') }}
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
        </div>

        <!-- Right: Interactive Seller Inspector Panel matching Screenshot 2 -->
        <div class="col-12 col-xl-4">
            <div class="inspector-panel p-3 shadow-sm" id="sellerInspector">
                <!-- Header with Logo, Name, Badge, Close -->
                <div class="d-flex align-items-start justify-content-between mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <img id="inspLogo" src="https://ui-avatars.com/api/?name=VCEC&background=0066ff&color=fff" alt="Logo" class="rounded border p-1" style="width: 50px; height: 50px; object-fit: contain;">
                        <div>
                            <div class="d-flex align-items-center gap-1">
                                <h6 class="fw-bold text-dark mb-0" id="inspName">VCEC - Vinayak Computer Education</h6>
                                <i id="inspVerifiedBadge" class="fa-solid fa-circle-check text-primary" style="font-size: 0.85rem;" title="Verified"></i>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <span class="badge bg-light text-muted border font-monospace py-0 px-1" id="inspCode" style="font-size: 0.65rem;">DC-SELL-000001</span>
                                <span class="status-pill active py-0 px-2" id="inspStatus" style="font-size: 0.68rem;">Active</span>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-light border-0 text-muted p-1" onclick="document.getElementById('sellerInspector').classList.toggle('d-none')">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <!-- Action Buttons: View Store ↗ | View Seller Details -->
                <div class="d-flex gap-2 mb-3">
                    <a id="inspViewStoreBtn" href="{{ url('/sellers/vcec') }}" target="_blank" class="btn btn-outline-secondary btn-sm flex-fill fw-medium">
                        View Store <i class="fa-solid fa-arrow-up-right-from-square ms-1" style="font-size: 0.75rem;"></i>
                    </a>
                    <a id="inspDossierBtn" href="{{ route('admin.sellers.show', 101) }}" class="btn btn-primary btn-sm flex-fill fw-medium">
                        <i class="fa-solid fa-id-card me-1"></i> Seller Details
                    </a>
                </div>

                <!-- Tabs: Overview | Products (12) | Orders (1,248) | Payouts -->
                <ul class="nav nav-pills nav-fill mb-3 border-bottom pb-2 small" id="inspectorTabs">
                    <li class="nav-item">
                        <a class="nav-link active py-1 px-2 fw-semibold" style="font-size: 0.78rem;" href="#tabOverview" data-bs-toggle="pill">Overview</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-2 fw-semibold text-muted" style="font-size: 0.78rem;" href="#tabProducts" data-bs-toggle="pill" id="inspProductsTab">Products (12)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-2 fw-semibold text-muted" style="font-size: 0.78rem;" href="#tabOrders" data-bs-toggle="pill" id="inspOrdersTab">Orders (1,248)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-1 px-2 fw-semibold text-muted" style="font-size: 0.78rem;" href="#tabPayouts" data-bs-toggle="pill">Payouts</a>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- Tab 1: Overview -->
                    <div class="tab-pane fade show active" id="tabOverview">
                        <!-- Basic Information Section -->
                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">Basic Information</span>
                                <a id="inspEditLink" href="{{ route('admin.sellers.show', 1) }}" class="text-primary text-decoration-none small" style="font-size: 0.75rem;">
                                    <i class="fa-regular fa-pen-to-square me-1"></i>Edit
                                </a>
                            </div>
                            <div class="bg-light p-2 rounded-2 small" style="font-size: 0.78rem;">
                                <div class="row g-1 mb-1">
                                    <div class="col-4 text-muted">Name</div>
                                    <div class="col-8 fw-semibold text-dark text-truncate" id="inspDetailName">VCEC - Vinayak Computer Education</div>
                                </div>
                                <div class="row g-1 mb-1">
                                    <div class="col-4 text-muted">Email</div>
                                    <div class="col-8 text-dark text-truncate" id="inspDetailEmail">info@vcec.in</div>
                                </div>
                                <div class="row g-1 mb-1">
                                    <div class="col-4 text-muted">Mobile</div>
                                    <div class="col-8 text-dark d-flex align-items-center gap-1">
                                        <span id="inspDetailMobile">+91 98765 43210</span>
                                        <i class="fa-brands fa-whatsapp text-success" title="WhatsApp available"></i>
                                    </div>
                                </div>
                                <div class="row g-1 mb-1">
                                    <div class="col-4 text-muted">Type</div>
                                    <div class="col-8">
                                        <span class="type-badge institute" id="inspDetailType">Institute</span>
                                    </div>
                                </div>
                                <div class="row g-1 mb-1">
                                    <div class="col-4 text-muted">Registered On</div>
                                    <div class="col-8 text-dark" id="inspDetailJoined">-</div>
                                </div>
                                <div class="row g-1">
                                    <div class="col-4 text-muted">Approved Date</div>
                                    <div class="col-8 text-success fw-semibold" id="inspDetailApproved">-</div>
                                </div>
                                <div class="row g-1 mt-1 pt-1 border-top">
                                    <div class="col-4 text-muted">Password</div>
                                    <div class="col-8 d-flex align-items-center gap-1 flex-wrap">
                                        <code class="text-dark bg-white border px-1 rounded" id="inspSellerPasswordDisplay">Checking...</code>
                                        <button type="button" class="btn btn-sm btn-light border py-0 px-1 d-none" id="inspSellerPwdToggleBtn" onclick="toggleSellerInspPwd()" title="Reveal Password">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-light border py-0 px-1 d-none" id="inspSellerPwdCopyBtn" onclick="copySellerInspPwd()" title="Copy Password">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </div>
                                    <div class="col-12 mt-1.5 d-flex gap-1">
                                        <input type="text" id="inspSellerQuickPwdInput" class="form-control form-control-sm" placeholder="Set password (min 6)" style="font-size: 0.72rem;">
                                        <button type="button" class="btn btn-sm btn-outline-secondary px-2 text-nowrap" id="btnSellerGenPwd" onclick="saveSellerInspPassword(true)" style="font-size: 0.7rem;" title="Generate & Save Password">Gen</button>
                                        <button type="button" class="btn btn-sm btn-primary px-2 fw-semibold text-nowrap" id="btnSellerSetPwd" onclick="saveSellerInspPassword(false)" style="font-size: 0.7rem;">Set</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Business Details Section -->
                        <div class="mb-3">
                            <div class="fw-bold text-dark small text-uppercase mb-2" style="letter-spacing: 0.5px;">Business Details</div>
                            <div class="bg-light p-2 rounded-2 small" style="font-size: 0.78rem;">
                                <div class="row g-1 mb-1">
                                    <div class="col-4 text-muted">Categories</div>
                                    <div class="col-8 fw-semibold text-dark" id="inspDetailCategory">Courses, Services</div>
                                </div>
                                <div class="row g-1 mb-1">
                                    <div class="col-4 text-muted">Location</div>
                                    <div class="col-8 text-dark" id="inspDetailLocation">Ahmedabad, Gujarat</div>
                                </div>
                                <div class="row g-1">
                                    <div class="col-4 text-muted">Address</div>
                                    <div class="col-8 text-dark" id="inspDetailAddress">201, Shreeji Complex, Nikol Main Road, Ahmedabad - 382350, Gujarat</div>
                                </div>
                            </div>
                        </div>

                        <!-- Stats 6-grid matching Screenshot 2 -->
                        <div class="mb-3">
                            <div class="fw-bold text-dark small text-uppercase mb-2" style="letter-spacing: 0.5px;">Stats</div>
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="stat-metric-box text-center">
                                        <div class="fw-bold fs-6 text-dark mb-0" id="inspStatProducts">12</div>
                                        <div class="text-muted" style="font-size: 0.65rem;">Products/Courses</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="stat-metric-box text-center">
                                        <div class="fw-bold fs-6 text-dark mb-0" id="inspStatOrders">1,248</div>
                                        <div class="text-muted" style="font-size: 0.65rem;">Total Orders</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="stat-metric-box text-center">
                                        <div class="fw-bold fs-6 text-dark mb-0" id="inspStatRevenue">₹6,24,890</div>
                                        <div class="text-muted" style="font-size: 0.65rem;">Total Revenue</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="stat-metric-box text-center">
                                        <div class="fw-bold fs-6 text-dark mb-0" id="inspStatRating">4.8</div>
                                        <div class="text-muted" style="font-size: 0.65rem;">Average Rating</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="stat-metric-box text-center">
                                        <div class="fw-bold fs-6 text-dark mb-0" id="inspStatReviews">420</div>
                                        <div class="text-muted" style="font-size: 0.65rem;">Total Reviews</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="stat-metric-box text-center">
                                        <div class="fw-bold fs-6 text-dark mb-0" id="inspStatBranches">3</div>
                                        <div class="text-muted" style="font-size: 0.65rem;">Branches</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions matching Screenshot 2 -->
                        <div class="pt-2 border-top">
                            <div class="text-muted small fw-semibold text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">Quick Actions</div>
                            <div class="d-flex flex-wrap gap-2">
                                <a id="inspMsgBtn" href="{{ route('admin.messages.index') }}" class="btn btn-outline-success btn-sm flex-fill" style="font-size: 0.75rem;">
                                    <i class="fa-regular fa-comment-dots me-1"></i> Message
                                </a>
                                <form id="inspApproveForm" method="POST" action="{{ route('admin.sellers.approve', 1) }}" class="d-inline flex-fill">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm w-100" style="font-size: 0.75rem;">
                                        <i class="fa-solid fa-check me-1"></i> Approve
                                    </button>
                                </form>
                                <form id="inspSuspendForm" method="POST" action="{{ route('admin.sellers.suspend', 1) }}" class="d-inline flex-fill">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100" style="font-size: 0.75rem;">
                                        <i class="fa-solid fa-ban me-1"></i> Suspend
                                    </button>
                                </form>
                                <a id="inspKycBtn" href="{{ route('admin.sellers.show', 1) }}" class="btn btn-outline-secondary btn-sm flex-fill" style="font-size: 0.75rem;">
                                    <i class="fa-solid fa-file-shield me-1"></i> View KYC
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Products -->
                    <div class="tab-pane fade" id="tabProducts">
                        <div class="p-2 text-center text-muted small">
                            <i class="fa-solid fa-boxes-stacked fs-4 mb-2 text-primary"></i>
                            <p class="mb-2">View & manage all published courses and services from this seller.</p>
                            <a href="{{ route('admin.catalog.courses') }}" class="btn btn-primary btn-sm">Explore In Catalog</a>
                        </div>
                    </div>

                    <!-- Tab 3: Orders -->
                    <div class="tab-pane fade" id="tabOrders">
                        <div class="p-2 text-center text-muted small">
                            <i class="fa-solid fa-cart-shopping fs-4 mb-2 text-success"></i>
                            <p class="mb-2">1,248 orders placed across all store offerings.</p>
                            <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary btn-sm">View Orders Log</a>
                        </div>
                    </div>

                    <!-- Tab 4: Payouts -->
                    <div class="tab-pane fade" id="tabPayouts">
                        <div class="p-2 text-center text-muted small">
                            <i class="fa-solid fa-wallet fs-4 mb-2 text-info"></i>
                            <p class="mb-2">Payout history and pending release approvals.</p>
                            <a href="{{ route('admin.financial.payouts') }}" class="btn btn-outline-primary btn-sm">Payouts Center</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script type="application/json" id="sellersDataMapJson">@json($sellersPayloadMap ?? [])</script>
    </div>
</div>

<!-- KPI Related Data Popup Modal -->
<div class="modal fade" id="kpiSellersModal" tabindex="-1" aria-labelledby="kpiSellersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white p-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold fs-6 mb-0" id="kpiSellersModalLabel">
                        <i class="fa-solid fa-store me-2 text-info"></i><span id="kpiSellerModalTitle">Sellers Breakdown</span>
                    </h5>
                    <div class="text-white-50 small" id="kpiSellerModalSubtitle">Loading related records...</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-3 bg-white rounded-3 border">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge bg-primary-subtle text-primary px-2.5 py-1.5 rounded-pill fw-bold" id="kpiSellerTotalBadge">0 Sellers</span>
                        <span class="badge bg-success-subtle text-success px-2.5 py-1.5 rounded-pill fw-bold" id="kpiSellerMonthBadge">+0 This Month</span>
                        <span class="badge bg-purple-subtle text-dark border px-2.5 py-1.5 rounded-pill fw-bold d-none" id="kpiSellerFinancialBadge"></span>
                        <div class="d-flex flex-wrap gap-1" id="kpiSellerCitiesWrap"></div>
                    </div>
                    <div class="input-group input-group-sm" style="max-width: 280px;">
                        <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" id="kpiSellerSearchInput" class="form-control border-start-0" placeholder="Search seller, code, city, email..." oninput="debouncedSellerKpiSearch()">
                    </div>
                </div>

                <div class="bg-white rounded-3 border overflow-hidden">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Seller / Store</th>
                                    <th>Contact</th>
                                    <th>City</th>
                                    <th class="text-center">Catalog / Orders</th>
                                    <th>Revenue</th>
                                    <th>Payout (85%)</th>
                                    <th>Reg / Approved</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody id="kpiSellerTableBody">
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                        Loading related sellers...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top d-flex flex-wrap align-items-center justify-content-between gap-2 px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-muted" id="kpiSellerPageInfo">Showing 0 results</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" id="kpiSellerPrevBtn" onclick="changeSellerKpiPage(-1)" disabled>&larr; Prev</button>
                        <button type="button" class="btn btn-outline-secondary" id="kpiSellerNextBtn" onclick="changeSellerKpiPage(1)" disabled>Next &rarr;</button>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('admin.sellers.index') }}" id="kpiSellerFilterLink" class="btn btn-sm btn-primary fw-semibold px-3">
                        <i class="fa-solid fa-filter me-1"></i> Open in Main View
                    </a>
                    <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    window.sellersDataMap = @json($sellersPayloadMap ?? []);

    function inspectSellerById(sellerId, rowElem) {
        const s = window.sellersDataMap[sellerId] || window.sellersDataMap[String(sellerId)];
        if (s) inspectSeller(s, rowElem);
    }

    // Master checkbox select-all
    document.getElementById('checkAll')?.addEventListener('change', function () {
        document.querySelectorAll('#sellersTable tbody input[type="checkbox"]').forEach(cb => {
            cb.checked = this.checked;
        });
    });

    // Interactive Right Inspector Panel Updater
    function inspectSeller(s, rowElem) {
        if (!s) return;

        // Highlight selected row
        document.querySelectorAll('.seller-row').forEach(r => r.classList.remove('selected-row'));
        if (rowElem) {
            rowElem.classList.add('selected-row');
        }

        // Make sure inspector is visible
        const inspector = document.getElementById('sellerInspector');
        if (inspector) inspector.classList.remove('d-none');

        // Update Header
        const logo = document.getElementById('inspLogo');
        if (logo) logo.src = s.logo || `https://ui-avatars.com/api/?name=${encodeURIComponent(s.name)}&background=0066ff&color=fff`;

        const name = document.getElementById('inspName');
        if (name) name.innerText = s.name;

        const code = document.getElementById('inspCode');
        if (code) code.innerText = s.seller_code || `DC-SELL-${String(s.id).padStart(6, '0')}`;

        const verifiedBadge = document.getElementById('inspVerifiedBadge');
        if (verifiedBadge) {
            verifiedBadge.style.display = s.is_verified ? 'inline-block' : 'none';
        }

        const statusPill = document.getElementById('inspStatus');
        if (statusPill) {
            statusPill.innerText = s.status || 'Active';
            statusPill.className = `status-pill ${String(s.status || 'active').toLowerCase()} py-0 px-2`;
        }

        // Action Buttons
        const viewStoreBtn = document.getElementById('inspViewStoreBtn');
        if (viewStoreBtn) {
            viewStoreBtn.href = `/sellers/${s.store_slug || s.id}`;
        }

        const dossierBtn = document.getElementById('inspDossierBtn');
        if (dossierBtn) {
            dossierBtn.href = `/admin/sellers/${s.id}`;
        }

        const editSellerBtn = document.getElementById('inspEditSellerBtn');
        if (editSellerBtn) {
            editSellerBtn.href = `/admin/sellers/${s.id}`;
        }

        const editLink = document.getElementById('inspEditLink');
        if (editLink) {
            editLink.href = `/admin/sellers/${s.id}`;
        }

        // Tabs counts
        const prodTab = document.getElementById('inspProductsTab');
        if (prodTab) prodTab.innerText = `Products (${s.products_count || 0})`;

        const ordTab = document.getElementById('inspOrdersTab');
        if (ordTab) ordTab.innerText = `Orders (${(s.total_orders || 0).toLocaleString()})`;

        // Basic Info
        const dName = document.getElementById('inspDetailName');
        if (dName) dName.innerText = s.name;

        const dEmail = document.getElementById('inspDetailEmail');
        if (dEmail) dEmail.innerText = s.email;

        const dMobile = document.getElementById('inspDetailMobile');
        if (dMobile) dMobile.innerText = s.mobile || '+91 98765 00000';

        const dType = document.getElementById('inspDetailType');
        if (dType) {
            dType.innerText = s.type || 'Institute';
            dType.className = `type-badge ${(s.type || 'institute').toLowerCase()}`;
        }

        const dJoined = document.getElementById('inspDetailJoined');
        if (dJoined) dJoined.innerText = s.joined_on || 'Recent';

        const dApproved = document.getElementById('inspDetailApproved');
        if (dApproved) {
            dApproved.innerText = s.approved_at || 'Pending / Not Approved';
            dApproved.className = 'col-8 fw-semibold ' + (s.approved_short && s.approved_short !== '—' ? 'text-success' : 'text-muted');
        }

        // Business Details
        const dCat = document.getElementById('inspDetailCategory');
        if (dCat) dCat.innerText = s.category || 'Courses, Services';

        const dLoc = document.getElementById('inspDetailLocation');
        if (dLoc) dLoc.innerText = s.location || 'Ahmedabad, Gujarat';

        const dAddr = document.getElementById('inspDetailAddress');
        if (dAddr) dAddr.innerText = s.address || s.location || 'Ahmedabad, Gujarat';

        // Stats
        const sProd = document.getElementById('inspStatProducts');
        if (sProd) sProd.innerText = s.products_count || 0;

        const sOrd = document.getElementById('inspStatOrders');
        if (sOrd) sOrd.innerText = (s.total_orders || 0).toLocaleString();

        const sRev = document.getElementById('inspStatRevenue');
        if (sRev) sRev.innerText = s.revenue || '₹0';

        const sRat = document.getElementById('inspStatRating');
        if (sRat) sRat.innerText = s.rating || '4.8';

        const sRevCount = document.getElementById('inspStatReviews');
        if (sRevCount) sRevCount.innerText = s.reviews_count || 0;

        const sBranch = document.getElementById('inspStatBranches');
        if (sBranch) sBranch.innerText = s.branches_count || 1;

        // Forms & Quick Actions (masked safely until Super Admin clicks eye icon)
        window.currentInspectedSeller = s;
        window.sellerPwdRevealed = false;
        renderSellerInspPassword(s);

        if (!s.visible_password && s.user_id && !s._resolvedPwdAttempted) {
            s._resolvedPwdAttempted = true;
            resolveSellerPasswordFromServer(s);
        }

        const approveForm = document.getElementById('inspApproveForm');
        if (approveForm) approveForm.action = `/admin/sellers/${s.id}/approve`;

        const suspendForm = document.getElementById('inspSuspendForm');
        if (suspendForm) suspendForm.action = `/admin/sellers/${s.id}/suspend`;

        const kycBtn = document.getElementById('inspKycBtn');
        if (kycBtn) kycBtn.href = `/admin/sellers/${s.id}`;
    }

    function renderSellerInspPassword(s) {
        const sPwdEl = document.getElementById('inspSellerPasswordDisplay');
        const sPwdBtn = document.getElementById('inspSellerPwdToggleBtn');
        const sCopyBtn = document.getElementById('inspSellerPwdCopyBtn');
        const pwd = s?.visible_password || '';
        if (sPwdEl) {
            sPwdEl.textContent = pwd ? (window.sellerPwdRevealed ? pwd : '••••••••') : 'Legacy hash — captures on login or Set / Gen';
        }
        if (sPwdBtn) {
            sPwdBtn.classList.toggle('d-none', !pwd);
            sPwdBtn.innerHTML = window.sellerPwdRevealed ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
        }
        if (sCopyBtn) {
            sCopyBtn.classList.toggle('d-none', !pwd);
        }
    }

    async function resolveSellerPasswordFromServer(s) {
        if (!s || !s.user_id) return;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ url('admin/users') }}/${s.user_id}/resolve-password`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
            });
            const data = await res.json();
            if (res.ok && data.visible_password) {
                s.visible_password = data.visible_password;
                if (window.sellersDataMap && window.sellersDataMap[s.id]) {
                    window.sellersDataMap[s.id].visible_password = data.visible_password;
                }
                if (window.currentInspectedSeller && window.currentInspectedSeller.id === s.id) {
                    renderSellerInspPassword(s);
                }
            }
        } catch (e) {}
    }

    function toggleSellerInspPwd() {
        const s = window.currentInspectedSeller;
        if (!s || !s.visible_password) return;
        window.sellerPwdRevealed = !window.sellerPwdRevealed;
        renderSellerInspPassword(s);
    }

    function copySellerInspPwd() {
        const s = window.currentInspectedSeller;
        if (!s || !s.visible_password) return;
        navigator.clipboard?.writeText(s.visible_password);
        const btn = document.getElementById('inspSellerPwdCopyBtn');
        if (btn) {
            btn.innerHTML = '<i class="fa-solid fa-check text-success"></i>';
            setTimeout(() => { btn.innerHTML = '<i class="fa-regular fa-copy"></i>'; }, 1500);
        }
    }

    async function saveSellerInspPassword(autoGenerate) {
        const s = window.currentInspectedSeller;
        const input = document.getElementById('inspSellerQuickPwdInput');
        if (!s || !s.id || !input) return;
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
        const btnSet = document.getElementById('btnSellerSetPwd');
        const btnGen = document.getElementById('btnSellerGenPwd');
        if (btnSet) btnSet.disabled = true;
        if (btnGen) btnGen.disabled = true;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ url('admin/sellers') }}/${s.id}/password`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ password: newPass })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                s.visible_password = data.visible_password || newPass;
                if (window.sellersDataMap && window.sellersDataMap[s.id]) {
                    window.sellersDataMap[s.id].visible_password = s.visible_password;
                }
                window.sellerPwdRevealed = true;
                renderSellerInspPassword(s);
                input.value = '';
            } else {
                alert(data.message || 'Failed to update password.');
            }
        } catch (err) {
            alert('Network error while updating password.');
        } finally {
            if (btnSet) btnSet.disabled = false;
            if (btnGen) btnGen.disabled = false;
        }
    }

    // Auto-inspect first seller on load and after live search
    window.dcOnLiveSearchUpdated = function () {
        try {
            const jsonNode = document.getElementById('sellersDataMapJson');
            if (jsonNode && jsonNode.textContent) {
                window.sellersDataMap = JSON.parse(jsonNode.textContent) || {};
            }
        } catch (e) {}
        const firstRow = document.querySelector('#liveSearchResults .seller-row') || document.querySelector('.seller-row');
        if (firstRow) {
            firstRow.click();
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        const firstRow = document.querySelector('.seller-row');
        if (firstRow) {
            firstRow.click();
        }
    });

    function escapeSellerHtml(text) {
        if (text === null || text === undefined) return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }

    let currentSellerKpiCategory = 'all';
    let currentSellerKpiPage = 1;
    let sellerKpiSearchTimer = null;

    function openSellersKpiModal(category) {
        currentSellerKpiCategory = category || 'all';
        currentSellerKpiPage = 1;
        const sInput = document.getElementById('kpiSellerSearchInput');
        if (sInput) sInput.value = '';

        const modalEl = document.getElementById('kpiSellersModal');
        if (modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
        loadSellerKpiModalData();
    }

    function debouncedSellerKpiSearch() {
        clearTimeout(sellerKpiSearchTimer);
        sellerKpiSearchTimer = setTimeout(() => {
            currentSellerKpiPage = 1;
            loadSellerKpiModalData();
        }, 280);
    }

    function changeSellerKpiPage(delta) {
        currentSellerKpiPage = Math.max(1, currentSellerKpiPage + delta);
        loadSellerKpiModalData();
    }

    async function loadSellerKpiModalData() {
        const tbody = document.getElementById('kpiSellerTableBody');
        const searchVal = (document.getElementById('kpiSellerSearchInput')?.value || '').trim();
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Loading related sellers...</td></tr>';
        }

        try {
            const url = `{{ route('admin.sellers.kpi-details', [], false) }}?category=${encodeURIComponent(currentSellerKpiCategory)}&page=${currentSellerKpiPage}&search=${encodeURIComponent(searchVal)}`;
            const res = await fetch(url, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            if (!res.ok || !data.success) {
                throw new Error(data.message || 'Failed to load data');
            }

            document.getElementById('kpiSellerModalTitle').textContent = data.title || 'Sellers Breakdown';
            document.getElementById('kpiSellerModalSubtitle').textContent = data.subtitle || '';
            document.getElementById('kpiSellerTotalBadge').textContent = (data.summary?.total_in_category ?? 0).toLocaleString() + ' Sellers';
            document.getElementById('kpiSellerMonthBadge').textContent = '+' + (data.summary?.this_month ?? 0).toLocaleString() + ' This Month';
            document.getElementById('kpiSellerFilterLink').href = data.filter_url || '{{ route('admin.sellers.index') }}';

            const finBadge = document.getElementById('kpiSellerFinancialBadge');
            if (finBadge) {
                if (currentSellerKpiCategory === 'revenue') {
                    finBadge.textContent = 'Gross: ' + (data.summary?.total_revenue || '₹0.00') + ' (' + (data.summary?.orders_count || 0) + ' orders)';
                    finBadge.classList.remove('d-none');
                } else if (currentSellerKpiCategory === 'payout_due') {
                    finBadge.textContent = 'Payout Due: ' + (data.summary?.payout_due_total || '₹0.00');
                    finBadge.classList.remove('d-none');
                } else {
                    finBadge.classList.add('d-none');
                }
            }

            const citiesWrap = document.getElementById('kpiSellerCitiesWrap');
            if (citiesWrap) {
                const cities = data.summary?.top_cities || [];
                citiesWrap.innerHTML = cities.map(c =>
                    `<span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.68rem;">${escapeSellerHtml(c.city)}: ${c.count}</span>`
                ).join('');
            }

            const p = data.pagination || {};
            document.getElementById('kpiSellerPageInfo').textContent = p.total > 0
                ? `Showing ${p.from} to ${p.to} of ${p.total}`
                : 'Showing 0 results';
            document.getElementById('kpiSellerPrevBtn').disabled = (p.current_page || 1) <= 1;
            document.getElementById('kpiSellerNextBtn').disabled = (p.current_page || 1) >= (p.last_page || 1);

            const sellers = data.sellers || [];
            if (sellers.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No matching sellers found in this category.</td></tr>';
                return;
            }

            tbody.innerHTML = sellers.map(s => {
                const badgeClass = s.status === 'Active'
                    ? 'bg-success-subtle text-success'
                    : (s.status === 'Pending' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger');
                return `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="${escapeSellerHtml(s.logo)}" alt="${escapeSellerHtml(s.name)}" class="rounded border object-fit-contain bg-light flex-shrink-0" style="width: 34px; height: 34px;">
                                <div>
                                    <div class="fw-bold text-dark">${escapeSellerHtml(s.name)}</div>
                                    <div class="text-muted font-monospace" style="font-size: 0.68rem;">${escapeSellerHtml(s.seller_code)} &bull; ${escapeSellerHtml(s.type)}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="text-dark">${escapeSellerHtml(s.email)}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">${escapeSellerHtml(s.mobile)}</div>
                        </td>
                        <td class="text-muted">${escapeSellerHtml(s.city)}</td>
                        <td class="text-center">
                            <span class="fw-semibold text-dark">${s.catalog_count}</span> items &bull;
                            <span class="text-primary fw-semibold">${s.orders_count}</span> orders
                        </td>
                        <td class="fw-bold text-dark">${escapeSellerHtml(s.revenue)}</td>
                        <td class="fw-bold text-success">${escapeSellerHtml(s.payout_due)}</td>
                        <td style="font-size: 0.72rem; white-space: nowrap;">
                            <div><span class="text-muted">Reg:</span> ${escapeSellerHtml(s.joined_on || '-')}</div>
                            <div class="${s.approved_at && s.approved_at !== '—' ? 'text-success fw-semibold' : 'text-muted'}"><span class="text-muted fw-normal">App:</span> ${escapeSellerHtml(s.approved_at || '—')}</div>
                        </td>
                        <td><span class="badge ${badgeClass} rounded-pill px-2 py-1">${escapeSellerHtml(s.status)}</span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-2 px-2 py-1 fw-semibold" onclick="inspectSellerFromKpiModal(${s.id}, '${escapeSellerHtml(s.dossier_url)}')">
                                View
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        } catch (err) {
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-danger">Unable to load category data. Please try again.</td></tr>';
            }
        }
    }

    function inspectSellerFromKpiModal(sellerId, dossierUrl) {
        const map = window.sellersDataMap || JSON.parse(document.getElementById('sellersDataMapJson')?.textContent || '{}');
        if (map && (map[sellerId] || map[String(sellerId)]) && typeof inspectSellerById === 'function') {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('kpiSellersModal')).hide();
            inspectSellerById(sellerId, null);
            return;
        }
        window.location.href = dossierUrl;
    }
</script>
@endsection
