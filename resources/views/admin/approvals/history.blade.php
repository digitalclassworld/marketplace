@extends('admin.layouts.admin')

@section('title', 'Approval & Rejection History - Super Admin')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">
            <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>Approval &amp; Rejection History
        </h4>
        <p class="text-muted small mb-0">
            Complete audit log of every approved and rejected course, seller, service, product, and business listing across the marketplace.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.dashboard') }}#pendingRequestsModal" class="btn btn-warning text-dark btn-sm fw-bold px-3">
            <i class="fa-solid fa-hourglass-half me-1"></i> Pending Approvals Central
        </a>
        <a href="{{ route('admin.approvals.history.export', request()->query()) }}" class="btn btn-outline-success btn-sm fw-semibold px-3">
            <i class="fa-solid fa-file-csv me-1"></i> Export History CSV
        </a>
    </div>
</div>

<!-- KPI Summary Strip -->
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3 mb-4">
    <div class="col">
        <a href="{{ route('admin.approvals.history') }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100 {{ $action === 'all' && $entityType === 'all' ? 'border border-primary bg-primary-subtle' : 'bg-white' }}">
            <div class="card-body p-3">
                <div class="text-muted small fw-semibold">Total Reviewed</div>
                <div class="h4 fw-bold text-dark mb-0 mt-1">{{ number_format($stats['total']) }}</div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('admin.approvals.history', ['action' => 'approved', 'entity' => $entityType]) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100 {{ $action === 'approved' ? 'border border-success bg-success-subtle' : 'bg-white' }}">
            <div class="card-body p-3">
                <div class="text-success small fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Approved</div>
                <div class="h4 fw-bold text-success mb-0 mt-1">{{ number_format($stats['approved']) }}</div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('admin.approvals.history', ['action' => 'rejected', 'entity' => $entityType]) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100 {{ $action === 'rejected' ? 'border border-danger bg-danger-subtle' : 'bg-white' }}">
            <div class="card-body p-3">
                <div class="text-danger small fw-semibold"><i class="fa-solid fa-circle-xmark me-1"></i>Rejected</div>
                <div class="h4 fw-bold text-danger mb-0 mt-1">{{ number_format($stats['rejected']) }}</div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('admin.approvals.history', ['entity' => 'course', 'action' => $action]) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100 {{ $entityType === 'course' ? 'border border-primary bg-light' : 'bg-white' }}">
            <div class="card-body p-3">
                <div class="text-primary small fw-semibold">Courses</div>
                <div class="h4 fw-bold text-dark mb-0 mt-1">{{ number_format($stats['courses']) }}</div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('admin.approvals.history', ['entity' => 'seller', 'action' => $action]) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100 {{ $entityType === 'seller' ? 'border border-primary bg-light' : 'bg-white' }}">
            <div class="card-body p-3">
                <div class="text-info small fw-semibold">Sellers</div>
                <div class="h4 fw-bold text-dark mb-0 mt-1">{{ number_format($stats['sellers']) }}</div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="{{ route('admin.approvals.history', ['entity' => 'service', 'action' => $action]) }}" class="card border-0 shadow-sm rounded-4 text-decoration-none h-100 {{ in_array($entityType, ['service', 'product', 'business_listing'], true) ? 'border border-primary bg-light' : 'bg-white' }}">
            <div class="card-body p-3">
                <div class="text-secondary small fw-semibold">Services / Prod / Biz</div>
                <div class="h4 fw-bold text-dark mb-0 mt-1">{{ number_format($stats['services'] + $stats['products'] + $stats['listings']) }}</div>
            </div>
        </a>
    </div>
</div>

<!-- Filters Toolbar -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.approvals.history') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="search" value="{{ $search }}" class="form-control bg-light border-0" placeholder="Search title, seller, DC-SELL ID, admin, or reason...">
                    <button type="submit" class="btn btn-primary fw-semibold px-3">Search</button>
                </div>
            </div>
            <div class="col-md-2">
                <select name="entity" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" {{ $entityType === 'all' ? 'selected' : '' }}>All Categories</option>
                    <option value="course" {{ $entityType === 'course' ? 'selected' : '' }}>Courses</option>
                    <option value="seller" {{ $entityType === 'seller' ? 'selected' : '' }}>Sellers</option>
                    <option value="service" {{ $entityType === 'service' ? 'selected' : '' }}>Services</option>
                    <option value="product" {{ $entityType === 'product' ? 'selected' : '' }}>Products</option>
                    <option value="business_listing" {{ $entityType === 'business_listing' ? 'selected' : '' }}>Businesses</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="action" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" {{ $action === 'all' ? 'selected' : '' }}>All Decisions</option>
                    <option value="approved" {{ $action === 'approved' ? 'selected' : '' }}>Approved Only</option>
                    <option value="rejected" {{ $action === 'rejected' ? 'selected' : '' }}>Rejected Only</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="date_range" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="all" {{ $dateRange === 'all' ? 'selected' : '' }}>All Dates</option>
                    <option value="today" {{ $dateRange === 'today' ? 'selected' : '' }}>Today</option>
                    <option value="7days" {{ $dateRange === '7days' ? 'selected' : '' }}>Last 7 Days</option>
                    <option value="30days" {{ $dateRange === '30days' ? 'selected' : '' }}>Last 30 Days</option>
                    <option value="this_month" {{ $dateRange === 'this_month' ? 'selected' : '' }}>This Month</option>
                </select>
            </div>
            <div class="col-md-2 text-md-end">
                <a href="{{ route('admin.approvals.history') }}" class="btn btn-sm btn-light border w-100">Reset Filters</a>
            </div>
        </form>
    </div>
</div>

<!-- History Table -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light text-muted text-uppercase" style="font-size: 0.72rem;">
                <tr>
                    <th class="ps-4">#</th>
                    <th>Item / Listing</th>
                    <th>Category</th>
                    <th>Seller &amp; Unique ID</th>
                    <th>Decision</th>
                    <th>Rejection Reason / Notes</th>
                    <th>Submitted Date</th>
                    <th>Decision Date</th>
                    <th>Reviewed By</th>
                    <th class="pe-4 text-end">Inspect</th>
                </tr>
            </thead>
            <tbody>
                @forelse($histories as $idx => $h)
                    @php
                        $typeLabel = match($h['entity_type']) {
                            'course'           => ['Course', 'bg-primary-subtle text-primary'],
                            'seller'           => ['Seller Account', 'bg-info-subtle text-info-emphasis'],
                            'service'          => ['Service', 'bg-warning-subtle text-warning-emphasis'],
                            'product'          => ['Product', 'bg-secondary-subtle text-dark'],
                            'business_listing' => ['Business Listing', 'bg-purple-subtle text-dark'],
                            default            => [ucfirst($h['entity_type']), 'bg-light text-dark'],
                        };
                    @endphp
                    <tr>
                        <td class="ps-4 text-muted">{{ ($histories->firstItem() ?? 1) + $idx }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $h['entity_title'] }}</div>
                            <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.68rem;">{{ $h['entity_code'] }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $typeLabel[1] }} rounded-pill px-2 py-1">{{ $typeLabel[0] }}</span>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $h['seller_name'] }}</div>
                            <span class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $h['seller_code'] }}</span>
                        </td>
                        <td>
                            @if($h['action'] === 'approved')
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-bold">
                                    <i class="fa-solid fa-check me-1"></i> Approved
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-bold">
                                    <i class="fa-solid fa-xmark me-1"></i> Rejected
                                </span>
                            @endif
                        </td>
                        <td style="max-width: 240px;">
                            @if($h['action'] === 'rejected' && !empty($h['reason']))
                                <div class="text-danger-emphasis bg-danger-subtle border border-danger-subtle rounded-2 px-2 py-1" style="font-size: 0.74rem;">
                                    {{ $h['reason'] }}
                                </div>
                            @elseif($h['action'] === 'approved')
                                <span class="text-success small">Approved &amp; Published</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-muted text-nowrap">{{ $h['submitted_at'] }}</td>
                        <td class="fw-semibold text-dark text-nowrap">{{ $h['action_at'] }}</td>
                        <td class="text-dark">{{ $h['admin_name'] }}</td>
                        <td class="pe-4 text-end">
                            <a href="{{ $h['inspect_url'] }}" class="btn btn-xs btn-outline-primary px-2 py-1 fw-semibold">
                                View &rarr;
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-clock-rotate-left fs-2 opacity-50 mb-2 d-block"></i>
                            No approval or rejection history records match the selected filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($histories->hasPages())
        <div class="card-footer bg-white border-top py-3 px-4">
            {{ $histories->links('vendor.pagination.admin-compact') }}
        </div>
    @endif
</div>
@endsection
