@extends('seller.layouts.seller')

@section('title', ($seller?->businessDetail?->business_name ?: ($user->name . "'s Store")) . ' - Store Preview')

@section('content')
@php
    $biz = $seller?->businessDetail;
    $storeName = $biz?->business_name ?: ($user->name . "'s Store");
    $storeCity = $biz?->city ?: ($user->city ?: 'Location not set');
    $storeState = $biz?->state ?: ($user->state ?: '');
    $storeLocation = trim($storeCity . ($storeState ? ', ' . $storeState : ''), ', ');
    $storeCategory = $biz?->business_category ?: ($seller?->account_type ?: 'Educational Storefront');
    $storeBio = $biz?->business_description ?: 'Welcome to our official store on Digital Class Educational World.';
    $sellerCode = $seller?->seller_code ?: '';
    $rawLogo = trim((string) ($biz?->logo ?? ''));
    $storeLogo = ($rawLogo !== '' && !str_contains($rawLogo, 'camera_placeholder'))
        ? (str_starts_with($rawLogo, 'http') ? $rawLogo : '/' . ltrim($rawLogo, '/'))
        : (!empty($user->avatar) ? $user->avatar_url : null);
@endphp

<div class="container-fluid px-0">

    <!-- Top Store Preview Header Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('seller.dashboard') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
                </a>
                <span class="badge bg-info-subtle text-info rounded-pill px-3 py-2 fw-bold">
                    <i class="fa-solid fa-eye me-1"></i> Live Store Preview
                </span>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if($seller)
                    <a href="{{ route('instructor.profile', ['slug' => \Illuminate\Support\Str::slug($storeName) . '-' . $seller->id]) }}" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-chalkboard-user me-1"></i> Public Instructor Profile
                    </a>
                @endif
                @if(!empty($storePublicUrl))
                    <a href="{{ $storePublicUrl }}" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-globe me-1"></i> Public Business Page
                    </a>
                @endif
                <a href="{{ route('seller.profile') }}" class="btn btn-dark btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-pen me-1"></i> Edit Store Profile
                </a>
            </div>
        </div>
    </div>

    <!-- Store Hero Banner Card -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
        <div class="p-4 text-white" style="background: linear-gradient(135deg, #0b1424 0%, #1e3a8a 100%);">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
                <div class="d-flex align-items-center gap-3.5">
                    @if($storeLogo)
                        <img src="{{ $storeLogo }}" alt="{{ $storeName }}" class="rounded-4 border border-2 border-warning shadow-sm object-fit-cover flex-shrink-0" style="width: 82px; height: 82px;">
                    @else
                        <div class="d-flex align-items-center justify-content-center rounded-4 flex-shrink-0 shadow-sm" style="width: 82px; height: 82px; background: #0b1424; color: #f59e0b; border: 2px solid #eab308; font-weight: 800; font-size: 1.75rem;">
                            {{ strtoupper(substr($storeName, 0, 2)) }}
                        </div>
                    @endif
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <span class="badge bg-warning text-dark fw-bold">{{ $storeCategory }}</span>
                            @if($sellerCode)
                                <span class="badge bg-white bg-opacity-10 text-white font-monospace">{{ $sellerCode }}</span>
                            @endif
                            <span class="badge {{ $seller?->isVerified() ? 'bg-success' : 'bg-secondary' }}">
                                {{ $seller?->verification_status ?: 'Verified' }}
                            </span>
                        </div>
                        <h2 class="fw-bold mb-1">{{ $storeName }}</h2>
                        <div class="small text-white-50 d-flex flex-wrap gap-3">
                            <span><i class="fa-solid fa-location-dot text-warning me-1"></i>{{ $storeLocation }}</span>
                            <span><i class="fa-solid fa-star text-warning me-1"></i>{{ $reviews->count() > 0 ? number_format($avgRating, 1) . ' (' . $reviews->count() . ' reviews)' : 'New Store' }}</span>
                            <span><i class="fa-solid fa-user-graduate text-info me-1"></i>{{ number_format($learnersCount) }} Learners</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body bg-white p-4">
            <div class="row g-4 align-items-start">
                <div class="col-lg-8">
                    <h6 class="fw-bold text-dark mb-2">About This Store</h6>
                    <p class="text-secondary small mb-0" style="line-height: 1.7;">{{ $storeBio }}</p>
                </div>
                <div class="col-lg-4">
                    <div class="p-3 bg-light rounded-3 border small d-flex flex-column gap-2">
                        <div class="d-flex justify-content-between"><span class="text-muted">Owner:</span><strong class="text-dark">{{ $user->name }}</strong></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">Email:</span><strong class="text-dark">{{ $biz?->business_email ?: $user->email }}</strong></div>
                        <div class="d-flex justify-content-between"><span class="text-muted">Phone:</span><strong class="text-dark">{{ $biz?->business_phone ?: ($user->phone ?: '-') }}</strong></div>
                        @if(!empty($biz?->website))
                            <div class="d-flex justify-content-between"><span class="text-muted">Website:</span><a href="{{ $biz->website }}" target="_blank" class="fw-semibold text-primary text-truncate" style="max-width: 180px;">{{ $biz->website }}</a></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Store Catalog Stats Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <a href="{{ route('seller.courses.index') }}" class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 d-block text-decoration-none">
                <div class="text-muted small fw-semibold">Courses</div>
                <h3 class="fw-bold text-dark mb-0 mt-1">{{ $courses->count() }}</h3>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="{{ route('seller.services.index') }}" class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 d-block text-decoration-none">
                <div class="text-muted small fw-semibold">Services</div>
                <h3 class="fw-bold text-dark mb-0 mt-1">{{ $services->count() }}</h3>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="{{ route('seller.products.index') }}" class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 d-block text-decoration-none">
                <div class="text-muted small fw-semibold">Products</div>
                <h3 class="fw-bold text-dark mb-0 mt-1">{{ $products->count() }}</h3>
            </a>
        </div>
        <div class="col-md-3 col-6">
            <a href="{{ route('seller.listings.index') }}" class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 d-block text-decoration-none">
                <div class="text-muted small fw-semibold">Business Listings</div>
                <h3 class="fw-bold text-dark mb-0 mt-1">{{ $listings->count() }}</h3>
            </a>
        </div>
    </div>

    <!-- Store Courses Section -->
    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="fw-bold text-dark mb-0"><i class="fa-solid fa-graduation-cap text-primary me-2"></i>Courses ({{ $courses->count() }})</h5>
            <a href="{{ route('seller.courses.create') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">+ Add Course</a>
        </div>
        @if($courses->isEmpty())
            <div class="text-center py-4 bg-light rounded-3 text-muted small">
                No courses published in your store yet. Click <strong>+ Add Course</strong> to add your first course.
            </div>
        @else
            <div class="row g-3">
                @foreach($courses as $c)
                    <div class="col-md-4">
                        <div class="border rounded-4 p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-primary-subtle text-primary">{{ $c->category }}</span>
                                    <span class="badge {{ strtolower($c->status) === 'approved' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}">{{ ucfirst($c->status) }}</span>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">{{ $c->title }}</h6>
                                <small class="text-muted d-block mb-2">{{ $c->level }} &bull; {{ $c->contents_count ?? 0 }} lectures</small>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <strong class="text-dark">{{ ($c->is_free ?? false) || (float) $c->price <= 0 ? 'Free' : '₹' . number_format((float) ($c->discount_price ?: $c->price)) }}</strong>
                                <a href="{{ route('seller.courses.index') }}" class="small fw-semibold text-primary text-decoration-none">Manage &rarr;</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Store Services, Products & Listings Summary -->
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-handshake-angle text-info me-2"></i>Services ({{ $services->count() }})</h6>
                    <a href="{{ route('seller.services.create') }}" class="small fw-semibold text-primary text-decoration-none">+ Add</a>
                </div>
                @forelse($services as $sv)
                    <div class="border-bottom py-2 small d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold text-dark text-truncate">{{ $sv->title }}</span>
                        <span class="fw-bold text-nowrap">₹{{ number_format((float) $sv->price) }}</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No services listed yet.</p>
                @endforelse
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-box-open text-success me-2"></i>Products ({{ $products->count() }})</h6>
                    <a href="{{ route('seller.products.create') }}" class="small fw-semibold text-primary text-decoration-none">+ Add</a>
                </div>
                @forelse($products as $pr)
                    <div class="border-bottom py-2 small d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold text-dark text-truncate">{{ $pr->title }}</span>
                        <span class="fw-bold text-nowrap">₹{{ number_format((float) $pr->price) }}</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No products listed yet.</p>
                @endforelse
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0"><i class="fa-solid fa-building text-warning me-2"></i>Business Listings ({{ $listings->count() }})</h6>
                    <a href="{{ route('seller.listings.create') }}" class="small fw-semibold text-primary text-decoration-none">+ Add</a>
                </div>
                @forelse($listings as $bl)
                    <div class="border-bottom py-2 small d-flex justify-content-between align-items-center gap-2">
                        <span class="fw-semibold text-dark text-truncate">{{ $bl->business_name }}</span>
                        <span class="badge bg-light text-dark border">{{ ucfirst($bl->status ?? 'pending') }}</span>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No business listings published yet.</p>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection
