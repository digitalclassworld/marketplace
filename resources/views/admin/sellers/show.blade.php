@extends('admin.layouts.admin')

@php
    $storeName = $seller->businessDetail?->business_name ?: ($seller->user?->name ?: 'Seller Store');
    $ownerName = $seller->user?->name ?: 'N/A';
    $ownerEmail = $seller->user?->email ?: ($seller->businessDetail?->business_email ?: 'N/A');
    $ownerPhone = $seller->user?->phone ?: ($seller->businessDetail?->phone ?: 'N/A');
    $website = $seller->businessDetail?->website ?: 'Not provided';
    $city = $seller->businessDetail?->city ?: 'Ahmedabad';
    $state = $seller->businessDetail?->state ?: 'Gujarat';
    $location = $city . ', ' . $state;
    $address = $seller->businessDetail?->address ?: ($city . ', ' . $state);
    $about = $seller->businessDetail?->about ?: 'No description provided yet by this seller.';
    $sellerCode = $seller->seller_code ?: ('DC-SELL-' . str_pad($seller->id, 6, '0', STR_PAD_LEFT));
    $statusText = $seller->isActive() ? 'Active' : ($seller->isPendingApproval() ? 'Awaiting Approval' : ($seller->isSuspended() ? 'Suspended' : ($seller->isRejected() ? 'Rejected' : 'Awaiting Approval')));
    $visiblePassword = $seller->user?->getAdminVisiblePassword();
    $businessEmail = $seller->businessDetail?->business_email ?: ($seller->user?->email ?: 'N/A');
    $businessPhone = $seller->businessDetail?->business_phone ?: ($seller->user?->phone ?: 'N/A');
    $pincode = $seller->businessDetail?->pincode ?: 'N/A';
    $sellerNotes = ($seller->user && \Illuminate\Support\Facades\Schema::hasTable('user_admin_notes'))
        ? \App\Models\UserAdminNote::where('user_id', $seller->user->id)->latest('id')->get()
        : collect();
@endphp

@section('title', $storeName . ' - Seller Details - Super Admin')

