@extends('seller.layouts.seller')

@section('title', 'Business Listing Reviews - Seller Dashboard')

@section('styles')
<style>
    .rev-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.2rem 1.35rem;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        height: 100%;
    }
    .rev-kpi-card:hover,
    .rev-kpi-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        border-color: #93c5fd;
        outline: none;
    }
    .rev-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1" style="font-size: 1.6rem;">Business Listing Reviews</h2>
            <p class="text-muted small mb-0">Customer feedback, star ratings, and replies across your listed businesses.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('seller.listings.index') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold btn-sm">All Listings</a>
            <a href="{{ route('seller.reviews.index') }}" class="btn btn-primary rounded-pill px-3 fw-semibold btn-sm">All Store Reviews</a>
        </div>
    </div>

    <!-- 4 Clickable KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="rev-kpi-card" role="button" tabindex="0" onclick="openListingRevKpi('all', 'All Listing Reviews', 'Every customer rating submitted for your business listings')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Reviews</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['total']) }}</h3>
                        <div class="text-muted small mt-1" style="font-size: 0.72rem;">Click to view all reviews</div>
                    </div>
                    <div class="rev-kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-solid fa-comments"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="rev-kpi-card" role="button" tabindex="0" onclick="openListingRevKpi('all', 'Average Listing Rating', 'Overall rating performance across all listing reviews')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Average Rating</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['avg_rating'], 1) }} <small class="text-warning fs-6">★</small></h3>
                        <div class="text-muted small mt-1" style="font-size: 0.72rem;">Click for full breakdown</div>
                    </div>
                    <div class="rev-kpi-icon" style="background: #fef3c7; color: #d97706;"><i class="fa-solid fa-star"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="rev-kpi-card" role="button" tabindex="0" onclick="openListingRevKpi('five_star', '5-Star Listing Reviews', 'Top-rated customer feedback on your business profile')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">5-Star Reviews</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['five_star']) }}</h3>
                        <div class="text-muted small mt-1" style="font-size: 0.72rem;">Click to view 5-star reviews</div>
                    </div>
                    <div class="rev-kpi-icon" style="background: #ecfdf5; color: #059669;"><i class="fa-solid fa-award"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="rev-kpi-card" role="button" tabindex="0" onclick="openListingRevKpi('pending', 'Reviews Needing Reply', 'Listing reviews you have not replied to yet')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Replied</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['replied']) }}</h3>
                        <div class="text-muted small mt-1" style="font-size: 0.72rem;">Click for pending replies</div>
                    </div>
                    <div class="rev-kpi-icon" style="background: #f5f3ff; color: #7c3aed;"><i class="fa-solid fa-reply"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('seller.listings.reviews') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search reviewer, listing name, or comment...">
                </div>
                <div class="col-md-3">
                    <select name="rating" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" {{ $ratingFilter === 'all' ? 'selected' : '' }}>All Ratings</option>
                        @foreach([5, 4, 3, 2, 1] as $star)
                            <option value="{{ $star }}" {{ (string)$ratingFilter === (string)$star ? 'selected' : '' }}>{{ $star }} Stars</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2 justify-content-md-end">
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">Filter</button>
                    <a href="{{ route('seller.listings.reviews') }}" class="btn btn-outline-secondary btn-sm px-3">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Reviews List -->
    <div class="d-flex flex-column gap-3">
        @forelse($reviews as $rev)
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">{{ $rev->user_name ?: 'Customer' }} <span class="text-muted fw-normal small">• {{ $rev->item_title ?: 'Business Listing' }}</span></h6>
                        <small class="text-muted">{{ $rev->user_city ?: 'Verified Customer' }} • {{ $rev->created_at ? $rev->created_at->format('d M Y') : '' }}</small>
                    </div>
                    <div class="text-warning fw-bold">
                        @for($i = 1; $i <= 5; $i++)
                            <i class="fa-solid fa-star{{ $i <= round((float)$rev->rating) ? '' : ' text-muted opacity-25' }}"></i>
                        @endfor
                        <span class="text-dark ms-1">{{ number_format((float)$rev->rating, 1) }}</span>
                    </div>
                </div>
                <p class="text-secondary mb-3">{{ $rev->review_text ?: 'Submitted star rating.' }}</p>
                @if(!empty($rev->seller_reply))
                    <div class="p-3 bg-light rounded-3 border mb-2">
                        <div class="fw-bold small text-primary mb-1"><i class="fa-solid fa-reply me-1"></i> Your Reply</div>
                        <div class="small text-dark">{{ $rev->seller_reply }}</div>
                    </div>
                @endif
                <form method="POST" action="{{ route('seller.reviews.reply', $rev->id) }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="reply" class="form-control form-control-sm" value="{{ $rev->seller_reply }}" placeholder="Write or update your public reply to this review..." required>
                    <button type="submit" class="btn btn-outline-primary btn-sm text-nowrap fw-semibold px-3">Save Reply</button>
                </form>
            </div>
        @empty
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted bg-white">
                <i class="fa-regular fa-star fs-2 mb-2 opacity-50"></i>
                <div class="fw-semibold text-dark">No listing reviews yet</div>
                <div class="small">Customer reviews for your business listings will appear here.</div>
            </div>
        @endforelse
    </div>
</div>

<!-- KPI Popup Modal -->
<div class="modal fade" id="listingReviewsKpiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="lRevTitle">Listing Reviews</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="lRevCount">0</span>
                    </div>
                    <small class="text-muted" id="lRevSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="lRevSearch" class="form-control form-control-sm mb-3" placeholder="Filter reviews..." oninput="filterLRevRows()">
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Reviewer</th>
                                <th>Listing</th>
                                <th>Rating</th>
                                <th>Feedback</th>
                                <th>Reply Status</th>
                            </tr>
                        </thead>
                        <tbody id="lRevBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const lRevBuckets = @json($kpiPopupsData);
    let activeLRevRows = [];

    function escRev(v) {
        return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function openListingRevKpi(key, title, sub) {
        activeLRevRows = Array.isArray(lRevBuckets[key]) ? lRevBuckets[key] : [];
        document.getElementById('lRevTitle').textContent = title;
        document.getElementById('lRevSub').textContent = sub || '';
        document.getElementById('lRevSearch').value = '';
        renderLRevRows(activeLRevRows);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('listingReviewsKpiModal')).show();
    }

    function filterLRevRows() {
        const t = (document.getElementById('lRevSearch').value || '').trim().toLowerCase();
        if (!t) return renderLRevRows(activeLRevRows);
        renderLRevRows(activeLRevRows.filter(r => `${r.user_name} ${r.item_title} ${r.review_text}`.toLowerCase().includes(t)));
    }

    function renderLRevRows(rows) {
        document.getElementById('lRevCount').textContent = rows.length;
        const tbody = document.getElementById('lRevBody');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No matching reviews found.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td class="ps-3"><div class="fw-bold">${escRev(r.user_name)}</div><small class="text-muted">${escRev(r.date)}</small></td>
                <td>${escRev(r.item_title)}</td>
                <td><span class="badge bg-warning-subtle text-warning-emphasis">${escRev(r.rating)} ★</span></td>
                <td style="max-width:340px;">${escRev(r.review_text || 'Rated without comment')}</td>
                <td>${r.seller_reply ? '<span class="badge bg-success-subtle text-success">Replied</span>' : '<span class="badge bg-secondary-subtle text-secondary">Pending</span>'}</td>
            </tr>
        `).join('');
    }
</script>
@endsection
