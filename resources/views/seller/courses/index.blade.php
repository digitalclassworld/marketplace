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
            <a href="{{ route('seller.bulk-import.index', ['type' => 'courses']) }}" class="btn btn-outline-primary btn-sm px-3">
                <i class="fa-solid fa-layer-group me-1"></i> Bulk Add Courses
            </a>
            <a href="{{ route('seller.courses.create') }}" class="btn btn-primary btn-sm px-3 shadow-sm" style="background-color: #0066ff;">
                <i class="fa-solid fa-plus me-1"></i> Add New Course
            </a>
        </div>
    </div>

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

    <!-- Search Bar & Status Filter -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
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
                            <th class="py-3">Buyers &amp; Business</th>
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
                                <td style="min-width: 175px;">
                                    @php
                                        $bs = $course->buyers_summary ?? ['buyers_count' => 0, 'completed_count' => 0, 'total_business' => 0, 'commission_rate' => 30, 'commission_amount' => 0, 'net_earning' => 0, 'buyers' => []];
                                    @endphp
                                    <div class="d-flex flex-column gap-1">
                                        <div class="small fw-bold text-dark">
                                            {{ $bs['buyers_count'] }} {{ $bs['buyers_count'] === 1 ? 'Buyer' : 'Buyers' }}
                                            <span class="text-success fw-semibold ms-1">({{ $bs['completed_count'] }} Completed)</span>
                                        </div>
                                        <div class="small text-muted">
                                            Business: <strong class="text-dark">₹{{ number_format($bs['total_business'], 2) }}</strong>
                                        </div>
                                        <button type="button"
                                                class="btn btn-xs btn-outline-primary py-0 px-2 fw-semibold align-self-start"
                                                style="font-size: 0.72rem;"
                                                onclick="openCourseBuyersModal({{ json_encode($bs) }})">
                                            <i class="fa-solid fa-users me-1"></i> Buyers, Commission &amp; Logs
                                        </button>
                                    </div>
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
                                    @php
                                        $previewData = [
                                            'id'                   => $course->id,
                                            'source'               => $course->source ?? 'catalog',
                                            'source_label'         => $course->source_label ?? 'Marketplace Course',
                                            'title'                => $course->title,
                                            'category'             => $course->category ?? 'General',
                                            'level'                => $course->level ?? 'All Levels',
                                            'language'             => $course->language ?? 'English, Hindi',
                                            'short_description'    => $course->short_description ?? '',
                                            'description'          => $course->description ?? ($course->short_description ?? ''),
                                            'thumbnail'            => $course->thumbnail ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=400&auto=format&fit=crop&q=80',
                                            'cover_image'          => ($course->cover_image ?? $course->thumbnail) ?: 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800&auto=format&fit=crop&q=80',
                                            'video_url'            => $course->video_url ?? '',
                                            'is_free'              => (bool) $course->is_free,
                                            'price'                => (float) $course->price,
                                            'discount_price'       => $course->discount_price ? (float) $course->discount_price : null,
                                            'access_type'          => $course->access_type ?? 'Lifetime Access',
                                            'certificate_included' => $course->certificate_included ?? true,
                                            'qa_enabled'           => $course->qa_enabled ?? true,
                                            'status'               => strtolower((string) ($course->status ?? 'pending')),
                                            'rejection_reason'     => (string) ($course->rejection_reason ?? ''),
                                            'submitted_at'         => $course->created_at ? \Carbon\Carbon::parse($course->created_at)->format('d M Y, h:i A') : '—',
                                            'approved_at'          => !empty($course->approved_at) ? \Carbon\Carbon::parse($course->approved_at)->format('d M Y, h:i A') : '—',
                                            'curriculum'           => $course->curriculum ?? [],
                                            'public_url'           => $course->public_url ?? '',
                                            'edit_url'             => route('seller.courses.edit', ['id' => $course->id, 'source' => $course->source ?? 'catalog']),
                                            'delete_url'           => route('seller.courses.destroy', $course->id),
                                        ];
                                        $deletePayload = [
                                            'id'         => $course->id,
                                            'source'     => $course->source ?? 'catalog',
                                            'title'      => $course->title,
                                            'delete_url' => route('seller.courses.destroy', $course->id),
                                        ];
                                    @endphp
                                    <div class="d-inline-flex flex-wrap justify-content-end align-items-center gap-1">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-info py-1 px-2 fw-semibold"
                                                style="font-size: 0.74rem;"
                                                onclick='openSellerCoursePreview(@json($previewData))'
                                                title="Preview Course">
                                            <i class="fa-regular fa-eye me-1"></i> Preview
                                        </button>
                                        <a href="{{ $previewData['edit_url'] }}"
                                           class="btn btn-sm btn-outline-primary py-1 px-2 fw-semibold"
                                           style="font-size: 0.74rem;"
                                           title="Edit Course">
                                            <i class="fa-regular fa-pen-to-square me-1"></i> Edit
                                        </a>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger py-1 px-2 fw-semibold"
                                                style="font-size: 0.74rem;"
                                                onclick='openDeleteSellerCourseModal(@json($deletePayload))'
                                                title="Delete Course">
                                            <i class="fa-regular fa-trash-can me-1"></i> Delete
                                        </button>
                                        @if($course->status === 'approved' && !empty($course->public_url))
                                            <a href="{{ $course->public_url }}" target="_blank" class="btn btn-sm btn-outline-success py-1 px-2 fw-semibold" style="font-size: 0.74rem;" title="View Live Course">
                                                Live <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
                                            </a>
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

