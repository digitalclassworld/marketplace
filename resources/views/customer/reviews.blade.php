@extends('customer.layouts.customer')

@section('title', 'Reviews & Ratings - Customer Dashboard')

@section('content')
<div class="py-4 bg-light" style="min-height: calc(100vh - 200px);">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1"><i class="fa-regular fa-star text-warning me-2"></i> Reviews &amp; Ratings</h3>
                <p class="text-muted small mb-0">Rate your completed courses, services, products, and coaching institutes.</p>
            </div>
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#writeCustomerReviewModal">
                <i class="fa-solid fa-plus me-1"></i> Write a Review
            </button>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4">
                <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- 4 Clickable KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100" role="button" tabindex="0" onclick="openCustRevModal('all', 'My Written Reviews', 'Every rating and review submitted from your account')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}" style="cursor: pointer;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Reviews Written</div>
                            <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['total_written']) }}</h3>
                            <small class="text-muted">Click to inspect</small>
                        </div>
                        <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:44px;height:44px;"><i class="fa-solid fa-pen-to-square"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100" role="button" tabindex="0" onclick="openCustRevModal('all', 'Average Rating Given', 'Breakdown of ratings you awarded')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}" style="cursor: pointer;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Avg. Rating Given</div>
                            <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['avg_rating'], 1) }} <span class="text-warning fs-5">★</span></h3>
                            <small class="text-muted">Across {{ $kpis['total_written'] }} reviews</small>
                        </div>
                        <div class="rounded-3 bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width:44px;height:44px;"><i class="fa-solid fa-star"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100" role="button" tabindex="0" onclick="openCustRevModal('pending', 'Items Ready to Review', 'Purchased or enrolled offerings awaiting your feedback')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}" style="cursor: pointer;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Pending Reviews</div>
                            <h3 class="fw-bold text-primary mb-0 mt-1">{{ number_format($kpis['pending_count']) }}</h3>
                            <small class="text-muted">Click to see items</small>
                        </div>
                        <div class="rounded-3 bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width:44px;height:44px;"><i class="fa-regular fa-clock"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100" role="button" tabindex="0" onclick="openCustRevModal('all', '5-Star Ratings Awarded', 'Top ratings shared with marketplace creators')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}" style="cursor: pointer;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">5-Star Reviews</div>
                            <h3 class="fw-bold text-success mb-0 mt-1">{{ number_format($kpis['five_star']) }}</h3>
                            <small class="text-muted">Published feedback</small>
                        </div>
                        <div class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:44px;height:44px;"><i class="fa-solid fa-award"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h6 class="fw-bold text-dark mb-3">Your Submitted Reviews ({{ $myReviews->count() }})</h6>
                    @forelse($myReviews as $rev)
                        <div class="p-3 border rounded-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-1">
                                <div>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill me-1">{{ ucfirst($rev->review_type ?: 'Item') }}</span>
                                    <strong class="text-dark">{{ $rev->item_title }}</strong>
                                    <div class="small text-muted">{{ $rev->created_at ? $rev->created_at->format('d M Y') : '' }}</div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-warning-subtle text-warning-emphasis fw-bold">{{ number_format((float)$rev->rating, 1) }} ★</span>
                                    <form method="POST" action="{{ route('customer.reviews.destroy', $rev->id) }}" onsubmit="return confirm('Delete this review?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0"><i class="fa-regular fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </div>
                            <p class="text-secondary small mb-0">{{ $rev->review_text }}</p>
                            @if(!empty($rev->seller_reply))
                                <div class="mt-2 p-2.5 bg-light rounded-3 border small">
                                    <strong class="text-primary">Seller Response:</strong> {{ $rev->seller_reply }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="fa-regular fa-star fs-1 opacity-50 mb-2 d-block"></i>
                            <div class="fw-semibold text-dark">You haven't written any reviews yet</div>
                            <p class="small mb-3">Share your feedback to help other learners choose the right course or institute.</p>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#writeCustomerReviewModal">Write Your First Review</button>
                        </div>
                    @endforelse
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <h6 class="fw-bold text-dark mb-3">Quick Submit Review</h6>
                    <form method="POST" action="{{ route('customer.reviews.store') }}">
                        @csrf
                        <div class="mb-2.5">
                            <label class="form-label small fw-bold">Category</label>
                            <select name="review_type" class="form-select form-select-sm" required>
                                <option value="course">Course</option>
                                <option value="service">Service</option>
                                <option value="product">Product</option>
                                <option value="listing">Business Listing</option>
                            </select>
                        </div>
                        <div class="mb-2.5">
                            <label class="form-label small fw-bold">Course / Business Name</label>
                            @if($reviewableItems->isNotEmpty())
                                <select class="form-select form-select-sm mb-1" onchange="if(this.value){document.getElementById('revItemTitleSide').value=this.value;}">
                                    <option value="">-- Pick from your items or type below --</option>
                                    @foreach($reviewableItems as $item)
                                        <option value="{{ $item['item_title'] }}">{{ $item['item_title'] }} ({{ ucfirst($item['type']) }})</option>
                                    @endforeach
                                </select>
                            @endif
                            <input type="text" name="item_title" id="revItemTitleSide" class="form-control form-control-sm" placeholder="Enter course or business name" required>
                        </div>
                        <div class="mb-2.5">
                            <label class="form-label small fw-bold">Rating</label>
                            <select name="rating" class="form-select form-select-sm" required>
                                <option value="5">★★★★★ (5 - Excellent)</option>
                                <option value="4">★★★★☆ (4 - Very Good)</option>
                                <option value="3">★★★☆☆ (3 - Good)</option>
                                <option value="2">★★☆☆☆ (2 - Fair)</option>
                                <option value="1">★☆☆☆☆ (1 - Poor)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Your Review</label>
                            <textarea name="review_text" rows="3" class="form-control form-control-sm" placeholder="Share what you liked..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 rounded-pill fw-bold">Publish Review</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Write Review Modal -->
<div class="modal fade" id="writeCustomerReviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Write a Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('customer.reviews.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Offering Type</label>
                        <select name="review_type" class="form-select" required>
                            <option value="course">Course</option>
                            <option value="service">Service</option>
                            <option value="product">Product</option>
                            <option value="listing">Business Listing</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Title *</label>
                        <input type="text" name="item_title" class="form-control" placeholder="e.g. Digital Marketing Mastery" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Star Rating *</label>
                        <select name="rating" class="form-select" required>
                            <option value="5">5 Stars — Excellent</option>
                            <option value="4">4 Stars — Very Good</option>
                            <option value="3">3 Stars — Good</option>
                            <option value="2">2 Stars — Fair</option>
                            <option value="1">1 Star — Needs Improvement</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Review Details *</label>
                        <textarea name="review_text" rows="4" class="form-control" required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-4">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- KPI Popup Modal -->
<div class="modal fade" id="custReviewsKpiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="crTitle">Reviews</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="crCount">0</span>
                    </div>
                    <small class="text-muted" id="crSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Offering</th>
                                <th>Category</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="crBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const custRevData = @json($kpiPopupsData);
    function escCr(v) { return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function openCustRevModal(key, title, sub) {
        const rows = Array.isArray(custRevData[key]) ? custRevData[key] : [];
        document.getElementById('crTitle').textContent = title;
        document.getElementById('crSub').textContent = sub || '';
        document.getElementById('crCount').textContent = rows.length;
        const tbody = document.getElementById('crBody');
        tbody.innerHTML = rows.length
            ? rows.map(r => `<tr><td class="ps-3 fw-bold">${escCr(r.title)}</td><td>${escCr(r.type)}</td><td><span class="badge bg-warning-subtle text-warning-emphasis">${escCr(r.rating)}</span></td><td>${escCr(r.text)}</td><td class="small text-muted">${escCr(r.date)}</td></tr>`).join('')
            : '<tr><td colspan="5" class="text-center py-4 text-muted">No items found.</td></tr>';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('custReviewsKpiModal')).show();
    }
</script>
@endsection
