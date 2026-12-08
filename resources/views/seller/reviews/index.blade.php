@extends('seller.layouts.seller')

@section('title', 'Reviews & Ratings - Seller Dashboard')

@section('styles')
<style>
    .sr-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.25rem 1.4rem;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        height: 100%;
    }
    .sr-kpi-card:hover,
    .sr-kpi-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        border-color: #93c5fd;
        outline: none;
    }
    .sr-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1" style="font-size: 1.6rem;">Reviews &amp; Ratings</h2>
            <p class="text-muted small mb-0">Manage verified customer feedback across your courses, services, products, and business listings.</p>
        </div>
        <a href="{{ route('seller.listings.reviews') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
            <i class="fa-solid fa-building me-1"></i> Listing Reviews Only
        </a>
    </div>

    <!-- 4 Clickable KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="sr-kpi-card" role="button" tabindex="0" onclick="openStoreRevKpi('all', 'Store Rating Overview', 'All verified ratings contributing to your seller score')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Average Rating</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['avg_rating'], 1) }} <span class="text-warning fs-5">★</span></h3>
                        <small class="text-muted">Click for breakdown</small>
                    </div>
                    <div class="sr-kpi-icon" style="background: #fef3c7; color: #d97706;"><i class="fa-solid fa-star"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="sr-kpi-card" role="button" tabindex="0" onclick="openStoreRevKpi('all', 'All Reviews', 'Complete list of reviews across your catalog')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Reviews</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['total']) }}</h3>
                        <small class="text-muted">Across all offerings</small>
                    </div>
                    <div class="sr-kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-solid fa-comments"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="sr-kpi-card" role="button" tabindex="0" onclick="openStoreRevKpi('five_star', '5-Star Customer Reviews', 'Top positive ratings received from buyers')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">5-Star Reviews</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['five_star']) }}</h3>
                        <small class="text-muted">Click to view 5-star list</small>
                    </div>
                    <div class="sr-kpi-icon" style="background: #dcfce7; color: #16a34a;"><i class="fa-solid fa-award"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="sr-kpi-card" role="button" tabindex="0" onclick="openStoreRevKpi('pending', 'Reviews Awaiting Reply', 'Customer reviews you have not replied to yet')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Awaiting Reply</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['pending']) }}</h3>
                        <small class="text-muted">Click to reply quickly</small>
                    </div>
                    <div class="sr-kpi-icon" style="background: #fff7ed; color: #ea580c;"><i class="fa-solid fa-reply"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Rating Breakdown -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <h6 class="fw-bold mb-3">Star Distribution</h6>
                @foreach($ratingDistribution as $star => $dist)
                    <div class="d-flex align-items-center gap-2 mb-2.5">
                        <span class="small fw-bold text-dark text-nowrap" style="width: 38px;">{{ $star }} ★</span>
                        <div class="progress flex-grow-1" style="height: 8px;">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $dist['pct'] }}%"></div>
                        </div>
                        <span class="small text-muted text-end" style="width: 48px;">{{ $dist['count'] }} ({{ $dist['pct'] }}%)</span>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Filters + Reviews Feed -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-3 mb-3 bg-white">
                <form method="GET" action="{{ route('seller.reviews.index') }}" class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search reviewer, item, or text...">
                    </div>
                    <div class="col-md-3">
                        <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" {{ $typeFilter === 'all' ? 'selected' : '' }}>All Categories</option>
                            <option value="course" {{ $typeFilter === 'course' ? 'selected' : '' }}>Courses</option>
                            <option value="service" {{ $typeFilter === 'service' ? 'selected' : '' }}>Services</option>
                            <option value="product" {{ $typeFilter === 'product' ? 'selected' : '' }}>Products</option>
                            <option value="listing" {{ $typeFilter === 'listing' ? 'selected' : '' }}>Business Listings</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="rating" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" {{ $ratingFilter === 'all' ? 'selected' : '' }}>All Stars</option>
                            @foreach([5, 4, 3, 2, 1] as $s)
                                <option value="{{ $s }}" {{ (string)$ratingFilter === (string)$s ? 'selected' : '' }}>{{ $s }} Stars</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <a href="{{ route('seller.reviews.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>

            <div class="d-flex flex-column gap-3">
                @forelse($reviews as $rev)
                    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 bg-white">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h6 class="fw-bold text-dark mb-0">{{ $rev->user_name ?: 'Customer' }}</h6>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill">{{ ucfirst((string)($rev->review_type ?: 'Item')) }}</span>
                                </div>
                                <small class="text-muted">{{ $rev->item_title ?: '-' }} • {{ $rev->created_at ? $rev->created_at->format('d M Y') : '' }}</small>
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
                                <div class="fw-bold small text-primary mb-1"><i class="fa-solid fa-reply me-1"></i> Store Response</div>
                                <div class="small text-dark">{{ $rev->seller_reply }}</div>
                            </div>
                        @endif
                        <form method="POST" action="{{ route('seller.reviews.reply', $rev->id) }}" class="d-flex gap-2">
                            @csrf
                            <input type="text" name="reply" class="form-control form-control-sm" value="{{ $rev->seller_reply }}" placeholder="Write a public response to this review..." required>
                            <button type="submit" class="btn btn-outline-primary btn-sm text-nowrap fw-semibold px-3">Post Reply</button>
                        </form>
                    </div>
                @empty
                    <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted bg-white">
                        <i class="fa-regular fa-star fs-2 mb-2 opacity-50"></i>
                        <div class="fw-semibold text-dark">No customer reviews yet</div>
                        <div class="small">Customer reviews across all your listings and courses will appear here.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- KPI Popup Modal -->