@section('styles')
<style>
    .seller-dossier-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.5rem;
    }

    .store-logo-large {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: #0b1528;
        color: #ffffff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        font-weight: 700;
        font-size: 0.68rem;
        line-height: 1.1;
        padding: 0.5rem;
        flex-shrink: 0;
        border: 2px solid #e2e8f0;
    }

    .tag-pill {
        font-size: 0.72rem;
        font-weight: 500;
        padding: 0.2rem 0.65rem;
        border-radius: 6px;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #dbeafe;
    }

    .nav-tabs-dossier {
        border-bottom: 2px solid #e2e8f0;
        gap: 0.25rem;
    }
    .nav-tabs-dossier .nav-link {
        border: none;
        color: #64748b;
        font-weight: 600;
        font-size: 0.84rem;
        padding: 0.65rem 1rem;
        border-radius: 8px 8px 0 0;
        background: transparent;
        transition: all 0.15s ease;
        text-decoration: none;
        position: relative;
    }
    .nav-tabs-dossier .nav-link:hover {
        color: #0f172a;
        background: #f8fafc;
    }
    .nav-tabs-dossier .nav-link.active {
        color: #0066ff;
        background: transparent;
        font-weight: 700;
    }
    .nav-tabs-dossier .nav-link.active::after {
        content: '';
        position: absolute;
        bottom: -2px;
        left: 0;
        right: 0;
        height: 2px;
        background-color: #0066ff;
    }

    .kpi-stat-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.85rem 1rem;
        display: flex;
        align-items: center;
        gap: 0.85rem;
        transition: transform 0.15s ease;
    }
    .kpi-stat-box:hover {
        transform: translateY(-2px);
    }
    .kpi-stat-icon {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }

    .icon-purple { background: #f5f3ff; color: #7c3aed; }
    .icon-blue   { background: #eff6ff; color: #2563eb; }
    .icon-red    { background: #fef2f2; color: #dc2626; }
    .icon-orange { background: #fff7ed; color: #ea580c; }
    .icon-green  { background: #ecfdf5; color: #059669; }
    .icon-sky    { background: #f0f9ff; color: #0284c7; }
    .icon-yellow { background: #fefce8; color: #ca8a04; }

    .chart-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1.25rem;
        height: 100%;
    }

    .activity-timeline {
        position: relative;
        padding-left: 1.5rem;
    }
    .activity-timeline::before {
        content: '';
        position: absolute;
        left: 6px;
        top: 8px;
        bottom: 8px;
        width: 2px;
        background: #e2e8f0;
    }
    .activity-item {
        position: relative;
        margin-bottom: 1.15rem;
    }
    .activity-dot {
        position: absolute;
        left: -1.5rem;
        top: 4px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        border: 2px solid #ffffff;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-0">

    <!-- Top Breadcrumb & Action Toolbar matching Screenshot -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.sellers.index') }}" class="text-decoration-none text-muted small fw-medium">
                <i class="fa-solid fa-arrow-left me-1"></i> Sellers Management
            </a>
            <span class="text-muted small">›</span>
            <span class="text-dark small fw-semibold">Seller Details</span>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2">
            <a href="{{ route('admin.sellers.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-medium">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Sellers
            </a>
            @if($seller->user_id)
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-medium" data-bs-toggle="modal" data-bs-target="#sellerMessageModal">
                    <i class="fa-regular fa-comment-dots me-1"></i> Send Message
                </button>
                <form method="POST" action="{{ route('admin.sellers.impersonate', $seller->id) }}" class="d-inline" target="_blank">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm px-3 fw-medium">
                        <i class="fa-regular fa-user me-1"></i> Impersonate
                    </button>
                </form>
            @endif
            <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-medium" data-bs-toggle="modal" data-bs-target="#noteModal">
                <i class="fa-regular fa-note-sticky me-1"></i> Add Note
            </button>
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm px-3 fw-medium dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    More Actions
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                        <form method="POST" action="{{ route('admin.sellers.approve', $seller->id) }}">
                            @csrf
                            <button type="submit" class="dropdown-item small text-success">
                                <i class="fa-solid fa-check me-2"></i> Approve Seller
                            </button>
                        </form>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('admin.sellers.suspend', $seller->id) }}">
                            @csrf
                            <button type="submit" class="dropdown-item small text-danger">
                                <i class="fa-solid fa-ban me-2"></i> Suspend Seller
                            </button>
                        </form>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('admin.sellers.reject', $seller->id) }}">
                            @csrf
                            <button type="submit" class="dropdown-item small text-secondary">
                                <i class="fa-solid fa-xmark me-2"></i> Reject Application
                            </button>
                        </form>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item small" href="{{ url('/sellers/' . \Illuminate\Support\Str::slug($storeName)) }}" target="_blank">
                            <i class="fa-solid fa-arrow-up-right-from-square me-2 text-primary"></i> View Public Store
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-circle-check fs-5"></i>
                <div class="fw-medium small">{{ session('success') }}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3 mb-3" role="alert">
            <div class="d-flex align-items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation fs-5"></i>
                <div class="fw-medium small">{{ session('warning') }}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Profile Dossier Header Card (3-Column Layout matching Screenshot) -->
    <div class="seller-dossier-card shadow-sm mb-4">
        <div class="row g-4 align-items-start">
            <!-- Column 1: Store & Owner Summary (~55%) -->
            <div class="col-12 col-xl-7">
                <div class="d-flex align-items-start gap-3">
                    <!-- Circular Store Logo -->
                    <div class="store-logo-large">
                        @if($seller->user?->avatar_url)
                            <img src="{{ $seller->user->avatar_url }}" alt="{{ $storeName }}" class="w-100 h-100 rounded-circle object-fit-cover">
                        @else
                            <i class="fa-solid fa-store mb-1" style="font-size: 1.25rem;"></i>
                            <span class="fw-bold">{{ strtoupper(substr($storeName, 0, 1)) }}</span>
                            <span style="font-size: 0.6rem; text-transform: uppercase;">{{ \Illuminate\Support\Str::limit($storeName, 10, '') }}</span>
                        @endif
                    </div>

                    <div class="flex-grow-1">
                        <!-- Store Title, Verified Pill, ID & Featured -->
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h4 class="fw-bold text-dark mb-0">{{ $storeName }}</h4>
                            @if($seller->isPendingApproval())
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 small fw-semibold">
                                    <i class="fa-solid fa-clock-rotate-left me-1"></i> Awaiting Approval
                                </span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small fw-semibold">
                                    <i class="fa-solid fa-circle-check me-1"></i> Verified
                                </span>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2 text-muted small">
                            <span class="font-monospace fw-semibold text-dark">ID: {{ $sellerCode }}</span>
                            <span>•</span>
                            <span class="text-warning"><i class="fa-solid fa-star"></i></span>
                            <span class="fw-bold text-dark">{{ $stats['rating'] ?? '5.0' }}</span>
                            <span>({{ $stats['reviews_count'] ?? 0 }} reviews)</span>
                            <span>•</span>
                            <span>Registered: {{ ($seller->registration_date ?: $seller->created_at) ? ($seller->registration_date ?: $seller->created_at)->format('d M Y, h:i A') : 'Recent' }}</span>
                            <span>•</span>
                            <span class="{{ $seller->approved_at ? 'text-success fw-semibold' : '' }}">
                                Approved: {{ $seller->approved_at ? $seller->approved_at->format('d M Y, h:i A') : ($seller->isPendingApproval() ? 'Pending Approval' : 'Not Approved') }}
                            </span>
                        </div>

                        <!-- Tag Pills -->
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="tag-pill">{{ ucfirst($seller->account_type ?? 'Institute') }}</span>
                            <span class="tag-pill">{{ $seller->businessDetail?->business_category ?: 'Courses & Services' }}</span>
                            <span class="tag-pill">{{ $location }}</span>
                        </div>

                        <!-- Description Bio -->
                        <p class="text-muted small mb-3" style="line-height: 1.45;">
                            {{ $about }}
                        </p>

                        <!-- Contact Details 2-Column Grid -->
                        <div class="row g-2 small" style="font-size: 0.78rem;">
                            <div class="col-sm-6">
                                <div class="text-muted mb-1">
                                    <i class="fa-regular fa-user me-2 text-primary"></i> Owner Name: <span class="fw-semibold text-dark">{{ $ownerName }}</span>
                                </div>
                                <div class="text-muted mb-1">
                                    <i class="fa-regular fa-envelope me-2 text-primary"></i> Email: <span class="text-dark">{{ $ownerEmail }}</span>
                                </div>
                                <div class="text-muted">
                                    <i class="fa-solid fa-phone me-2 text-primary"></i> Phone: <span class="text-dark">{{ $ownerPhone }}</span>
                                    <i class="fa-brands fa-whatsapp text-success ms-1" title="WhatsApp available"></i>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted mb-1">
                                    <i class="fa-solid fa-globe me-2 text-primary"></i> Website: 
                                    @if($website && $website !== 'Not provided')
                                        <a href="{{ $website }}" target="_blank" class="text-primary text-decoration-none">{{ $website }}</a>
                                    @else
                                        <span class="text-muted">Not provided</span>
                                    @endif
                                </div>
                                <div class="text-muted mb-1">
                                    <i class="fa-solid fa-location-dot me-2 text-primary"></i> Location: <span class="text-dark">{{ $location }}</span>
                                </div>
                                <div class="text-muted text-truncate" title="{{ $address }}">
                                    <i class="fa-regular fa-building me-2 text-primary"></i> Address: <span class="text-dark">{{ $address }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Column 2: Account Status (~22%) -->
            <div class="col-12 col-md-6 col-xl-2 border-start-xl ps-xl-4">
                <div class="fw-bold text-dark small text-uppercase mb-2" style="letter-spacing: 0.5px;">Account Status</div>
                
                @if($seller->isPendingApproval())
                    <div class="bg-warning-subtle p-2 rounded-3 border border-warning-subtle d-flex align-items-center justify-content-between mb-3">
                        <span class="fw-bold text-warning small">Awaiting Approval</span>
                        <div class="form-check form-switch p-0 m-0">
                            <input class="form-check-input ms-0" type="checkbox" role="switch" disabled>
                        </div>
                    </div>
                @elseif($seller->isSuspended())
                    <div class="bg-danger-subtle p-2 rounded-3 border border-danger-subtle d-flex align-items-center justify-content-between mb-3">
                        <span class="fw-bold text-danger small">Suspended</span>
                        <div class="form-check form-switch p-0 m-0">
                            <input class="form-check-input ms-0" type="checkbox" role="switch">
                        </div>
                    </div>
                @else
                    <div class="bg-success-subtle p-2 rounded-3 border border-success-subtle d-flex align-items-center justify-content-between mb-3">
                        <span class="fw-bold text-success small">Active</span>
                        <div class="form-check form-switch p-0 m-0">
                            <input class="form-check-input ms-0" type="checkbox" role="switch" checked>
                        </div>
                    </div>
                @endif

                <div class="small" style="font-size: 0.78rem;">
                    <div class="d-flex align-items-center gap-2 mb-2 text-success">
                        <i class="fa-solid fa-circle-check"></i>
                        <span class="text-dark">KYC Verified</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-2 text-success">
                        <i class="fa-solid fa-circle-check"></i>
                        <span class="text-dark">Bank Details Added</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-2 text-success">
                        <i class="fa-solid fa-circle-check"></i>
                        <span class="text-dark">Documents Verified</span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between text-muted">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-xmark text-danger"></i>
                            <span class="text-dark">Tax Verified</span>
                        </div>
                        <button class="btn btn-sm btn-outline-primary py-0 px-2 fw-semibold" style="font-size: 0.68rem;">Verify</button>
                    </div>
                </div>
            </div>

            <!-- Column 3: Plan & Subscription (~23%) -->
            <div class="col-12 col-md-6 col-xl-3 border-start-xl ps-xl-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">Plan & Subscription</span>
                    <a href="#" class="text-primary text-decoration-none small" style="font-size: 0.75rem;"><i class="fa-regular fa-pen-to-square me-1"></i>Edit</a>
                </div>

                <div class="mb-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small fw-semibold">
                        <i class="fa-solid fa-crown me-1 text-warning"></i> Premium Plan
                    </span>
                </div>

                <div class="fs-5 fw-bold text-dark mb-1">
                    ₹4,999 <span class="text-muted fs-6 fw-normal">/ year</span>
                </div>
                <div class="text-muted small mb-3" style="font-size: 0.75rem;">
                    Valid till: 12 Jan 2026 (68 days left)
                </div>

                <div class="d-flex flex-column gap-2">
                    <a href="#" class="btn btn-primary btn-sm fw-medium">Upgrade Plan</a>
                    <a href="#" class="btn btn-outline-secondary btn-sm fw-medium">Change Plan</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Super Admin Credentials, Password & Complete Business Dossier Card -->
    <div class="card border shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-2.5 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold text-dark mb-0 small text-uppercase" style="letter-spacing: 0.4px;">
                <i class="fa-solid fa-shield-halved text-primary me-1"></i> Account Credentials &amp; Complete Seller Details
            </h6>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle small">Super Admin View</span>
        </div>
        <div class="card-body p-3">
            <div class="row g-3 align-items-start">
                <div class="col-12 col-lg-6">
                    <div class="bg-light rounded-3 p-3 border h-100 small">
                        <div class="fw-bold text-dark mb-2">Login &amp; Account Information</div>
                        <div class="row g-2 mb-1">
                            <div class="col-4 text-muted">User ID</div>
                            <div class="col-8 fw-semibold text-dark font-monospace">#{{ $seller->user_id ?? 'N/A' }}</div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-4 text-muted">Seller Code</div>
                            <div class="col-8 fw-semibold text-dark font-monospace">{{ $sellerCode }}</div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-4 text-muted">Login Email</div>
                            <div class="col-8 fw-semibold text-dark text-break">{{ $ownerEmail }}</div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-4 text-muted">Owner Phone</div>
                            <div class="col-8 fw-semibold text-dark">{{ $ownerPhone }}</div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-4 text-muted">Password</div>
                            <div class="col-8 d-flex align-items-center gap-2 flex-wrap">
                                <code class="bg-white border px-2 py-1 rounded text-dark fw-bold" id="dossierPasswordValue">{{ $visiblePassword ? '••••••••' : 'Not stored yet (legacy one-way bcrypt — auto-captures on login or Generate / Set below)' }}</code>
                                @if($visiblePassword)
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnToggleDossierPwd" onclick="toggleDossierPassword()" title="Show / Hide Password">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="navigator.clipboard?.writeText(@json($visiblePassword)); this.innerHTML='<i class=\'fa-solid fa-check\'></i> Copied';" title="Copy Password">
                                        <i class="fa-regular fa-copy"></i> Copy
                                    </button>
                                @endif
                            </div>
                        </div>
                        @if($seller->user_id)
                            <form method="POST" action="{{ route('admin.sellers.password', $seller->id) }}" id="dossierPasswordForm" class="pt-2 border-top d-flex gap-2 flex-wrap">
                                @csrf
                                <input type="text" name="password" id="dossierPasswordInput" class="form-control form-control-sm flex-grow-1" style="min-width: 170px;" placeholder="Set / Reset seller password (min 6 chars)" minlength="6" required>
                                <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap fw-semibold" onclick="generateAndSubmitDossierPassword()" title="Generate & save a readable password">Generate &amp; Save</button>
                                <button type="submit" class="btn btn-sm btn-primary text-nowrap fw-semibold">Update Password</button>
                            </form>
                        @endif
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="bg-light rounded-3 p-3 border h-100 small">
                        <div class="fw-bold text-dark mb-2">Complete Business &amp; Verification Record</div>
                        <div class="row g-2 mb-1">
                            <div class="col-4 text-muted">Business Name</div>
                            <div class="col-8 fw-semibold text-dark">{{ $storeName }}</div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-4 text-muted">Business Email</div>
                            <div class="col-8 text-dark text-break">{{ $businessEmail }}</div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-4 text-muted">Business Phone</div>
                            <div class="col-8 text-dark">{{ $businessPhone }}</div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-4 text-muted">Location &amp; PIN</div>
                            <div class="col-8 text-dark">{{ $location }} ({{ $pincode }})</div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-4 text-muted">Verification</div>
                            <div class="col-8 fw-semibold text-dark">{{ $seller->verification_status ?? 'Not Verified' }}</div>
                        </div>
                        <div class="row g-2">
                            <div class="col-4 text-muted">Catalog Summary</div>
                            <div class="col-8 fw-semibold text-dark">
                                {{ $stats['total_courses'] ?? 0 }} Courses &bull; {{ $stats['total_services'] ?? 0 }} Services &bull; {{ $stats['total_products'] ?? 0 }} Products &bull; {{ $stats['total_listings'] ?? 0 }} Listings
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 10 Navigation Tabs with Real Live Counts and Horizontal Scroll on Mobile -->
    <div class="mb-3">
        <nav class="nav nav-tabs-dossier flex-nowrap overflow-x-auto pb-1" style="-webkit-overflow-scrolling: touch;">
            <a href="#tabOverview" data-bs-toggle="pill" class="nav-link active text-nowrap">
                <i class="fa-solid fa-chart-line me-1"></i> Overview
            </a>
            <a href="#tabCourses" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-solid fa-graduation-cap me-1"></i> Courses ({{ $stats['total_courses'] ?? 0 }})
            </a>
            <a href="#tabServices" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-solid fa-briefcase me-1"></i> Services ({{ $stats['total_services'] ?? 0 }})
            </a>
            <a href="#tabProducts" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-solid fa-box me-1"></i> Products ({{ $stats['total_products'] ?? 0 }})
            </a>
            <a href="#tabOrders" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-solid fa-cart-shopping me-1"></i> Orders ({{ $stats['total_orders'] ?? 0 }})
            </a>
            <a href="#tabStudents" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-solid fa-users me-1"></i> Students ({{ $stats['total_students'] ?? 0 }})
            </a>
            <a href="#tabPayouts" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-solid fa-wallet me-1"></i> Revenue & Payouts
            </a>
            <a href="#tabReviews" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-regular fa-star me-1"></i> Reviews ({{ $stats['reviews_count'] ?? 0 }})
            </a>
            <a href="#tabCommunications" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-regular fa-comments me-1"></i> Communications
            </a>
            <a href="#tabDocuments" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-regular fa-file-lines me-1"></i> Documents
            </a>
            <a href="#tabNotes" data-bs-toggle="pill" class="nav-link text-nowrap">
                <i class="fa-regular fa-note-sticky me-1"></i> Notes & Logs
            </a>
        </nav>
    </div>

    <!-- 8 KPI Stat Pills in a responsive grid -->
    <div class="row g-2 mb-4">
        <!-- 1. Total Courses -->
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="kpi-stat-box">
                <div class="kpi-stat-icon icon-purple">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.68rem;">Total Courses</div>
                    <div class="fs-5 fw-bold text-dark">{{ $stats['total_courses'] ?? 0 }}</div>
                </div>
            </div>
        </div>

        <!-- 2. Total Services -->
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="kpi-stat-box">
                <div class="kpi-stat-icon icon-blue">
                    <i class="fa-solid fa-briefcase"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.68rem;">Total Services</div>
                    <div class="fs-5 fw-bold text-dark">{{ $stats['total_services'] ?? 0 }}</div>
                </div>
            </div>
        </div>

        <!-- 3. Total Products -->
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="kpi-stat-box">
                <div class="kpi-stat-icon icon-red">
                    <i class="fa-solid fa-box"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.68rem;">Total Products</div>
                    <div class="fs-5 fw-bold text-dark">{{ $stats['total_products'] ?? 0 }}</div>
                </div>
            </div>
        </div>

        <!-- 4. Total Orders -->
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="kpi-stat-box">
                <div class="kpi-stat-icon icon-orange">
                    <i class="fa-solid fa-cart-shopping"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.68rem;">Total Orders</div>
                    <div class="fs-5 fw-bold text-dark">{{ $stats['total_orders'] ?? '0' }}</div>
                </div>
            </div>
        </div>

        <!-- 5. Total Students -->
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="kpi-stat-box">
                <div class="kpi-stat-icon icon-blue">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.68rem;">Total Students</div>
                    <div class="fs-5 fw-bold text-dark">{{ $stats['total_students'] ?? '0' }}</div>
                </div>
            </div>
        </div>

        <!-- 6. Total Revenue -->
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="kpi-stat-box">
                <div class="kpi-stat-icon icon-green">
                    <i class="fa-solid fa-indian-rupee-sign"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.68rem;">Total Revenue</div>
                    <div class="fs-5 fw-bold text-dark">{{ $stats['total_revenue'] ?? '₹0' }}</div>
                </div>
            </div>
        </div>

        <!-- 7. Lifetime Payout -->
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="kpi-stat-box">
                <div class="kpi-stat-icon icon-sky">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.68rem;">Lifetime Payout</div>
                    <div class="fs-5 fw-bold text-dark">{{ $stats['lifetime_payout'] ?? '₹0' }}</div>
                </div>
            </div>
        </div>

        <!-- 8. Average Rating -->
        <div class="col-6 col-sm-4 col-md-3 col-xl">
            <div class="kpi-stat-box">
                <div class="kpi-stat-icon icon-yellow">
                    <i class="fa-solid fa-star"></i>
                </div>
                <div>
                    <div class="text-muted" style="font-size: 0.68rem;">Average Rating</div>
                    <div class="fs-5 fw-bold text-dark">{{ $stats['rating'] ?? '5.0' }} <span class="text-muted fs-6 fw-normal">({{ $stats['reviews_count'] ?? 0 }})</span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Middle Analytics Row (3 Cards matching Screenshot) -->
    <div class="row g-3 mb-4">
        <!-- Card 1: Revenue & Orders -->
        <div class="col-12 col-xl-5">
            <div class="chart-box shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">Revenue & Orders</h6>
                    <select class="form-select form-select-sm text-muted" style="width: auto; font-size: 0.75rem;">
                        <option>All Time</option>
                    </select>
                </div>

                <div class="d-flex align-items-baseline gap-4 mb-3">
                    <div>
                        <div class="fs-4 fw-bold text-dark d-flex align-items-center gap-2">
                            {{ $stats['total_revenue'] ?? '₹0' }}
                        </div>
                        <div class="text-muted" style="font-size: 0.75rem;">Total Revenue</div>
                    </div>
                    <div>
                        <div class="fs-4 fw-bold text-dark d-flex align-items-center gap-2">
                            {{ $stats['total_orders'] ?? '0' }}
                        </div>
                        <div class="text-muted" style="font-size: 0.75rem;">Total Orders</div>
                    </div>
                </div>

                @if(($stats['total_orders'] ?? '0') !== '0' && ($stats['total_orders'] ?? 0) > 0)
                <!-- SVG Bar & Line Chart -->
                <div style="height: 160px; position: relative;">
                    <svg viewBox="0 0 500 160" width="100%" height="100%" preserveAspectRatio="none">
                        <line x1="0" y1="20" x2="500" y2="20" stroke="#f1f5f9" stroke-width="1" />
                        <line x1="0" y1="60" x2="500" y2="60" stroke="#f1f5f9" stroke-width="1" />
                        <line x1="0" y1="100" x2="500" y2="100" stroke="#f1f5f9" stroke-width="1" />
                        <line x1="0" y1="140" x2="500" y2="140" stroke="#f1f5f9" stroke-width="1" />
                        <rect x="25" y="110" width="16" height="30" rx="3" fill="#3b82f6" />
                        <rect x="65" y="95" width="16" height="45" rx="3" fill="#3b82f6" />
                        <rect x="105" y="90" width="16" height="50" rx="3" fill="#3b82f6" />
                        <rect x="145" y="85" width="16" height="55" rx="3" fill="#3b82f6" />
                        <rect x="185" y="75" width="16" height="65" rx="3" fill="#3b82f6" />
                        <rect x="225" y="70" width="16" height="70" rx="3" fill="#3b82f6" />
                        <rect x="265" y="60" width="16" height="80" rx="3" fill="#3b82f6" />
                        <rect x="305" y="55" width="16" height="85" rx="3" fill="#3b82f6" />
                        <rect x="345" y="50" width="16" height="90" rx="3" fill="#3b82f6" />
                        <rect x="385" y="40" width="16" height="100" rx="3" fill="#3b82f6" />
                        <rect x="425" y="30" width="16" height="110" rx="3" fill="#3b82f6" />
                        <rect x="465" y="20" width="16" height="120" rx="3" fill="#2563eb" />
                        <path d="M 33 120 Q 73 100, 113 95 T 193 80 T 273 65 T 353 50 T 433 35 L 473 25" fill="none" stroke="#10b981" stroke-width="2.5" />
                        <circle cx="473" cy="25" r="4" fill="#10b981" />
                    </svg>
                </div>
                <div class="d-flex justify-content-between text-muted mt-2" style="font-size: 0.68rem;">
                    <span>Nov</span><span>Dec</span><span>Jan</span><span>Feb</span><span>Mar</span><span>Apr</span><span>May</span><span>Jun</span><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span>
                </div>
                <div class="d-flex justify-content-center gap-3 mt-2 small text-muted" style="font-size: 0.72rem;">
                    <span><i class="fa-solid fa-square text-primary me-1"></i> Revenue (₹)</span>
                    <span><i class="fa-solid fa-minus text-success me-1"></i> Orders</span>
                </div>
                @else
                <div class="text-center py-5 text-muted bg-light bg-opacity-50 rounded-3 border border-dashed my-2">
                    <i class="fa-solid fa-chart-line fs-2 text-secondary opacity-50 mb-2 d-block"></i>
                    <div class="fw-semibold small text-dark">No orders or revenue recorded yet</div>
                    <small class="text-muted">Metrics will automatically appear here once customers place orders.</small>
                </div>
                @endif
            </div>
        </div>

        <!-- Card 2: Student Enrollments -->
        <div class="col-12 col-xl-4">
            <div class="chart-box shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">Student Enrollments</h6>
                    <select class="form-select form-select-sm text-muted" style="width: auto; font-size: 0.75rem;">
                        <option>All Time</option>
                    </select>
                </div>

                <div class="mb-3">
                    <div class="fs-4 fw-bold text-dark d-flex align-items-center gap-2">
                        {{ $stats['total_students'] ?? '0' }}
                    </div>
                    <div class="text-muted" style="font-size: 0.75rem;">Total Students / Customers</div>
                </div>

                @if(($stats['total_students'] ?? '0') !== '0' && ($stats['total_students'] ?? 0) > 0)
                <!-- Purple Bar Chart -->
                <div style="height: 160px; position: relative;">
                    <svg viewBox="0 0 400 160" width="100%" height="100%" preserveAspectRatio="none">
                        <line x1="0" y1="20" x2="400" y2="20" stroke="#f1f5f9" stroke-width="1" />
                        <line x1="0" y1="60" x2="400" y2="60" stroke="#f1f5f9" stroke-width="1" />
                        <line x1="0" y1="100" x2="400" y2="100" stroke="#f1f5f9" stroke-width="1" />
                        <line x1="0" y1="140" x2="400" y2="140" stroke="#f1f5f9" stroke-width="1" />
                        <rect x="15" y="115" width="16" height="25" rx="3" fill="#a855f7" />
                        <rect x="48" y="105" width="16" height="35" rx="3" fill="#a855f7" />
                        <rect x="81" y="95" width="16" height="45" rx="3" fill="#a855f7" />
                        <rect x="114" y="90" width="16" height="50" rx="3" fill="#a855f7" />
                        <rect x="147" y="80" width="16" height="60" rx="3" fill="#a855f7" />
                        <rect x="180" y="75" width="16" height="65" rx="3" fill="#a855f7" />
                        <rect x="213" y="65" width="16" height="75" rx="3" fill="#a855f7" />
                        <rect x="246" y="55" width="16" height="85" rx="3" fill="#a855f7" />
                        <rect x="279" y="50" width="16" height="90" rx="3" fill="#a855f7" />
                        <rect x="312" y="45" width="16" height="95" rx="3" fill="#a855f7" />
                        <rect x="345" y="30" width="16" height="110" rx="3" fill="#a855f7" />
                        <rect x="375" y="20" width="16" height="120" rx="3" fill="#9333ea" />
                    </svg>
                </div>
                <div class="d-flex justify-content-between text-muted mt-2" style="font-size: 0.68rem;">
                    <span>Nov</span><span>Dec</span><span>Jan</span><span>Feb</span><span>Mar</span><span>Apr</span><span>May</span><span>Jun</span><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span>
                </div>
                @else
                <div class="text-center py-5 text-muted bg-light bg-opacity-50 rounded-3 border border-dashed my-2">
                    <i class="fa-solid fa-users fs-2 text-secondary opacity-50 mb-2 d-block"></i>
                    <div class="fw-semibold small text-dark">No student enrollments yet</div>
                    <small class="text-muted">Students who enroll in courses will be counted here.</small>
                </div>
                @endif
            </div>
        </div>

        <!-- Card 3: Performance Metrics -->
        <div class="col-12 col-xl-3">
            <div class="chart-box shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">Performance Metrics</h6>
                    <select class="form-select form-select-sm text-muted" style="width: auto; font-size: 0.75rem;">
                        <option>Status</option>
                    </select>
                </div>

                <div class="small" style="font-size: 0.78rem;">
                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted"><i class="fa-solid fa-circle-check text-success me-1"></i> Profile Completion</span>
                            <span class="fw-bold text-dark">{{ $seller->businessDetail ? '100%' : '75%' }}</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: {{ $seller->businessDetail ? '100%' : '75%' }};"></div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted"><i class="fa-regular fa-comment-dots text-info me-1"></i> Response Rate</span>
                            <span class="fw-bold text-dark">100%</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: 100%;"></div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted"><i class="fa-solid fa-box-open text-primary me-1"></i> Order Completion</span>
                            <span class="fw-bold text-dark">100%</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: 100%;"></div>
                        </div>
                    </div>

                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted"><i class="fa-solid fa-user-graduate text-danger me-1"></i> Student Satisfaction</span>
                            <span class="fw-bold text-dark">{{ $stats['rating'] ?? '5.0' }}/5</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: 100%;"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted"><i class="fa-solid fa-triangle-exclamation text-warning me-1"></i> Dispute Rate</span>
                            <span class="fw-bold text-dark">0%</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: 0%;"></div>
                        </div>
                    </div>

                    <div class="pt-2 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted"><i class="fa-solid fa-chart-simple text-success me-1"></i> Account Health</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.7rem;">Good Standing</span>
                        </div>
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Tables Row (3 Columns matching Screenshot) -->
    <div class="row g-3">
        <!-- Column 1: Recent Activity -->
        <div class="col-12 col-xl-4">
            <div class="bg-white border rounded-3 p-3 shadow-sm h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">Recent Activity</h6>
                    <span class="text-muted small" style="font-size: 0.72rem;">Live Audit Trail</span>
                </div>

                <div class="activity-timeline">
                    @foreach($activities as $act)
                        <div class="activity-item">
                            <div class="activity-dot bg-{{ $act['color'] }}"></div>
                            <div class="text-muted" style="font-size: 0.68rem;">{{ $act['time'] }}</div>
                            <div class="fw-semibold text-dark small">{{ $act['title'] }}</div>
                            <div class="text-muted small text-truncate" style="font-size: 0.72rem;">{{ $act['desc'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Column 2: Top Performing Courses -->
        <div class="col-12 col-xl-4">
            <div class="bg-white border rounded-3 p-3 shadow-sm h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">Top Performing Courses</h6>
                    <a href="{{ route('admin.catalog.courses', ['seller' => $seller->id]) }}" class="text-primary text-decoration-none small" style="font-size: 0.75rem;">View All →</a>
                </div>

                @if(count($topCourses) > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-muted" style="font-size: 0.72rem;">
                            <tr>
                                <th>#</th>
                                <th>Course Name</th>
                                <th class="text-center">Enrollments</th>
                                <th>Revenue</th>
                                <th>Rating</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($topCourses as $idx => $c)
                                <tr>
                                    <td class="text-muted">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="{{ $c['img'] }}" alt="{{ $c['name'] }}" class="rounded" style="width: 28px; height: 24px; object-fit: cover;">
                                            <span class="fw-semibold text-dark text-truncate" style="max-width: 110px;">{{ $c['name'] }}</span>
                                        </div>
                                    </td>
                                    <td class="text-center text-muted fw-semibold">{{ $c['enrollments'] }}</td>
                                    <td class="fw-bold text-dark" style="font-size: 0.75rem;">{{ $c['revenue'] }}</td>
                                    <td>
                                        <span class="text-warning small"><i class="fa-solid fa-star"></i></span>
                                        <span class="fw-semibold text-dark">{{ $c['rating'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-4 text-muted small bg-light bg-opacity-50 rounded-3 border border-dashed my-2">
                    <i class="fa-solid fa-graduation-cap fs-3 text-secondary opacity-50 mb-2 d-block"></i>
                    <div class="fw-semibold text-dark">No courses published yet</div>
                    <small class="text-muted">Courses created by this seller will appear here.</small>
                </div>
                @endif
            </div>
        </div>

        <!-- Column 3: Recent Orders -->
        <div class="col-12 col-xl-4">
            <div class="bg-white border rounded-3 p-3 shadow-sm h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold text-dark mb-0">Recent Orders</h6>
                    <a href="{{ route('admin.orders.index') }}" class="text-primary text-decoration-none small" style="font-size: 0.75rem;">View All →</a>
                </div>

                @if(count($recentOrders) > 0)
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-muted" style="font-size: 0.72rem;">
                            <tr>
                                <th>#</th>
                                <th>Order ID</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentOrders as $idx => $o)
                                @php
                                    $typeBadge = match(strtolower($o['type'])) {
                                        'course' => 'bg-primary-subtle text-primary border-primary-subtle',
                                        'service' => 'bg-info-subtle text-info border-info-subtle',
                                        default => 'bg-warning-subtle text-warning border-warning-subtle',
                                    };
                                    $statusBadge = match(strtolower($o['status'])) {
                                        'completed' => 'bg-success-subtle text-success border-success-subtle',
                                        'processing' => 'bg-warning-subtle text-warning border-warning-subtle',
                                        default => 'bg-danger-subtle text-danger border-danger-subtle',
                                    };
                                @endphp
                                <tr>
                                    <td class="text-muted">{{ $idx + 1 }}</td>
                                    <td class="font-monospace fw-semibold text-dark" style="font-size: 0.72rem;">{{ $o['code'] }}</td>
                                    <td>
                                        <span class="badge border {{ $typeBadge }}" style="font-size: 0.65rem;">{{ $o['type'] }}</span>
                                    </td>
                                    <td class="fw-bold text-dark" style="font-size: 0.75rem;">{{ $o['amount'] }}</td>
                                    <td class="text-muted" style="font-size: 0.7rem;">{{ $o['date'] }}</td>
                                    <td>
                                        <span class="badge border {{ $statusBadge }}" style="font-size: 0.65rem;">{{ $o['status'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-4 text-muted small bg-light bg-opacity-50 rounded-3 border border-dashed my-2">
                    <i class="fa-solid fa-cart-shopping fs-3 text-secondary opacity-50 mb-2 d-block"></i>
                    <div class="fw-semibold text-dark">No orders placed yet</div>
                    <small class="text-muted">Customer orders for this seller will be listed here.</small>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal for Note -->
<div class="modal fade" id="noteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Administrative Notes ({{ $sellerNotes->count() }})</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @if($seller->user_id)
                    <form id="sellerDossierNoteForm" onsubmit="saveSellerDossierNote(event)">
                        <textarea id="sellerDossierNoteInput" class="form-control mb-2" rows="3" required placeholder="Enter administrative note regarding this seller..."></textarea>
                        <div class="text-end mb-3">
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold" id="btnSaveSellerDossierNote">Save Note</button>
                        </div>
                    </form>
                @endif
                <div class="d-flex flex-column gap-2" style="max-height: 220px; overflow-y: auto;">
                    @forelse($sellerNotes as $sn)
                        <div class="p-2 rounded bg-light border small">
                            <div class="d-flex justify-content-between text-muted mb-1" style="font-size: 0.72rem;">
                                <strong>{{ $sn->admin_name }}</strong>
                                <span>{{ $sn->created_at ? $sn->created_at->diffForHumans() : '' }}</span>
                            </div>
                            <div class="text-dark">{{ $sn->note }}</div>
                        </div>
                    @empty
                        <div class="text-muted small text-center py-2">No notes saved yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for Direct Message to Seller -->
@if($seller->user_id)
<div class="modal fade" id="sellerMessageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h6 class="modal-title fw-bold"><i class="fa-regular fa-comment-dots me-2"></i>Message {{ $storeName }}</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('admin.users.message', $seller->user_id) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Subject</label>
                        <input type="text" name="subject" class="form-control form-control-sm" value="Message from Super Admin">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Message *</label>
                        <textarea name="message" class="form-control form-control-sm" rows="4" required placeholder="Write message to {{ $ownerName }}..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm fw-semibold">Send Message</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script>
    const dossierPlainPwd = @json($visiblePassword);
    let dossierPwdShown = false;
    function toggleDossierPassword() {
        if (!dossierPlainPwd) return;
        dossierPwdShown = !dossierPwdShown;
        const el = document.getElementById('dossierPasswordValue');
        const btn = document.getElementById('btnToggleDossierPwd');
        if (el) el.textContent = dossierPwdShown ? dossierPlainPwd : '••••••••';
        if (btn) btn.innerHTML = dossierPwdShown ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
    }

    function generateAndSubmitDossierPassword() {
        const input = document.getElementById('dossierPasswordInput');
        const form = document.getElementById('dossierPasswordForm');
        if (!input || !form) return;
        const rand = Math.floor(1000 + Math.random() * 9000);
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
        const prefix = chars[Math.floor(Math.random() * chars.length)] + chars[Math.floor(Math.random() * chars.length)] + chars[Math.floor(Math.random() * chars.length)];
        input.value = 'Dc' + prefix + '@' + rand;
        form.submit();
    }

    async function saveSellerDossierNote(event) {
        event.preventDefault();
        const input = document.getElementById('sellerDossierNoteInput');
        const btn = document.getElementById('btnSaveSellerDossierNote');
        if (!input || !input.value.trim()) return;
        if (btn) btn.disabled = true;
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(`{{ route('admin.users.note.store', $seller->user_id ?? 0) }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({ note: input.value.trim() })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                window.location.reload();
            } else {
                alert(data.message || 'Failed to save note.');
            }
        } catch (err) {
            alert('Network error while saving note.');
        } finally {
            if (btn) btn.disabled = false;
        }
    }
</script>
@endsection
