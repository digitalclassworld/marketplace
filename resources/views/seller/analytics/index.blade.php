@extends('seller.layouts.seller')

@section('title', 'Analytics - Seller Dashboard')

@section('styles')
<style>
    .an-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.25rem 1.4rem;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        height: 100%;
    }
    .an-kpi-card:hover,
    .an-kpi-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        border-color: #93c5fd;
        outline: none;
    }
    .an-kpi-icon {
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
            <h2 class="fw-bold text-dark mb-1" style="font-size: 1.6rem;">Store Analytics</h2>
            <p class="text-muted small mb-0">Real-time revenue growth, category distribution, promotion ROI, and customer engagement metrics.</p>
        </div>
        <form method="GET" action="{{ route('seller.analytics.index') }}" class="d-flex gap-2">
            <select name="range" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="7days" {{ $range === '7days' ? 'selected' : '' }}>Last 7 Days</option>
                <option value="30days" {{ $range === '30days' ? 'selected' : '' }}>Last 30 Days</option>
                <option value="90days" {{ $range === '90days' ? 'selected' : '' }}>Last 90 Days</option>
                <option value="all" {{ $range === 'all' ? 'selected' : '' }}>All Time</option>
            </select>
        </form>
    </div>

    <!-- 4 Clickable KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="an-kpi-card" role="button" tabindex="0" onclick="openAnalyticsKpi('revenue', 'Revenue Breakdown', 'Orders generating revenue in the selected date window')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Gross Revenue</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">₹{{ number_format($kpis['revenue']) }}</h3>
                        <small class="text-success fw-semibold">Net ₹{{ number_format($kpis['net_revenue']) }}</small>
                    </div>
                    <div class="an-kpi-icon" style="background: #dcfce7; color: #16a34a;"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="an-kpi-card" role="button" tabindex="0" onclick="openAnalyticsKpi('orders', 'Top Performing Offerings', 'Highest converting courses, services, products & listings')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Orders</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['orders']) }}</h3>
                        <small class="text-muted">{{ $kpis['inquiries'] }} active inquiry chats</small>
                    </div>
                    <div class="an-kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-solid fa-cart-shopping"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="an-kpi-card" role="button" tabindex="0" onclick="openAnalyticsKpi('promotions', 'Promotional Reach & Clicks', 'Active & past campaign views, clicks, and revenue generated')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Promo Views &amp; Clicks</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['promo_views']) }}</h3>
                        <small class="text-muted">{{ number_format($kpis['promo_clicks']) }} total clicks</small>
                    </div>
                    <div class="an-kpi-icon" style="background: #f5f3ff; color: #7c3aed;"><i class="fa-solid fa-bullhorn"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="an-kpi-card" role="button" tabindex="0" onclick="openAnalyticsKpi('reviews', 'Store Reputation & Ratings', 'Customer rating feedback impacting marketplace conversion')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Store Rating</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['avg_rating'], 1) }} <span class="text-warning fs-5">★</span></h3>
                        <small class="text-muted">{{ $kpis['reviews_count'] }} verified reviews</small>
                    </div>
                    <div class="an-kpi-icon" style="background: #fef3c7; color: #d97706;"><i class="fa-solid fa-chart-line"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <h6 class="fw-bold text-dark mb-3">Revenue &amp; Orders Trend (Last 6 Months)</h6>
                <div style="height: 290px;">
                    <canvas id="analyticsRevenueChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <h6 class="fw-bold text-dark mb-3">Revenue by Segment</h6>
                <div style="height: 220px;" class="d-flex align-items-center justify-content-center">
                    <canvas id="analyticsCategoryChart"></canvas>
                </div>
                <div class="mt-3 pt-2 border-top small">
                    @foreach($categoryTotals as $catName => $catVal)
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">{{ $catName }}</span>
                            <strong class="text-dark">₹{{ number_format($catVal) }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Top Offerings Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0">Top Performing Offerings</h6>
            <span class="badge bg-light text-dark border">{{ $topOfferings->count() }} items</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size: 0.86rem;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Title</th>
                        <th>Category</th>
                        <th>Orders</th>
                        <th class="text-end pe-3">Revenue Generated</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topOfferings->take(10) as $off)
                        <tr>
                            <td class="ps-3 fw-bold text-dark">{{ $off['title'] }}</td>
                            <td><span class="badge bg-primary-subtle text-primary rounded-pill">{{ $off['type'] }}</span></td>
                            <td>{{ $off['orders'] }}</td>
                            <td class="text-end pe-3 fw-bold text-success">₹{{ number_format($off['revenue'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-4 text-muted">No sales data recorded in this period yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- KPI Popup Modal -->
<div class="modal fade" id="analyticsKpiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="anModalTitle">Analytics Details</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="anModalCount">0</span>
                    </div>
                    <small class="text-muted" id="anModalSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="anModalSearch" class="form-control form-control-sm mb-3" placeholder="Filter records..." oninput="filterAnalyticsRows()">
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Ref / Metric</th>
                                <th>Item</th>
                                <th>Volume / Customer</th>
                                <th>Amount / Summary</th>
                                <th>Status / Date</th>
                            </tr>
                        </thead>
                        <tbody id="anModalBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const anBuckets = @json($kpiPopupsData);
    let activeAnRows = [];

    function escAn(v) {
        return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function openAnalyticsKpi(key, title, sub) {
        activeAnRows = Array.isArray(anBuckets[key]) ? anBuckets[key] : [];
        document.getElementById('anModalTitle').textContent = title;
        document.getElementById('anModalSub').textContent = sub || '';
        document.getElementById('anModalSearch').value = '';
        renderAnRows(activeAnRows);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('analyticsKpiModal')).show();
    }

    function filterAnalyticsRows() {
        const t = (document.getElementById('anModalSearch').value || '').trim().toLowerCase();
        if (!t) return renderAnRows(activeAnRows);
        renderAnRows(activeAnRows.filter(r => `${r.col1} ${r.col2} ${r.col3} ${r.col4} ${r.col5}`.toLowerCase().includes(t)));
    }

    function renderAnRows(rows) {
        document.getElementById('anModalCount').textContent = rows.length;
        const tbody = document.getElementById('anModalBody');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No records available in this window.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td class="ps-3 fw-bold font-monospace">${escAn(r.col1)}</td>
                <td class="fw-semibold">${escAn(r.col2)}</td>
                <td>${escAn(r.col3)}</td>
                <td class="fw-bold text-success">${escAn(r.col4)}</td>
                <td><span class="badge bg-light text-dark border">${escAn(r.col5)}</span></td>
            </tr>
        `).join('');
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Chart === 'undefined') return;
        const revCtx = document.getElementById('analyticsRevenueChart');
        if (revCtx) {
            new Chart(revCtx, {
                type: 'bar',
                data: {
                    labels: @json($chartMonths),
                    datasets: [{
                        label: 'Revenue (₹)',
                        data: @json($chartRevenues),
                        backgroundColor: 'rgba(0, 102, 255, 0.85)',
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
        const catCtx = document.getElementById('analyticsCategoryChart');
        if (catCtx) {
            new Chart(catCtx, {
                type: 'doughnut',
                data: {
                    labels: @json(array_keys($categoryTotals)),
                    datasets: [{
                        data: @json(array_values($categoryTotals)),
                        backgroundColor: ['#0066ff', '#06b6d4', '#10b981', '#8b5cf6']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    });
</script>
@endsection