<div class="modal fade" id="storeReviewsKpiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="srModalTitle">Reviews</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="srModalCount">0</span>
                    </div>
                    <small class="text-muted" id="srModalSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="srModalSearch" class="form-control form-control-sm mb-3" placeholder="Filter reviews..." oninput="filterStoreRevRows()">
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Customer</th>
                                <th>Category &amp; Offering</th>
                                <th>Rating</th>
                                <th>Review</th>
                                <th>Reply</th>
                            </tr>
                        </thead>
                        <tbody id="srModalBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const srBuckets = @json($kpiPopupsData);
    let activeSrRows = [];

    function escSr(v) {
        return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function openStoreRevKpi(key, title, sub) {
        activeSrRows = Array.isArray(srBuckets[key]) ? srBuckets[key] : [];
        document.getElementById('srModalTitle').textContent = title;
        document.getElementById('srModalSub').textContent = sub || '';
        document.getElementById('srModalSearch').value = '';
        renderStoreRevRows(activeSrRows);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('storeReviewsKpiModal')).show();
    }

    function filterStoreRevRows() {
        const t = (document.getElementById('srModalSearch').value || '').trim().toLowerCase();
        if (!t) return renderStoreRevRows(activeSrRows);
        renderStoreRevRows(activeSrRows.filter(r => `${r.user_name} ${r.item_title} ${r.review_text} ${r.review_type}`.toLowerCase().includes(t)));
    }

    function renderStoreRevRows(rows) {
        document.getElementById('srModalCount').textContent = rows.length;
        const tbody = document.getElementById('srModalBody');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No matching reviews found.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td class="ps-3"><div class="fw-bold">${escSr(r.user_name)}</div><small class="text-muted">${escSr(r.date)}</small></td>
                <td><span class="badge bg-light text-dark border">${escSr(r.review_type)}</span><div class="small fw-semibold mt-1">${escSr(r.item_title)}</div></td>
                <td><span class="badge bg-warning-subtle text-warning-emphasis">${escSr(r.rating)} ★</span></td>
                <td style="max-width:340px;">${escSr(r.review_text || 'Star rating only')}</td>
                <td>${r.seller_reply ? '<span class="badge bg-success-subtle text-success">Replied</span>' : '<span class="badge bg-warning-subtle text-warning-emphasis">Awaiting</span>'}</td>
            </tr>
        `).join('');
    }
</script>
@endsection
