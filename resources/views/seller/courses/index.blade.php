@extends('seller.layouts.seller')

@section('title', 'My Courses - Digital Class Seller')

@section('content')
<style>
    @keyframes pulseLiveDot {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(1.25); }
    }
    .seller-course-kpi {
        transition: all 0.2s ease;
        border: 1px solid #e2e8f0 !important;
        text-decoration: none;
    }
    .seller-course-kpi:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08) !important;
        border-color: #93c5fd !important;
    }
    .seller-course-kpi.kpi-active {
        border-color: #0066ff !important;
        background: #f0f6ff !important;
        box-shadow: 0 4px 14px rgba(0, 102, 255, 0.12) !important;
    }
</style>
<div class="container-fluid px-0">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h4 mb-0 fw-bold text-dark">My Courses</h1>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1 small" id="headerTotalBadge">
                {{ $courseStats['total'] ?? $courses->total() }} Courses
            </span>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 small d-inline-flex align-items-center gap-1" id="liveTrackingPill">
                <span class="rounded-circle bg-success d-inline-block" style="width: 7px; height: 7px; animation: pulseLiveDot 1.6s infinite;"></span>
                Real-Time Tracking · <span id="liveSyncedAt">{{ now()->format('h:i:s A') }}</span>
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm px-3" onclick="syncSellerCoursesLive(true)" id="manualSyncBtn">
                <i class="fa-solid fa-rotate me-1"></i> Sync Live Status
            </button>
            <a href="{{ route('seller.courses.create') }}" class="btn btn-primary btn-sm px-3 shadow-sm" style="background-color: #0066ff;">
                <i class="fa-solid fa-plus me-1"></i> Add New Course
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-circle-check fs-5"></i>
                <div>{{ session('success') }}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @php
        $stats = $courseStats ?? [
            'total'    => $courses->total(),
            'live'     => 0,
            'approved' => 0,
            'pending'  => 0,
            'rejected' => 0,
        ];
        $activeFilter = $statusFilter ?? 'all';
    @endphp

    <!-- Real-Time Course Lifecycle KPI Cards -->
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
        <div class="col">
            <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'all'])) }}"
               class="card rounded-4 shadow-sm h-100 seller-course-kpi {{ $activeFilter === 'all' ? 'kpi-active' : '' }}">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-muted">Total Courses</span>
                        <span class="rounded-3 bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="fa-solid fa-layer-group"></i>
                        </span>
                    </div>
                    <div class="h3 fw-bold text-dark mb-0" id="kpiTotal">{{ number_format($stats['total']) }}</div>
                    <div class="text-muted mt-1" style="font-size: 0.74rem;">All submitted courses</div>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'live'])) }}"
               class="card rounded-4 shadow-sm h-100 seller-course-kpi {{ $activeFilter === 'live' ? 'kpi-active' : '' }}">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-muted">Live Courses</span>
                        <span class="rounded-3 bg-success bg-opacity-10 text-success d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="fa-solid fa-tower-broadcast"></i>
                        </span>
                    </div>
                    <div class="h3 fw-bold text-success mb-0" id="kpiLive">{{ number_format($stats['live']) }}</div>
                    <div class="text-success mt-1" style="font-size: 0.74rem;">Live on marketplace</div>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'approved'])) }}"
               class="card rounded-4 shadow-sm h-100 seller-course-kpi {{ $activeFilter === 'approved' ? 'kpi-active' : '' }}">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-muted">Approved</span>
                        <span class="rounded-3 bg-info bg-opacity-10 text-info d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="fa-solid fa-circle-check"></i>
                        </span>
                    </div>
                    <div class="h3 fw-bold text-dark mb-0" id="kpiApproved">{{ number_format($stats['approved']) }}</div>
                    <div class="text-muted mt-1" style="font-size: 0.74rem;">Admin verified &amp; published</div>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'pending'])) }}"
               class="card rounded-4 shadow-sm h-100 seller-course-kpi {{ $activeFilter === 'pending' ? 'kpi-active' : '' }}">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-muted">Pending Approval</span>
                        <span class="rounded-3 bg-warning bg-opacity-15 text-warning-emphasis d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="fa-solid fa-hourglass-half"></i>
                        </span>
                    </div>
                    <div class="h3 fw-bold text-warning-emphasis mb-0" id="kpiPending">{{ number_format($stats['pending']) }}</div>
                    <div class="text-muted mt-1" style="font-size: 0.74rem;">Under Super Admin review</div>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'rejected'])) }}"
               class="card rounded-4 shadow-sm h-100 seller-course-kpi {{ $activeFilter === 'rejected' ? 'kpi-active' : '' }}">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-semibold text-muted">Rejected</span>
                        <span class="rounded-3 bg-danger bg-opacity-10 text-danger d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </span>
                    </div>
                    <div class="h3 fw-bold text-danger mb-0" id="kpiRejected">{{ number_format($stats['rejected']) }}</div>
                    <div class="text-muted mt-1" style="font-size: 0.74rem;">Includes rejection reason</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Quick Filter Pills + Search Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap gap-2 mb-3 pb-2 border-bottom">
                <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'all'])) }}"
                   class="btn btn-sm rounded-pill {{ $activeFilter === 'all' ? 'btn-primary fw-semibold' : 'btn-light border text-secondary' }}">
                    Total (<span class="js-tab-total">{{ $stats['total'] }}</span>)
                </a>
                <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'live'])) }}"
                   class="btn btn-sm rounded-pill {{ $activeFilter === 'live' ? 'btn-success fw-semibold' : 'btn-light border text-secondary' }}">
                    Live (<span class="js-tab-live">{{ $stats['live'] }}</span>)
                </a>
                <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'approved'])) }}"
                   class="btn btn-sm rounded-pill {{ $activeFilter === 'approved' ? 'btn-info text-white fw-semibold' : 'btn-light border text-secondary' }}">
                    Approved (<span class="js-tab-approved">{{ $stats['approved'] }}</span>)
                </a>
                <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'pending'])) }}"
                   class="btn btn-sm rounded-pill {{ $activeFilter === 'pending' ? 'btn-warning fw-semibold' : 'btn-light border text-secondary' }}">
                    Pending Approval (<span class="js-tab-pending">{{ $stats['pending'] }}</span>)
                </a>
                <a href="{{ route('seller.courses.index', array_filter(['search' => $search ?? null, 'status' => 'rejected'])) }}"
                   class="btn btn-sm rounded-pill {{ $activeFilter === 'rejected' ? 'btn-danger fw-semibold' : 'btn-light border text-secondary' }}">
                    Rejected (<span class="js-tab-rejected">{{ $stats['rejected'] }}</span>)
                </a>
            </div>
            <form method="GET" action="{{ route('seller.courses.index') }}" class="row g-2 align-items-center justify-content-between">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="search" value="{{ $search ?? '' }}" class="form-control bg-light border-0" placeholder="Search courses by title, category, or reason..." id="courseSearch">
                        <button type="submit" class="btn btn-light border text-secondary px-3">Search</button>
                    </div>
                </div>
                <div class="col-md-7 d-flex justify-content-md-end align-items-center gap-2 flex-wrap">
                    <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="all" {{ $activeFilter === 'all' ? 'selected' : '' }}>Status: All ({{ $stats['total'] }})</option>
                        <option value="live" {{ $activeFilter === 'live' ? 'selected' : '' }}>Live ({{ $stats['live'] }})</option>
                        <option value="approved" {{ $activeFilter === 'approved' ? 'selected' : '' }}>Approved / Published ({{ $stats['approved'] }})</option>
                        <option value="pending" {{ $activeFilter === 'pending' ? 'selected' : '' }}>Pending Approval ({{ $stats['pending'] }})</option>
                        <option value="rejected" {{ $activeFilter === 'rejected' ? 'selected' : '' }}>Rejected ({{ $stats['rejected'] }})</option>
                    </select>
                    <a href="{{ route('seller.courses.create') }}" class="btn btn-primary btn-sm px-3" style="background-color: #0066ff;">
                        <i class="fa-solid fa-plus me-1"></i> Add New Course
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Courses List -->
    @if($courses->count() > 0)
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="bg-light">
                        <tr class="text-muted small text-uppercase" style="letter-spacing: 0.05em;">
                            <th class="ps-4 py-3">Course Info</th>
                            <th class="py-3">Category &amp; Level</th>
                            <th class="py-3">Price</th>
                            <th class="py-3">Lectures / Sessions</th>
                            <th class="py-3">Status &amp; Rejection Reason</th>
                            <th class="py-3">Submit &amp; Approve Dates</th>
                            <th class="pe-4 py-3 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($courses as $course)
                            @php
                                $rowKey = ($course->source ?? 'catalog') . '-' . ($course->id ?? 0);
                            @endphp
                            <tr data-course-row="{{ $rowKey }}">
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        @if(!empty($course->thumbnail))
                                            <img src="{{ $course->thumbnail }}" alt="{{ $course->title }}" class="rounded-3 border object-fit-cover flex-shrink-0" style="width: 54px; height: 54px;" onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
                                            <div class="d-none rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px;">
                                                <i class="fa-solid fa-graduation-cap fs-4"></i>
                                            </div>
                                        @else
                                            <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px;">
                                                <i class="fa-solid fa-graduation-cap fs-4"></i>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-bold text-dark mb-0">
                                                {{ $course->title }}
                                                @if(!empty($course->source_label))
                                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1" style="font-size: 0.65rem;">{{ $course->source_label }}</span>
                                                @endif
                                            </div>
                                            <small class="text-muted">{{ Str::limit($course->short_description ?? 'No description provided', 65) }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $course->category }}</span>
                                    <span class="badge bg-light text-muted border">{{ $course->level }}</span>
                                </td>
                                <td>
                                    @if($course->is_free)
                                        <span class="badge bg-success-subtle text-success fw-bold">FREE</span>
                                    @elseif($course->discount_price && $course->discount_price < $course->price)
                                        <div class="fw-bold text-dark">₹{{ number_format($course->discount_price, 2) }}</div>
                                        <small class="text-muted text-decoration-line-through">₹{{ number_format($course->price, 2) }}</small>
                                    @elseif($course->discount_price && $course->discount_price > $course->price)
                                        <div class="fw-bold text-dark">₹{{ number_format($course->price, 2) }}</div>
                                        <small class="text-muted text-decoration-line-through">₹{{ number_format($course->discount_price, 2) }}</small>
                                    @else
                                        <div class="fw-bold text-dark">₹{{ number_format($course->price, 2) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-secondary border">
                                        <i class="fa-solid fa-film me-1"></i> {{ $course->contents_count }} {{ ($course->source ?? '') === 'institute' ? 'Sessions' : 'Lectures' }}
                                    </span>
                                </td>
                                <td class="js-course-status-cell" style="min-width: 210px;">
                                    @if($course->status === 'approved')
                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="fa-solid fa-circle-check me-1"></i> Published · Live
                                            </span>
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1">
                                                Approved
                                            </span>
                                        </div>
                                    @elseif($course->status === 'rejected')
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                            <i class="fa-solid fa-circle-xmark me-1"></i> Rejected
                                        </span>
                                        <div class="mt-2 p-2 rounded-3 bg-danger-subtle border border-danger-subtle text-danger-emphasis" style="font-size: 0.76rem; line-height: 1.35;">
                                            <i class="fa-solid fa-circle-exclamation me-1"></i>
                                            <strong>Reason:</strong> {{ !empty($course->rejection_reason) ? $course->rejection_reason : 'Does not meet marketplace quality guidelines.' }}
                                        </div>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">
                                            <i class="fa-solid fa-clock me-1"></i> Pending Approval
                                        </span>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">Awaiting Super Admin review</div>
                                    @endif
                                </td>
                                <td class="js-course-dates-cell" style="min-width: 175px;">
                                    <div class="small text-dark">
                                        <span class="text-muted">Submitted:</span>
                                        <span class="fw-semibold">{{ $course->created_at ? \Carbon\Carbon::parse($course->created_at)->format('d M Y, h:i A') : '—' }}</span>
                                    </div>
                                    <div class="small mt-1">
                                        <span class="text-muted">Approved:</span>
                                        @if(!empty($course->approved_at))
                                            <span class="fw-semibold text-success">{{ \Carbon\Carbon::parse($course->approved_at)->format('d M Y, h:i A') }}</span>
                                        @elseif($course->status === 'rejected')
                                            <span class="text-danger">Not approved</span>
                                        @elseif($course->status === 'approved')
                                            <span class="text-success fw-semibold">Approved</span>
                                        @else
                                            <span class="text-warning-emphasis">Pending</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-flex flex-column align-items-end gap-1">
                                        @if($course->status === 'approved' && !empty($course->public_url))
                                            <a href="{{ $course->public_url }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;">
                                                View Live <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                                            </a>
                                        @elseif($course->status === 'pending')
                                            <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">
                                                <i class="fa-solid fa-shield-halved me-1"></i> Admin Preview Only
                                            </span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.7rem;">
                                                Review Reason
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($courses->hasPages())
                <div class="card-footer bg-white border-0 py-3">
                    {{ $courses->links() }}
                </div>
            @endif
        </div>
    @else
        <!-- Empty State matching Screenshot -->
        <div class="card border-0 shadow-sm rounded-4 text-center py-5">
            <div class="card-body py-5">
                <div class="rounded-circle bg-primary bg-opacity-10 text-primary mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                    <i class="fa-solid fa-video fs-1"></i>
                </div>
                <h4 class="display-heading text-dark mb-2">No courses added yet</h4>
                <p class="text-muted mx-auto mb-4" style="max-width: 480px;">
                    Start uploading your online video lectures, notes, and curriculum. Our intuitive 5-step course builder gets you live in minutes.
                </p>
                <a href="{{ route('seller.courses.create') }}" class="btn btn-primary px-4 py-2" style="background-color: #0066ff;">
                    <i class="fa-solid fa-plus me-1"></i> Add Your First Course
                </a>
            </div>
        </div>
    @endif

</div>

<script>
    async function syncSellerCoursesLive(manual) {
        const btn = document.getElementById('manualSyncBtn');
        if (manual && btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-rotate fa-spin me-1"></i> Syncing...';
        }
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('format', 'json');
            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!res.ok) return;
            const data = await res.json();
            if (data.stats) {
                const map = {
                    kpiTotal: data.stats.total,
                    kpiLive: data.stats.live,
                    kpiApproved: data.stats.approved,
                    kpiPending: data.stats.pending,
                    kpiRejected: data.stats.rejected,
                };
                Object.entries(map).forEach(([id, val]) => {
                    const el = document.getElementById(id);
                    if (el && val !== undefined) el.innerText = Number(val).toLocaleString();
                });
                const hdr = document.getElementById('headerTotalBadge');
                if (hdr && data.stats.total !== undefined) hdr.innerText = data.stats.total + ' Courses';
                document.querySelector('.js-tab-total')?.replaceChildren(document.createTextNode(data.stats.total));
                document.querySelector('.js-tab-live')?.replaceChildren(document.createTextNode(data.stats.live));
                document.querySelector('.js-tab-approved')?.replaceChildren(document.createTextNode(data.stats.approved));
                document.querySelector('.js-tab-pending')?.replaceChildren(document.createTextNode(data.stats.pending));
                document.querySelector('.js-tab-rejected')?.replaceChildren(document.createTextNode(data.stats.rejected));
            }
            if (Array.isArray(data.items)) {
                data.items.forEach(item => {
                    const row = document.querySelector(`tr[data-course-row="${item.key}"]`);
                    if (!row) return;
                    const statusCell = row.querySelector('.js-course-status-cell');
                    const datesCell = row.querySelector('.js-course-dates-cell');
                    if (statusCell) {
                        if (item.status === 'approved') {
                            statusCell.innerHTML = `<div class="d-flex flex-wrap align-items-center gap-1"><span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i> Published · Live</span><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1">Approved</span></div>`;
                        } else if (item.status === 'rejected') {
                            const safeReason = (item.rejection_reason || 'Does not meet marketplace quality guidelines.').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                            statusCell.innerHTML = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="fa-solid fa-circle-xmark me-1"></i> Rejected</span><div class="mt-2 p-2 rounded-3 bg-danger-subtle border border-danger-subtle text-danger-emphasis" style="font-size: 0.76rem; line-height: 1.35;"><i class="fa-solid fa-circle-exclamation me-1"></i><strong>Reason:</strong> ${safeReason}</div>`;
                        } else {
                            statusCell.innerHTML = `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1"><i class="fa-solid fa-clock me-1"></i> Pending Approval</span><div class="text-muted mt-1" style="font-size: 0.72rem;">Awaiting Super Admin review</div>`;
                        }
                    }
                    if (datesCell) {
                        let appHtml = `<span class="text-warning-emphasis">Pending</span>`;
                        if (item.approved_at) appHtml = `<span class="fw-semibold text-success">${item.approved_at}</span>`;
                        else if (item.status === 'rejected') appHtml = `<span class="text-danger">Not approved</span>`;
                        else if (item.status === 'approved') appHtml = `<span class="text-success fw-semibold">Approved</span>`;
                        datesCell.innerHTML = `<div class="small text-dark"><span class="text-muted">Submitted:</span> <span class="fw-semibold">${item.submitted_at}</span></div><div class="small mt-1"><span class="text-muted">Approved:</span> ${appHtml}</div>`;
                    }
                });
            }
            const syncLabel = document.getElementById('liveSyncedAt');
            if (syncLabel && data.synced_at) syncLabel.innerText = data.synced_at;
        } catch (e) {
        } finally {
            if (manual && btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-rotate me-1"></i> Sync Live Status';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        setInterval(() => syncSellerCoursesLive(false), 15000);
    });
</script>
@endsection

