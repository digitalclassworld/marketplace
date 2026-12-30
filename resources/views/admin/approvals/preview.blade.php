@extends('admin.layouts.admin')

@section('title', 'Super Admin ' . $entityLabel . ' Preview - ' . $title)

@section('content')
<div class="container-fluid px-0">

    <!-- Top Breadcrumb & Action Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('admin.dashboard') }}#pendingRequestsModal" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Pending Approvals
                </a>
                <a href="{{ $catalogUrl }}" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-layer-group me-1 text-primary"></i> {{ $catalogLabel }}
                </a>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if($isPending)
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 rounded-pill fw-bold">
                        <i class="fa-solid fa-hourglass-half me-1"></i> Pending Super Admin Review
                    </span>
                @elseif($isApproved)
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-bold">
                        <i class="fa-solid fa-circle-check me-1"></i> {{ $statusLabel }}
                    </span>
                @else
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill fw-bold">
                        <i class="fa-solid fa-circle-xmark me-1"></i> {{ $statusLabel }}
                    </span>
                @endif

                @if(!$isApproved)
                    <form action="{{ $approveUrl }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-bold shadow-sm">
                            <i class="fa-solid fa-check me-1"></i> Approve &amp; Publish Live
                        </button>
                    </form>
                @endif

                @if(!$isRejected)
                    @if($rejectNeedsReason)
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#previewPageRejectModal">
                            <i class="fa-solid fa-xmark me-1"></i> Reject with Reason
                        </button>
                    @else
                        <form action="{{ $rejectUrl }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to reject this {{ strtolower($entityLabel) }}?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold">
                                <i class="fa-solid fa-xmark me-1"></i> Reject
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </div>

    @if(!empty($rejectionNote))
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4 d-flex align-items-start gap-2">
            <i class="fa-solid fa-triangle-exclamation fs-5 mt-0.5"></i>
            <div>
                <div class="fw-bold">Previous Rejection Reason</div>
                <div class="small">{{ $rejectionNote }}</div>
            </div>
        </div>
    @endif

    <!-- Full Hero Card -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="px-4 py-2 small fw-semibold border-bottom bg-warning-subtle text-warning-emphasis d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span><i class="fa-solid fa-shield-halved me-1"></i> Super Admin {{ $entityLabel }} Preview — Complete Details Before Approval</span>
            <span class="font-monospace fw-bold">{{ $code }}</span>
        </div>
        <div class="card-body p-4 bg-white">
            <div class="row g-4 align-items-center">
                <div class="col-lg-4 col-md-5">
                    <img src="{{ $bannerImage }}" alt="{{ $title }}" class="w-100 rounded-4 border shadow-sm object-fit-cover" style="height: 240px;">
                </div>
                <div class="col-lg-8 col-md-7">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3">{{ $badgePrimary }}</span>
                        <span class="badge bg-light text-dark border rounded-pill px-3">{{ $badgeSecondary }}</span>
                        <span class="badge bg-dark-subtle text-dark border font-monospace rounded-pill px-3">{{ $code }}</span>
                        @foreach($badgesExtra as $bx)
                            <span class="badge bg-info-subtle text-info rounded-pill px-3">{{ $bx }}</span>
                        @endforeach
                    </div>

                    <h2 class="fw-bold text-dark mb-2">{{ $title }}</h2>
                    @if($subtitle !== '')
                        <p class="text-muted mb-3 fs-6">{{ $subtitle }}</p>
                    @endif

                    <div class="d-flex flex-wrap align-items-center gap-4 pt-2 border-top">
                        <div>
                            <span class="text-muted small d-block">{{ $priceLabel }}</span>
                            <span class="h3 fw-bold text-dark mb-0">{{ $priceValue }}</span>
                            @if($origPriceValue !== '')
                                <span class="text-muted text-decoration-line-through ms-2">{{ $origPriceValue }}</span>
                            @endif
                        </div>
                        <div class="border-start ps-4">
                            <span class="text-muted small d-block">Submitted / Applied Date</span>
                            <span class="fw-bold text-dark">{{ $submittedAt }}</span>
                        </div>
                        @if($approvedAt)
                            <div class="border-start ps-4">
                                <span class="text-muted small d-block">Approved Date</span>
                                <span class="fw-bold text-success">{{ $approvedAt }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main 2-Column Detailed Content -->
    <div class="row g-4">
        <!-- LEFT 8 COLS: Description, Curriculum / Highlights / Complete Specs / Gallery -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom px-4 py-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-align-left text-primary me-2"></i>Full Description &amp; Overview</h5>
                </div>
                <div class="card-body p-4">
                    <div class="text-secondary" style="line-height: 1.75; white-space: pre-line;">{{ $fullDescription }}</div>

                    @if($videoUrl !== '')
                        <div class="mt-4 pt-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <span class="fw-semibold text-dark small"><i class="fa-solid fa-video text-danger me-1"></i> Attached Promo / Intro Video URL</span>
                            <a href="{{ $videoUrl }}" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                <i class="fa-solid fa-play me-1"></i> Open Video Link
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            @if(!empty($curriculum))
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list-check text-primary me-2"></i>Complete Course Curriculum</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3">{{ count($curriculum) }} Lectures</span>
                    </div>
                    <div class="card-body p-4 d-flex flex-column gap-3">
                        @foreach(collect($curriculum)->groupBy('section_title') as $secTitle => $lectures)
                            <div class="border rounded-3 overflow-hidden">
                                <div class="bg-light px-3 py-2 fw-bold text-dark small border-bottom d-flex justify-content-between">
                                    <span>{{ $secTitle }}</span>
                                    <span class="text-muted fw-normal">{{ $lectures->count() }} lecture(s)</span>
                                </div>
                                @foreach($lectures as $lec)
                                    <div class="px-3 py-2 bg-white border-bottom d-flex justify-content-between align-items-center small gap-2">
                                        <span><i class="fa-regular fa-circle-play text-primary me-2"></i>{{ $lec['lecture_title'] }}</span>
                                        <div class="d-flex align-items-center gap-3 text-muted">
                                            <span>{{ $lec['duration'] }}</span>
                                            @if(!empty($lec['video_url']))
                                                <a href="{{ $lec['video_url'] }}" target="_blank" class="text-primary text-decoration-none fw-semibold">Watch</a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(!empty($highlights))
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom px-4 py-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list-check text-primary me-2"></i>{{ $highlightsTitle }}</h5>
                    </div>
                    <div class="card-body p-4">
                        <ul class="list-group list-group-flush">
                            @foreach($highlights as $hl)
                                <li class="list-group-item px-0 py-2 d-flex align-items-start gap-2 border-bottom">
                                    <i class="fa-solid fa-circle-check text-success mt-1"></i>
                                    <span class="text-dark">{{ $hl }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom px-4 py-3">
                    <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-table-list text-primary me-2"></i>Complete {{ $entityLabel }} Specifications</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <tbody>
                                @foreach($detailsGrid as $row)
                                    <tr>
                                        <th class="ps-4 text-muted fw-semibold bg-light" style="width: 34%;">{{ $row['label'] }}</th>
                                        <td class="pe-4 text-dark fw-medium">{{ $row['value'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if(!empty($gallery))
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white border-bottom px-4 py-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="fa-regular fa-images text-primary me-2"></i>Media Gallery</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            @foreach($gallery as $gImg)
                                <div class="col-md-4 col-6">
                                    <a href="{{ $gImg }}" target="_blank">
                                        <img src="{{ $gImg }}" alt="Gallery" class="w-100 rounded-3 border object-fit-cover" style="height: 140px;">
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- RIGHT 4 COLS: Seller / Owner Card & Approval Decision Box -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white border-bottom px-4 py-3">
                    <h6 class="fw-bold text-dark mb-0">Seller / Applicant Information</h6>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="{{ $sellerCard['avatar'] }}" alt="{{ $sellerCard['name'] }}" class="rounded-circle border shadow-xs object-fit-cover" style="width: 56px; height: 56px;">
                        <div class="overflow-hidden">
                            <h6 class="fw-bold text-dark mb-0 text-truncate">{{ $sellerCard['name'] }}</h6>
                            <div class="text-primary font-monospace small fw-bold">{{ $sellerCard['code'] }}</div>
                            <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i>{{ $sellerCard['city'] }}</small>
                        </div>
                    </div>

                    <div class="border-top pt-3 small d-flex flex-column gap-2 text-secondary">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">Email:</span>
                            <strong class="text-dark text-break text-end">{{ $sellerCard['email'] }}</strong>
                        </div>
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">Phone:</span>
                            <strong class="text-dark text-end">{{ $sellerCard['phone'] }}</strong>
                        </div>
                    </div>

                    @if(!empty($sellerCard['url']))
                        <a href="{{ $sellerCard['url'] }}" class="btn btn-outline-primary btn-sm w-100 rounded-pill mt-3 fw-semibold">
                            <i class="fa-regular fa-id-card me-1"></i> View Full Seller Account
                        </a>
                    @endif
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white border-bottom px-4 py-3">
                    <h6 class="fw-bold text-dark mb-0">Super Admin Approval Decision</h6>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted mb-3">
                        Once approved, this {{ strtolower($entityLabel) }} becomes active across the marketplace immediately.
                    </p>
                    @if(!$isApproved)
                        <form action="{{ $approveUrl }}" method="POST" class="mb-2">
                            @csrf
                            <button type="submit" class="btn btn-success w-100 fw-bold rounded-3 py-2">
                                <i class="fa-solid fa-check me-1"></i> Approve &amp; Publish Live
                            </button>
                        </form>
                    @else
                        <div class="alert alert-success py-2 px-3 small fw-semibold mb-2 rounded-3">
                            <i class="fa-solid fa-circle-check me-1"></i> Currently Approved &amp; Live
                        </div>
                    @endif

                    @if(!$isRejected)
                        @if($rejectNeedsReason)
                            <form action="{{ $rejectUrl }}" method="POST" class="mt-3 pt-3 border-top">
                                @csrf
                                <label class="form-label small fw-bold text-dark">Reject with Reason <span class="text-danger">*</span></label>
                                <textarea name="reason" rows="3" class="form-control form-control-sm mb-2" required minlength="5" placeholder="Explain what the seller needs to update..."></textarea>
                                <button type="submit" class="btn btn-outline-danger w-100 btn-sm fw-bold rounded-3 py-2">
                                    <i class="fa-solid fa-xmark me-1"></i> Reject with Reason
                                </button>
                            </form>
                        @else
                            <form action="{{ $rejectUrl }}" method="POST" onsubmit="return confirm('Reject this {{ strtolower($entityLabel) }}?');">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger w-100 fw-bold rounded-3 py-2">
                                    <i class="fa-solid fa-xmark me-1"></i> Reject {{ $entityLabel }}
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

@if($rejectNeedsReason)
    <div class="modal fade" id="previewPageRejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="{{ $rejectUrl }}" method="POST">
                    @csrf
                    <div class="modal-header border-bottom bg-danger-subtle">
                        <h5 class="modal-title fw-bold text-danger-emphasis mb-0">Reject {{ $entityLabel }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <label class="form-label small fw-bold text-dark">Reason for Rejection <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="4" class="form-control" required minlength="5" placeholder="Clearly explain why this item was rejected..."></textarea>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger btn-sm fw-bold px-4">Confirm Rejection</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