<!-- ============================================== -->
<!-- SELLER COURSE FULL PREVIEW MODAL               -->
<!-- ============================================== -->
<div class="modal fade" id="sellerCoursePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white px-4 py-3 border-0">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-primary"><i class="fa-regular fa-eye me-1"></i> Course Preview</span>
                    <h5 class="modal-title fw-bold mb-0 fs-6" id="sellerPreviewModalTitle">Course Preview</h5>
                    <span class="badge" id="sellerPreviewStatusBadge">Pending</span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 bg-light">
                <div id="sellerPreviewAlertBanner" class="px-4 py-2 small fw-semibold border-bottom d-none"></div>

                <div class="bg-white border-bottom p-4">
                    <div class="row g-4 align-items-center">
                        <div class="col-md-4">
                            <img id="sellerPreviewBanner" src="" alt="Course Banner" class="w-100 rounded-3 border object-fit-cover" style="height: 200px;">
                        </div>
                        <div class="col-md-8">
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="sellerPreviewCategory">Category</span>
                                <span class="badge bg-light text-dark border" id="sellerPreviewLevel">Level</span>
                                <span class="badge bg-light text-dark border" id="sellerPreviewLanguage">Language</span>
                                <span class="badge bg-info-subtle text-info-emphasis border" id="sellerPreviewSourceLabel">Marketplace Course</span>
                            </div>
                            <h3 class="fw-bold text-dark mb-2" id="sellerPreviewHeading">Course Title</h3>
                            <p class="text-muted mb-3" id="sellerPreviewShortDesc">Course summary...</p>

                            <div class="d-flex flex-wrap align-items-center gap-4">
                                <div>
                                    <span class="text-muted small d-block">Pricing</span>
                                    <span class="h4 fw-bold text-dark mb-0" id="sellerPreviewPrice">Free</span>
                                    <span class="text-muted text-decoration-line-through ms-1 small" id="sellerPreviewOrigPrice"></span>
                                </div>
                                <div class="border-start ps-3">
                                    <span class="text-muted small d-block">Submitted Date</span>
                                    <span class="fw-semibold text-dark small" id="sellerPreviewSubmittedAt">—</span>
                                </div>
                                <div class="border-start ps-3">
                                    <span class="text-muted small d-block">Approved Date</span>
                                    <span class="fw-semibold text-success small" id="sellerPreviewApprovedAt">—</span>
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
                                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-align-left text-primary me-2"></i>Full Course Overview</h6>
                                    <div id="sellerPreviewFullDesc" class="text-secondary small" style="line-height: 1.7; white-space: pre-line;"></div>
                                    <div id="sellerPreviewVideoWrap" class="mt-3 pt-3 border-top d-none">
                                        <span class="small fw-bold text-dark me-2"><i class="fa-solid fa-video text-danger me-1"></i>Intro Video:</span>
                                        <a id="sellerPreviewVideoUrl" href="#" target="_blank" class="btn btn-sm btn-outline-danger">Watch Intro Video</a>
                                    </div>
                                </div>
                            </div>

                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list-check text-primary me-2"></i>Course Curriculum</h6>
                                        <span class="badge bg-primary-subtle text-primary" id="sellerPreviewLectureCount">0 Lectures</span>
                                    </div>
                                    <div id="sellerPreviewCurriculum" class="d-flex flex-column gap-3"></div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-body p-3">
                                    <h6 class="fw-bold text-dark mb-3">Course Settings</h6>
                                    <ul class="list-unstyled mb-0 small text-secondary d-flex flex-column gap-2">
                                        <li class="d-flex justify-content-between"><span>Access Type:</span><strong class="text-dark" id="sellerPreviewAccess">—</strong></li>
                                        <li class="d-flex justify-content-between"><span>Certificate:</span><strong class="text-success" id="sellerPreviewCertificate">Yes</strong></li>
                                        <li class="d-flex justify-content-between"><span>Q&amp;A Enabled:</span><strong class="text-dark" id="sellerPreviewQa">Yes</strong></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top px-4 py-3 justify-content-between">
                <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Close</button>
                <div class="d-flex gap-2">
                    <a id="sellerPreviewLiveBtn" href="#" target="_blank" class="btn btn-outline-success btn-sm px-3 fw-bold d-none">
                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Open Live Page
                    </a>
                    <a id="sellerPreviewEditBtn" href="#" class="btn btn-primary btn-sm px-4 fw-bold">
                        <i class="fa-regular fa-pen-to-square me-1"></i> Edit Course
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- DELETE COURSE CONFIRMATION MODAL               -->
<!-- ============================================== -->
<div class="modal fade" id="deleteSellerCourseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form id="deleteSellerCourseForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <input type="hidden" name="source" id="deleteSellerCourseSource" value="catalog">
                <div class="modal-header border-bottom px-4 py-3 bg-danger-subtle">
                    <h5 class="modal-title fw-bold text-danger-emphasis mb-0">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>Delete Course
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-2 text-dark">Are you sure you want to delete this course?</p>
                    <div class="p-3 rounded-3 bg-light border fw-bold text-dark mb-2" id="deleteSellerCourseTitle">Course Title</div>
                    <p class="small text-muted mb-0">This will remove the course and its curriculum from your catalog permanently.</p>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light btn-sm border px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4 fw-bold">
                        <i class="fa-regular fa-trash-can me-1"></i> Confirm Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function escSellerCourseHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function openSellerCoursePreview(c) {
        if (!c) return;
        document.getElementById('sellerPreviewModalTitle').innerText = c.title;
        document.getElementById('sellerPreviewHeading').innerText = c.title;
        document.getElementById('sellerPreviewBanner').src = c.cover_image || c.thumbnail;
        document.getElementById('sellerPreviewCategory').innerText = c.category || 'General';
        document.getElementById('sellerPreviewLevel').innerText = c.level || 'All Levels';
        document.getElementById('sellerPreviewLanguage').innerText = c.language || 'English, Hindi';
        document.getElementById('sellerPreviewSourceLabel').innerText = c.source_label || 'Marketplace Course';
        document.getElementById('sellerPreviewShortDesc').innerText = c.short_description || 'No short summary provided.';

        const st = String(c.status || 'pending').toLowerCase();
        const badge = document.getElementById('sellerPreviewStatusBadge');
        badge.innerText = st === 'approved' ? 'Published · Live' : (st === 'rejected' ? 'Rejected' : 'Pending Approval');
        badge.className = 'badge ' + (st === 'approved' ? 'bg-success' : (st === 'rejected' ? 'bg-danger' : 'bg-warning text-dark'));

        const alertEl = document.getElementById('sellerPreviewAlertBanner');
        if (st === 'rejected' && c.rejection_reason) {
            alertEl.className = 'px-4 py-2 small fw-semibold border-bottom bg-danger-subtle text-danger-emphasis';
            alertEl.innerHTML = '<i class="fa-solid fa-circle-exclamation me-1"></i> Rejection Reason: ' + escSellerCourseHtml(c.rejection_reason);
        } else if (st === 'pending') {
            alertEl.className = 'px-4 py-2 small fw-semibold border-bottom bg-warning-subtle text-warning-emphasis';
            alertEl.innerHTML = '<i class="fa-solid fa-clock me-1"></i> Awaiting Super Admin review. Not live on public marketplace yet.';
        } else {
            alertEl.className = 'px-4 py-2 small fw-semibold border-bottom bg-success-subtle text-success-emphasis';
            alertEl.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Approved &amp; Live on Digital Class Marketplace.';
        }

        const price = parseFloat(c.price || 0);
        const disc = parseFloat(c.discount_price || 0);
        if (c.is_free || price <= 0) {
            document.getElementById('sellerPreviewPrice').innerText = 'FREE';
            document.getElementById('sellerPreviewOrigPrice').innerText = '';
        } else if (disc > 0 && disc < price) {
            document.getElementById('sellerPreviewPrice').innerText = '₹' + disc.toLocaleString();
            document.getElementById('sellerPreviewOrigPrice').innerText = '₹' + price.toLocaleString();
        } else if (disc > price) {
            document.getElementById('sellerPreviewPrice').innerText = '₹' + price.toLocaleString();
            document.getElementById('sellerPreviewOrigPrice').innerText = '₹' + disc.toLocaleString();
        } else {
            document.getElementById('sellerPreviewPrice').innerText = '₹' + price.toLocaleString();
            document.getElementById('sellerPreviewOrigPrice').innerText = '';
        }

        document.getElementById('sellerPreviewSubmittedAt').innerText = c.submitted_at || '—';
        document.getElementById('sellerPreviewApprovedAt').innerText = c.approved_at || '—';

        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = c.description || c.short_description || 'No detailed description provided.';
        document.getElementById('sellerPreviewFullDesc').innerText = tempDiv.textContent || tempDiv.innerText || 'No detailed description provided.';

        const vidWrap = document.getElementById('sellerPreviewVideoWrap');
        const vidUrl = document.getElementById('sellerPreviewVideoUrl');
        if (c.video_url) {
            vidWrap.classList.remove('d-none');
            vidUrl.href = c.video_url;
        } else {
            vidWrap.classList.add('d-none');
        }

        const curr = Array.isArray(c.curriculum) ? c.curriculum : [];
        document.getElementById('sellerPreviewLectureCount').innerText = curr.length + ' Lectures';
        const currEl = document.getElementById('sellerPreviewCurriculum');
        if (curr.length === 0) {
            currEl.innerHTML = '<div class="alert alert-light border small text-muted mb-0">No sections or video lectures added yet.</div>';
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
                        <span>${escSellerCourseHtml(sec)}</span>
                        <span class="text-muted fw-normal">${lecs.length} lecture(s)</span>
                    </div>
                    <div>
                        ${lecs.map(l => `
                            <div class="px-3 py-2 bg-white border-bottom d-flex justify-content-between align-items-center small">
                                <span><i class="fa-regular fa-circle-play text-primary me-2"></i>${escSellerCourseHtml(l.lecture_title)}</span>
                                <span class="text-muted" style="font-size: 0.75rem;">${escSellerCourseHtml(l.duration || 'Self-paced')}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `).join('');
        }

        document.getElementById('sellerPreviewAccess').innerText = c.access_type || 'Lifetime Access';
        document.getElementById('sellerPreviewCertificate').innerText = c.certificate_included === false ? 'No' : 'Yes';
        document.getElementById('sellerPreviewQa').innerText = c.qa_enabled === false ? 'No' : 'Yes';

        document.getElementById('sellerPreviewEditBtn').href = c.edit_url || '#';
        const liveBtn = document.getElementById('sellerPreviewLiveBtn');
        if (st === 'approved' && c.public_url) {
            liveBtn.href = c.public_url;
            liveBtn.classList.remove('d-none');
        } else {
            liveBtn.classList.add('d-none');
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('sellerCoursePreviewModal')).show();
    }

    function openDeleteSellerCourseModal(info) {
        if (!info) return;
        document.getElementById('deleteSellerCourseForm').action = info.delete_url;
        document.getElementById('deleteSellerCourseSource').value = info.source || 'catalog';
        document.getElementById('deleteSellerCourseTitle').innerText = info.title || 'Course';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteSellerCourseModal')).show();
    }
</script>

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

    function openCourseBuyersModal(summary) {
        const titleEl = document.getElementById('cbmCourseTitle');
        const kpisEl = document.getElementById('cbmKpis');
        const tbodyEl = document.getElementById('cbmTableBody');
        if (!titleEl || !kpisEl || !tbodyEl) return;

        titleEl.textContent = summary.course_title || 'Course Buyers & Logs';
        const fmt = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        kpisEl.innerHTML = `
            <div class="col"><div class="p-2.5 rounded-3 bg-light border"><div class="text-muted" style="font-size:0.7rem;">Total Buyers</div><div class="fw-bold fs-6 text-dark">${summary.buyers_count || 0}</div></div></div>
            <div class="col"><div class="p-2.5 rounded-3 bg-success-subtle border border-success-subtle"><div class="text-success" style="font-size:0.7rem;">Completed</div><div class="fw-bold fs-6 text-success">${summary.completed_count || 0}</div></div></div>
            <div class="col"><div class="p-2.5 rounded-3 bg-primary-subtle border border-primary-subtle"><div class="text-primary" style="font-size:0.7rem;">Total Business</div><div class="fw-bold fs-6 text-primary">${fmt(summary.total_business)}</div></div></div>
            <div class="col"><div class="p-2.5 rounded-3 bg-warning-subtle border border-warning-subtle"><div class="text-warning-emphasis" style="font-size:0.7rem;">Commission (${summary.commission_rate || 30}%)</div><div class="fw-bold fs-6 text-warning-emphasis">${fmt(summary.commission_amount)}</div></div></div>
            <div class="col"><div class="p-2.5 rounded-3 bg-info-subtle border border-info-subtle"><div class="text-info-emphasis" style="font-size:0.7rem;">Net Earning</div><div class="fw-bold fs-6 text-info-emphasis">${fmt(summary.net_earning)}</div></div></div>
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

        const modal = new bootstrap.Modal(document.getElementById('courseBuyersModal'));
        modal.show();
    }
</script>

<!-- Per-Course Buyers, Commission & Logs Modal -->
<div class="modal fade" id="courseBuyersModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="cbmCourseTitle">Course Buyers &amp; Logs</h5>
                    <small class="text-muted">User-wise purchase, commission, completion status, and activity logs</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row row-cols-2 row-cols-md-5 g-2 mb-3" id="cbmKpis"></div>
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
                        <tbody id="cbmTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

