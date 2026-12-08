@extends('customer.layouts.customer')

@section('title', 'Saved Businesses - Customer Dashboard')

@section('content')
<div class="py-4 bg-light" style="min-height: calc(100vh - 200px);">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1"><i class="fa-regular fa-bookmark text-primary me-2"></i> Saved Businesses &amp; Institutes</h3>
                <p class="text-muted small mb-0">Institutes, academies, and coaching centers you bookmarked for quick comparison and inquiry.</p>
            </div>
            <a href="{{ route('businesses') }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                <i class="fa-solid fa-compass me-1"></i> Explore Businesses
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4">
                <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- 3 Clickable KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100" role="button" tabindex="0" onclick="openSavedBizPopup('Saved Businesses Directory')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}" style="cursor: pointer;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Saved Businesses</div>
                            <h3 class="fw-bold text-dark mb-0 mt-1">{{ $kpis['total_saved'] }}</h3>
                            <small class="text-muted">Click to view list</small>
                        </div>
                        <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:44px;height:44px;"><i class="fa-solid fa-bookmark"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100" role="button" tabindex="0" onclick="openSavedBizPopup('Locations Represented')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}" style="cursor: pointer;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Cities Represented</div>
                            <h3 class="fw-bold text-dark mb-0 mt-1">{{ $kpis['cities_count'] }}</h3>
                            <small class="text-muted">Click to inspect</small>
                        </div>
                        <div class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:44px;height:44px;"><i class="fa-solid fa-location-dot"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 h-100" role="button" tabindex="0" onclick="openSavedBizPopup('Business Categories')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}" style="cursor: pointer;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small fw-semibold">Categories</div>
                            <h3 class="fw-bold text-dark mb-0 mt-1">{{ $kpis['categories'] }}</h3>
                            <small class="text-muted">Click to inspect</small>
                        </div>
                        <div class="rounded-3 bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width:44px;height:44px;"><i class="fa-solid fa-layer-group"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            @forelse($savedBusinesses as $biz)
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 p-3 h-100 bg-white d-flex flex-column">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <img src="{{ $biz->logo ?: 'https://ui-avatars.com/api/?name=' . urlencode($biz->business_name) . '&background=0066ff&color=fff' }}"
                                 alt="{{ $biz->business_name }}"
                                 class="rounded-3 border flex-shrink-0"
                                 style="width: 56px; height: 56px; object-fit: cover;"
                                 onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($biz->business_name) }}&background=0066ff&color=fff';">
                            <div class="min-w-0">
                                <h6 class="fw-bold text-dark mb-0 text-truncate">{{ $biz->business_name }}</h6>
                                <span class="badge bg-primary-subtle text-primary rounded-pill small">{{ $biz->category }}</span>
                                <div class="text-muted small mt-1"><i class="fa-solid fa-location-dot text-danger me-1"></i>{{ $biz->city }}</div>
                            </div>
                        </div>
                        <div class="mt-auto pt-2 border-top d-flex gap-2 justify-content-between align-items-center">
                            <a href="{{ $biz->url }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold flex-grow-1">View Profile</a>
                            <form method="POST" action="{{ route('customer.saved-businesses.remove', $biz->id ?? $biz->listing_id ?? 0) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-2.5" title="Remove">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white text-muted">
                        <i class="fa-regular fa-bookmark fs-1 opacity-50 mb-2"></i>
                        <h6 class="fw-bold text-dark">No saved businesses yet</h6>
                        <p class="small mb-3">Click the heart / save button on any coaching institute or business profile to shortlist it here.</p>
                        <div>
                            <a href="{{ route('businesses') }}" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">Browse Businesses</a>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Saved Businesses KPI Modal -->
<div class="modal fade" id="savedBizKpiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold mb-0" id="sbTitle">Saved Businesses</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Business</th>
                                <th>Category</th>
                                <th>City</th>
                                <th>Saved On</th>
                                <th class="text-end pe-3">Profile</th>
                            </tr>
                        </thead>
                        <tbody id="sbBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const savedBizRows = @json($kpiPopupsData['all'] ?? []);
    function escSb(v) { return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    function openSavedBizPopup(title) {
        document.getElementById('sbTitle').textContent = title;
        const tbody = document.getElementById('sbBody');
        tbody.innerHTML = savedBizRows.length
            ? savedBizRows.map(b => `<tr><td class="ps-3 fw-bold">${escSb(b.business_name)}</td><td>${escSb(b.category)}</td><td>${escSb(b.city)}</td><td class="small text-muted">${escSb(b.saved_at)}</td><td class="text-end pe-3"><a href="${escSb(b.url)}" class="btn btn-outline-primary btn-sm rounded-pill px-3">Open</a></td></tr>`).join('')
            : '<tr><td colspan="5" class="text-center py-4 text-muted">No saved businesses yet.</td></tr>';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('savedBizKpiModal')).show();
    }
</script>
@endsection
