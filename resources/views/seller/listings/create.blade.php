@extends('seller.layouts.seller')

@section('title', 'Add Business Listing - Digital Class Seller')

@section('styles')
<style>
    .display-heading {
        font-family: var(--dc-font-heading);
        font-weight: 700;
        letter-spacing: -0.025em;
    }

    /* Step Navigation Header */
    .wizard-steps-container {
        display: flex;
        align-items: center;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 0.65rem 0.85rem;
        margin-bottom: 1.5rem;
        overflow-x: auto;
        white-space: nowrap;
        gap: 0.5rem;
    }
    .wizard-step-item {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.5rem 0.85rem;
        border-radius: 10px;
        color: #1e293b;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
        flex-shrink: 0;
    }
    .wizard-step-item:hover {
        background-color: #f1f5f9;
    }
    .wizard-step-item.active {
        background-color: #eff6ff;
        color: #0066ff;
        font-weight: 700;
    }
    .wizard-step-item.completed {
        color: #0f766e;
    }
    .wizard-step-num {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        font-weight: 800;
        color: #0f172a;
        flex-shrink: 0;
    }
    .wizard-step-item.active .wizard-step-num {
        background: #0066ff;
        color: #ffffff;
        box-shadow: 0 2px 4px rgba(0, 102, 255, 0.25);
    }
    .wizard-step-item.completed .wizard-step-num {
        background: #10b981;
        color: #ffffff;
    }
    .wizard-step-title {
        font-size: 0.925rem;
        font-weight: 700;
        line-height: 1.25;
        color: #0f172a;
        display: block;
    }
    .wizard-step-item.active .wizard-step-title {
        color: #0066ff;
    }
    .wizard-step-item.completed .wizard-step-title {
        color: #0f766e;
    }
    .wizard-step-sub {
        font-size: 0.775rem;
        color: #475569;
        display: block;
        font-weight: 500;
        line-height: 1.2;
    }
    .wizard-step-item.active .wizard-step-sub {
        color: #0284c7;
        font-weight: 600;
    }
    .wizard-step-item.completed .wizard-step-sub {
        color: #059669;
    }

    /* Option Selection Cards (Step 1) */
    .type-select-card {
        border: 2px solid #e2e8f0;
        border-radius: 14px;
        padding: 1rem 1.25rem;
        cursor: pointer;
        transition: all 0.2s ease;
        background: #ffffff;
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 0.85rem;
    }
    .type-select-card:hover {
        border-color: #cbd5e1;
        background: #f8fafc;
    }
    .type-select-card.selected {
        border-color: #0066ff;
        background: #f0f7ff;
    }
    .type-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    /* Pricing Plan Cards (Step 6) */
    .pricing-plan-card {
        border: 2px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.5rem 1.25rem;
        background: #ffffff;
        position: relative;
        transition: all 0.2s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        cursor: pointer;
    }
    .pricing-plan-card:hover {
        border-color: #cbd5e1;
    }
    .pricing-plan-card.selected {
        border-color: #7c3aed;
        background: #faf5ff;
        box-shadow: 0 10px 28px -6px rgba(124, 58, 237, 0.22);
    }

    .pricing-plan-card .btn-plan-action {
        width: 100%;
        font-weight: 700;
        font-size: 0.85rem;
        padding: 0.55rem 1rem;
        border-radius: 10px;
        transition: all 0.2s ease;
        border: 1.5px solid #7c3aed !important;
        background-color: transparent !important;
        color: #7c3aed !important;
    }
    .pricing-plan-card .btn-plan-action:hover {
        background-color: #f3e8ff !important;
        color: #6d28d9 !important;
    }
    .pricing-plan-card.selected .btn-plan-action {
        background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%) !important;
        color: #ffffff !important;
        border-color: #6d28d9 !important;
        box-shadow: 0 4px 14px rgba(109, 40, 217, 0.3);
    }
    .pricing-plan-card.selected .btn-plan-action:hover {
        background: linear-gradient(135deg, #6d28d9 0%, #5b21b6 100%) !important;
        color: #ffffff !important;
    }

    .plan-feature-list {
        list-style: none;
        padding: 0;
        margin: 0 0 1.25rem 0;
        flex-grow: 1;
    }
    .plan-feature-item {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        font-size: 0.84rem;
        color: #334155;
        font-weight: 500;
        margin-bottom: 0.65rem;
        line-height: 1.4;
    }
    .plan-feature-check {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        background: #f5f3ff;
        color: #7c3aed;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.65rem;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .font-mono-code {
        font-family: var(--dc-font-mono) !important;
        font-weight: 700;
        letter-spacing: 0.02em;
    }

    /* Right-Side Live Preview Panel (Visible across all 7 steps) */
    .sticky-preview-panel {
        position: sticky;
        top: 82px;
        z-index: 10;
        max-height: calc(100vh - 96px);
        overflow-y: auto;
        scrollbar-width: thin;
        padding-bottom: 0.5rem;
    }
    .side-preview-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 12px 30px -8px rgba(15, 23, 42, 0.1);
        transition: max-width 0.25s ease, margin 0.25s ease, border-radius 0.25s ease;
    }
    .side-preview-card.mobile-mode {
        max-width: min(340px, 100%);
        margin-inline: auto;
        border: 3px solid #0f172a;
        border-radius: 24px;
        box-shadow: 0 18px 36px -12px rgba(15, 23, 42, 0.24);
    }
    .step7-preview-card {
        transition: max-width 0.25s ease, margin 0.25s ease, border-radius 0.25s ease, box-shadow 0.25s ease;
    }
    .step7-preview-card.mobile-mode {
        max-width: min(375px, 100%);
        margin-inline: auto;
        border: 3px solid #0f172a !important;
        border-radius: 26px !important;
        box-shadow: 0 18px 38px -12px rgba(15, 23, 42, 0.25) !important;
    }
    .step7-preview-card.mobile-mode .step7-header-row {
        flex-direction: column !important;
        align-items: flex-start !important;
    }
    .step7-preview-card.mobile-mode .step7-action-row {
        width: 100%;
    }
    .step7-preview-card.mobile-mode .step7-action-row .btn {
        flex: 1 1 auto;
        font-size: 0.75rem;
        padding-inline: 0.5rem !important;
    }
    .step7-preview-card.mobile-mode .nav-pills {
        flex-wrap: nowrap;
        overflow-x: auto;
        padding-bottom: 4px;
    }
    .side-preview-banner {
        min-height: 112px;
        background: linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.78)), url('https://images.unsplash.com/photo-1531482615713-2afd69097998?w=800') center/cover;
        padding: 0.9rem 1rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        color: #ffffff;
        position: relative;
    }
    .side-preview-logo-box {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #eff6ff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }
    .side-preview-section-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.75rem 0.9rem;
    }
    @media (max-width: 991.98px) {
        .sticky-preview-panel {
            position: static;
            max-height: none;
            overflow-y: visible;
        }
    }
    @media (max-width: 767.98px) {
        .wizard-step-content > .card {
            padding: 1.15rem !important;
        }
        .wizard-steps-container {
            padding: 0.5rem;
            gap: 0.35rem;
        }
        .wizard-step-item {
            padding: 0.45rem 0.65rem;
        }
        .wizard-step-title {
            font-size: 0.84rem;
        }
        .wizard-step-sub {
            font-size: 0.7rem;
        }
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-0">

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="display-heading fw-bold text-dark mb-0" style="font-size: 1.5rem;">
                Add Business Listing
            </h2>
            <p class="text-muted small mb-0">List your business and showcase it to thousands of potential customers</p>
        </div>
        <a href="{{ route('seller.listings.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill fw-semibold px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Listings
        </a>
    </div>

    <!-- Multi-Step Stepper Navigation (1 to 7) -->
    <div class="wizard-steps-container">
        <div class="wizard-step-item active" id="step-nav-1" onclick="goToStep(1)">
            <div class="wizard-step-num">1</div>
            <div>
                <span class="wizard-step-title">Choose Listing Type</span>
                <span class="wizard-step-sub">Select type of listing</span>
            </div>
            <i class="fa-solid fa-chevron-right ms-1" style="font-size: 0.75rem; color: #94a3b8;"></i>
        </div>

        <div class="wizard-step-item" id="step-nav-2" onclick="goToStep(2)">
            <div class="wizard-step-num">2</div>
            <div>
                <span class="wizard-step-title">Basic Information</span>
                <span class="wizard-step-sub">Business basic details</span>
            </div>
            <i class="fa-solid fa-chevron-right ms-1" style="font-size: 0.75rem; color: #94a3b8;"></i>
        </div>

        <div class="wizard-step-item" id="step-nav-3" onclick="goToStep(3)">
            <div class="wizard-step-num">3</div>
            <div>
                <span class="wizard-step-title">Business Details</span>
                <span class="wizard-step-sub">Complete information</span>
            </div>
            <i class="fa-solid fa-chevron-right ms-1" style="font-size: 0.75rem; color: #94a3b8;"></i>
        </div>

        <div class="wizard-step-item" id="step-nav-4" onclick="goToStep(4)">
            <div class="wizard-step-num">4</div>
            <div>
                <span class="wizard-step-title">Media & Gallery</span>
                <span class="wizard-step-sub">Images, logo & videos</span>
            </div>
            <i class="fa-solid fa-chevron-right ms-1" style="font-size: 0.75rem; color: #94a3b8;"></i>
        </div>

        <div class="wizard-step-item" id="step-nav-5" onclick="goToStep(5)">
            <div class="wizard-step-num">5</div>
            <div>
                <span class="wizard-step-title">Contact & Location</span>
                <span class="wizard-step-sub">Contact & address</span>
            </div>
            <i class="fa-solid fa-chevron-right ms-1" style="font-size: 0.75rem; color: #94a3b8;"></i>
        </div>

        <div class="wizard-step-item" id="step-nav-6" onclick="goToStep(6)">
            <div class="wizard-step-num">6</div>
            <div>
                <span class="wizard-step-title">Pricing & Plan</span>
                <span class="wizard-step-sub">Listing plan & add-ons</span>
            </div>
            <i class="fa-solid fa-chevron-right ms-1" style="font-size: 0.75rem; color: #94a3b8;"></i>
        </div>

        <div class="wizard-step-item" id="step-nav-7" onclick="goToStep(7)">
            <div class="wizard-step-num">7</div>
            <div>
                <span class="wizard-step-title">Preview & Submit</span>
                <span class="wizard-step-sub">Submit for admin review</span>
            </div>
        </div>
    </div>

    <!-- Main Wizard Form -->
    <form action="{{ route('seller.listings.store') }}" method="POST" id="listingWizardForm" enctype="multipart/form-data" novalidate>
        @csrf

        <div class="row g-4 align-items-start">
            <div class="col-xl-8 col-lg-7">

        <!-- ================= STEP 1: CHOOSE LISTING TYPE ================= -->
        <div class="wizard-step-content" id="step-content-1">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="mb-4">
                    <h5 class="display-heading fw-bold text-dark mb-1">Listing Type</h5>
                    <p class="text-muted small mb-0">Select the type that best describes your business or enterprise</p>
                </div>

                <input type="hidden" name="listing_type" id="inputListingType" value="Business Profile">

                <!-- 1. Business Profile -->
                <div class="type-select-card selected" onclick="selectType('Business Profile', this)">
                    <input type="radio" name="type_radio" class="form-check-input flex-shrink-0" checked>
                    <div class="type-icon-box" style="background: #e0f2fe; color: #0284c7;">
                        <i class="fa-solid fa-store"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">Business Profile</h6>
                        <small class="text-muted">Showcase your business, services, contact details and get inquiries.</small>
                    </div>
                </div>

                <!-- 2. Service Provider -->
                <div class="type-select-card" onclick="selectType('Service Provider', this)">
                    <input type="radio" name="type_radio" class="form-check-input flex-shrink-0">
                    <div class="type-icon-box" style="background: #fef3c7; color: #d97706;">
                        <i class="fa-solid fa-wrench"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">Service Provider</h6>
                        <small class="text-muted">List your business as a professional service provider.</small>
                    </div>
                </div>

                <!-- 3. Manufacturer / Supplier -->
                <div class="type-select-card" onclick="selectType('Manufacturer / Supplier', this)">
                    <input type="radio" name="type_radio" class="form-check-input flex-shrink-0">
                    <div class="type-icon-box" style="background: #dcfce7; color: #16a34a;">
                        <i class="fa-solid fa-industry"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">Manufacturer / Supplier</h6>
                        <small class="text-muted">Show your manufacturing business and products.</small>
                    </div>
                </div>

                <!-- 4. Institute / Training Center -->
                <div class="type-select-card" onclick="selectType('Institute / Training Center', this)">
                    <input type="radio" name="type_radio" class="form-check-input flex-shrink-0">
                    <div class="type-icon-box" style="background: #ede9fe; color: #7c3aed;">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">Institute / Training Center</h6>
                        <small class="text-muted">List your institute, coaching or training center.</small>
                    </div>
                </div>

                <!-- 5. Other Business -->
                <div class="type-select-card" onclick="selectType('Other Business', this)">
                    <input type="radio" name="type_radio" class="form-check-input flex-shrink-0">
                    <div class="type-icon-box" style="background: #f1f5f9; color: #475569;">
                        <i class="fa-solid fa-building"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">Other Business</h6>
                        <small class="text-muted">Any other type of business.</small>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-primary px-4 fw-semibold" style="background-color: #0066ff;" onclick="goToStep(2)">
                        Continue &rarr;
                    </button>
                </div>
            </div>
        </div>

        <!-- ================= STEP 2: BASIC BUSINESS INFORMATION ================= -->
        <div class="wizard-step-content d-none" id="step-content-2">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="mb-4">
                    <h5 class="display-heading fw-bold text-dark mb-1">Basic Information</h5>
                    <p class="text-muted small mb-0">Add your business basic details</p>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold text-dark small">Business Name <span class="text-danger">*</span></label>
                    <input type="text" name="business_name" id="inputBusinessName" class="form-control" placeholder="e.g. XYZ Classes, Apex Academy & Institute" value="{{ old('business_name', '') }}" required>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold text-dark small mb-0">Short Description <span class="text-danger">*</span></label>
                        <small class="text-muted" id="shortDescCounter">{{ strlen(old('tagline', '')) }}/300</small>
                    </div>
                    <textarea name="tagline" class="form-control" rows="3" maxlength="300" placeholder="Brief summary of your institute or business..." oninput="document.getElementById('shortDescCounter').textContent = this.value.length + '/300'">{{ old('tagline', '') }}</textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Business Category <span class="text-danger">*</span></label>
                        <select name="category" id="inputCategory" class="form-select" required>
                            <option value="" {{ old('category', '') == '' ? 'selected' : '' }}>Select Business Category</option>
                            <option value="Education & Training" {{ old('category', '') == 'Education & Training' ? 'selected' : '' }}>Education & Training</option>
                            <option value="Software & IT Agency" {{ old('category', '') == 'Software & IT Agency' ? 'selected' : '' }}>Software & IT Agency</option>
                            <option value="Design & Media Studio" {{ old('category', '') == 'Design & Media Studio' ? 'selected' : '' }}>Design & Media Studio</option>
                            <option value="Manufacturing & Supply" {{ old('category', '') == 'Manufacturing & Supply' ? 'selected' : '' }}>Manufacturing & Supply</option>
                            <option value="Professional Services" {{ old('category', '') == 'Professional Services' ? 'selected' : '' }}>Professional Services</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Sub Category <span class="text-danger">*</span></label>
                        <select name="sub_category" id="inputSubCategory" class="form-select">
                            <option value="" {{ old('sub_category', '') == '' ? 'selected' : '' }}>Select Sub Category</option>
                            <option value="Computer Training Institute" {{ old('sub_category', '') == 'Computer Training Institute' ? 'selected' : '' }}>Computer Training Institute</option>
                            <option value="Coaching Academy" {{ old('sub_category', '') == 'Coaching Academy' ? 'selected' : '' }}>Coaching Academy</option>
                            <option value="Language School" {{ old('sub_category', '') == 'Language School' ? 'selected' : '' }}>Language School</option>
                            <option value="Vocational Center" {{ old('sub_category', '') == 'Vocational Center' ? 'selected' : '' }}>Vocational Center</option>
                            <option value="Software Agency" {{ old('sub_category', '') == 'Software Agency' ? 'selected' : '' }}>Software Agency</option>
                            <option value="Consulting Firm" {{ old('sub_category', '') == 'Consulting Firm' ? 'selected' : '' }}>Consulting Firm</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Year of Establishment</label>
                        <input type="text" name="established_year" id="inputYear" class="form-control" placeholder="e.g. 2020" value="{{ old('established_year', '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Number of Employees</label>
                        <select name="employees_count" id="inputEmployees" class="form-select">
                            <option value="" {{ old('employees_count', '') == '' ? 'selected' : '' }}>Select Team Size</option>
                            <option value="1 - 5" {{ old('employees_count', '') == '1 - 5' ? 'selected' : '' }}>1 - 5</option>
                            <option value="5 - 10" {{ old('employees_count', '') == '5 - 10' ? 'selected' : '' }}>5 - 10</option>
                            <option value="10 - 25" {{ old('employees_count', '') == '10 - 25' ? 'selected' : '' }}>10 - 25</option>
                            <option value="25 - 50" {{ old('employees_count', '') == '25 - 50' ? 'selected' : '' }}>25 - 50</option>
                            <option value="50+" {{ old('employees_count', '') == '50+' ? 'selected' : '' }}>50+</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary px-4 fw-semibold" onclick="goToStep(1)">&larr; Back</button>
                    <button type="button" class="btn btn-primary px-4 fw-semibold" style="background-color: #0066ff;" onclick="goToStep(3)">Continue &rarr;</button>
                </div>
            </div>
        </div>

        <!-- ================= STEP 3: BUSINESS DETAILS ================= -->
        <div class="wizard-step-content d-none" id="step-content-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="mb-4">
                    <h5 class="display-heading fw-bold text-dark mb-1">Business Details</h5>
                    <p class="text-muted small mb-0">Add complete information about your business</p>
                </div>

                <!-- Sub-tabs -->
                <ul class="nav nav-pills mb-3 border-bottom pb-2 flex-nowrap overflow-auto gap-1" id="step3SubTabs">
                    <li class="nav-item">
                        <button class="nav-link active py-1 px-3 small fw-semibold" type="button" data-step3-tab="overview" onclick="switchStep3Tab('overview', this)">Overview</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link text-secondary py-1 px-3 small fw-semibold" type="button" data-step3-tab="services" onclick="switchStep3Tab('services', this)">
                            Services <span class="badge bg-light text-dark border ms-1 d-none" id="step3ServicesBadge">0</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link text-secondary py-1 px-3 small fw-semibold" type="button" data-step3-tab="highlights" onclick="switchStep3Tab('highlights', this)">
                            Highlights <span class="badge bg-light text-dark border ms-1 d-none" id="step3HighlightsBadge">0</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link text-secondary py-1 px-3 small fw-semibold" type="button" data-step3-tab="awards" onclick="switchStep3Tab('awards', this)">
                            Awards <span class="badge bg-light text-dark border ms-1 d-none" id="step3AwardsBadge">0</span>
                        </button>
                    </li>
                </ul>

                <!-- Tab Pane: Overview -->
                <div id="step3-pane-overview" class="step3-tab-pane mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold text-dark small mb-0">Detailed Description</label>
                        <small class="text-muted" id="descCounter">{{ strlen(old('description', '')) }}/1000</small>
                    </div>

                    <!-- Mini rich text toolbar -->
                    <div class="d-flex gap-1 p-1 bg-light border border-bottom-0 rounded-top" style="font-size: 0.8rem;">
                        <button type="button" class="btn btn-sm btn-white border px-2 py-0 fw-bold" title="Bold" onclick="formatDescription('bold')">B</button>
                        <button type="button" class="btn btn-sm btn-white border px-2 py-0 fst-italic" title="Italic" onclick="formatDescription('italic')">I</button>
                        <button type="button" class="btn btn-sm btn-white border px-2 py-0 text-decoration-underline" title="Highlight" onclick="formatDescription('underline')">U</button>
                        <button type="button" class="btn btn-sm btn-white border px-2 py-0" title="Bullet List" onclick="formatDescription('ul')"><i class="fa-solid fa-list-ul"></i></button>
                        <button type="button" class="btn btn-sm btn-white border px-2 py-0" title="Numbered List" onclick="formatDescription('ol')"><i class="fa-solid fa-list-ol"></i></button>
                    </div>
                    <textarea name="description" id="inputDescription" class="form-control rounded-top-0" rows="5" maxlength="1000" placeholder="Provide complete information about your institute, business services, faculty and offerings..." oninput="document.getElementById('descCounter').textContent = this.value.length + '/1000'">{{ old('description', '') }}</textarea>
                </div>

                <!-- Tab Pane: Services -->
                <div id="step3-pane-services" class="step3-tab-pane mb-4 d-none">
                    <label class="form-label fw-bold text-dark small mb-1">Services Offered</label>
                    <p class="text-muted small mb-2">List the core services, courses, or offerings your business provides.</p>
                    @php
                        $oldServices = array_values(array_filter((array) old('services', []), fn($item) => trim((string) $item) !== ''));
                        if (empty($oldServices)) {
                            $oldServices = [''];
                        }
                    @endphp
                    <div id="servicesContainer" class="d-flex flex-column gap-2">
                        @foreach($oldServices as $serviceValue)
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-primary"><i class="fa-solid fa-briefcase"></i></span>
                            <input type="text" name="services[]" class="form-control" placeholder="e.g. Digital Marketing Training, Software Consulting" value="{{ $serviceValue }}">
                            <button class="btn btn-outline-danger" type="button" onclick="this.parentElement.remove(); syncSidePreview();"><i class="fa-solid fa-trash"></i></button>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2 fw-semibold" onclick="addServiceRow()">
                        <i class="fa-solid fa-plus me-1"></i> Add Another Service
                    </button>
                </div>

                <!-- Tab Pane: Key Features / Highlights -->
                <div id="step3-pane-highlights" class="step3-tab-pane mb-4 d-none">
                    <label class="form-label fw-bold text-dark small mb-1">Key Features / Highlights</label>
                    <p class="text-muted small mb-2">Highlight key strengths customers notice first on your profile.</p>
                    @php
                        $oldFeatures = array_values(array_filter((array) old('features', []), fn($item) => trim((string) $item) !== ''));
                        if (empty($oldFeatures)) {
                            $oldFeatures = [''];
                        }
                    @endphp
                    <div id="highlightsContainer" class="d-flex flex-column gap-2">
                        @foreach($oldFeatures as $featureValue)
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-plus"></i></span>
                            <input type="text" name="features[]" class="form-control" placeholder="e.g. Certified Trainers, Flexible Batch Timings" value="{{ $featureValue }}">
                            <button class="btn btn-outline-danger" type="button" onclick="this.parentElement.remove(); syncSidePreview();"><i class="fa-solid fa-trash"></i></button>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2 fw-semibold" onclick="addHighlightRow()">
                        <i class="fa-solid fa-plus me-1"></i> Add Another Highlight
                    </button>
                </div>

                <!-- Tab Pane: Awards & Certifications -->
                <div id="step3-pane-awards" class="step3-tab-pane mb-4 d-none">
                    <label class="form-label fw-bold text-dark small mb-1">Awards &amp; Certifications</label>
                    <p class="text-muted small mb-2">Add recognitions, accreditations, or certifications earned by your business.</p>
                    @php
                        $oldAwards = array_values(array_filter((array) old('awards', []), fn($item) => trim((string) $item) !== ''));
                        if (empty($oldAwards)) {
                            $oldAwards = [''];
                        }
                    @endphp
                    <div id="awardsContainer" class="d-flex flex-column gap-2">
                        @foreach($oldAwards as $awardValue)
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-warning"><i class="fa-solid fa-award"></i></span>
                            <input type="text" name="awards[]" class="form-control" placeholder="e.g. Best Training Institute Award 2025, ISO 9001 Certified" value="{{ $awardValue }}">
                            <button class="btn btn-outline-danger" type="button" onclick="this.parentElement.remove(); syncSidePreview();"><i class="fa-solid fa-trash"></i></button>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2 fw-semibold" onclick="addAwardRow()">
                        <i class="fa-solid fa-plus me-1"></i> Add Another Award
                    </button>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary px-4 fw-semibold" onclick="goToStep(2)">&larr; Back</button>
                    <button type="button" class="btn btn-primary px-4 fw-semibold" style="background-color: #0066ff;" onclick="goToStep(4)">Continue &rarr;</button>
                </div>
            </div>
        </div>

        <!-- ================= STEP 4: MEDIA & GALLERY ================= -->
        <div class="wizard-step-content d-none" id="step-content-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="mb-4">
                    <h5 class="display-heading fw-bold text-dark mb-1">Media & Gallery</h5>
                    <p class="text-muted small mb-0">Add images, logo, banner and videos</p>
                </div>

                <!-- Business Logo -->
                <div class="mb-4">
                    <label class="form-label fw-bold text-dark small">Business Logo <span class="text-danger">*</span></label>
                    <div class="d-flex align-items-center gap-3">
                        <div id="badgePreviewContainer" class="rounded-3 border d-flex flex-column align-items-center justify-content-center p-2 bg-light flex-shrink-0 position-relative overflow-hidden" style="width: 80px; height: 80px;">
                            <img id="badgePreviewImg" src="" class="w-100 h-100 object-fit-cover rounded-2 d-none" alt="Business Logo">
                            <div id="badgeDefaultPlaceholder" class="text-center">
                                <span class="fw-bold text-primary display-heading fs-4">B</span>
                                <small class="fw-bold text-muted d-block" style="font-size: 0.6rem;">LOGO</small>
                            </div>
                        </div>
                        <div class="p-3 border border-dashed rounded-3 flex-grow-1 text-center bg-light bg-opacity-25" 
                             style="border-style: dashed !important; cursor: pointer; transition: all 0.2s;"
                             onclick="document.getElementById('inputThumbnailFile').click()">
                            <i class="fa-solid fa-cloud-arrow-up text-primary fs-4 mb-1" id="badgeUploadIcon"></i>
                            <div class="fw-bold small text-dark" id="badgeUploadText">Upload Logo</div>
                            <small class="text-muted d-block" id="badgeUploadSubtext">PNG, JPG, WEBP (Max 10MB) &bull; Click to Browse</small>
                            <input type="file" id="inputThumbnailFile" name="logo_file" accept="image/*" class="d-none" onchange="handleThumbnailSelect(this)">
                            <input type="hidden" name="logo" id="inputThumbnailUrl" value="{{ old('logo', '') }}">
                        </div>
                    </div>
                </div>

                <!-- Cover Image / Banner -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold text-dark small mb-0">Cover Image / Banner</label>
                        <button type="button" class="btn btn-sm btn-link text-primary p-0 text-decoration-none fw-semibold" onclick="document.getElementById('inputCoverFile').click()">
                            <i class="fa-solid fa-camera me-1"></i> Change Banner
                        </button>
                    </div>
                    <div id="bannerPreviewBox" class="p-4 rounded-3 text-center text-white mb-3 position-relative overflow-hidden d-flex flex-column justify-content-center align-items-center" 
                         style="background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1531482615713-2afd69097998?w=800') center/cover; min-height: 140px; cursor: pointer;"
                         onclick="document.getElementById('inputCoverFile').click()">
                        <span id="bannerClearBtn" class="badge bg-dark bg-opacity-75 position-absolute top-0 end-0 m-2" style="cursor: pointer;" onclick="event.stopPropagation(); clearBannerImage();" title="Remove custom banner"><i class="fa-solid fa-xmark"></i></span>
                        <h5 class="display-heading fw-bold mb-0 text-white" id="bannerHeadingText">BUSINESS COVER BANNER</h5>
                        <small class="text-white-50" id="bannerSubtext">Cover Banner Preview &bull; Click anywhere to upload</small>
                    </div>
                    <input type="file" id="inputCoverFile" name="cover_file" accept="image/*" class="d-none" onchange="handleCoverSelect(this)">
                    <input type="hidden" name="cover_image" id="inputCoverUrl" value="{{ old('cover_image', '') }}">

                    <!-- Gallery Thumbnails -->
                    <div>
                        <label class="form-label fw-semibold text-secondary small mb-2">Gallery Images (Optional)</label>
                        <div class="d-flex flex-wrap gap-2" id="galleryContainer">
                            <div class="rounded-2 border border-dashed d-flex flex-column align-items-center justify-content-center text-muted bg-light" 
                                 style="width: 70px; height: 50px; cursor: pointer; font-size: 0.65rem;"
                                 onclick="document.getElementById('inputGalleryFiles').click()"
                                 title="Add image to gallery">
                                <i class="fa-solid fa-plus fs-6 text-primary mb-1"></i>
                                <span>Add More</span>
                            </div>
                        </div>
                        <input type="file" id="inputGalleryFiles" name="gallery_files[]" multiple accept="image/*" class="d-none" onchange="handleGallerySelect(this)">
                        <input type="hidden" name="gallery" id="inputGalleryJson" value="[]">
                    </div>
                </div>

                <!-- Intro Video (Optional) -->
                <div class="mb-4">
                    <label class="form-label fw-bold text-dark small">Business Intro Video (Optional)</label>
                    <div class="d-flex align-items-center gap-3">
                        <div id="videoPreviewContainer" class="rounded-3 border overflow-hidden position-relative flex-shrink-0 bg-dark d-flex align-items-center justify-content-center" style="width: 90px; height: 60px;">
                            <video id="videoPreviewPlayer" class="w-100 h-100 object-fit-cover d-none" controls playsinline></video>
                            <div id="videoPreviewPlaceholder" class="text-center text-white">
                                <i class="fa-solid fa-circle-play fs-4 text-primary"></i>
                            </div>
                        </div>
                        <div class="p-3 border border-dashed rounded-3 flex-grow-1 text-center bg-light bg-opacity-25" 
                             style="border-style: dashed !important; cursor: pointer; transition: all 0.2s;"
                             onclick="document.getElementById('inputVideoFile').click()">
                            <i class="fa-solid fa-video text-primary fs-4 mb-1" id="videoUploadIcon"></i>
                            <div class="fw-bold small text-dark" id="videoUploadText">Upload Video</div>
                            <small class="text-muted d-block" id="videoUploadSubtext">MP4, WEBM, MOV (Max 150MB) &bull; Click to Browse</small>
                            <input type="file" id="inputVideoFile" name="video_file" accept="video/mp4,video/webm,video/quicktime,video/ogg,.mp4,.mov,.webm" class="d-none" onchange="handleVideoSelect(this)">
                            <input type="hidden" name="video_url" id="inputVideoUrl" value="{{ old('video_url', '') }}">
                        </div>
                    </div>

                    <!-- Direct Video URL Alternative -->
                    <div class="mt-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white text-muted"><i class="fa-brands fa-youtube me-1 text-danger"></i> Or Video URL</span>
                            <input type="url" class="form-control" id="inputVideoUrlField" placeholder="https://www.youtube.com/watch?v=... or https://vimeo.com/..." 
                                   oninput="document.getElementById('inputVideoUrl').value = this.value">
                        </div>
                        <small class="text-muted" style="font-size: 0.7rem;">Enter YouTube, Vimeo, or hosted MP4 URL if you prefer not uploading directly</small>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary px-4 fw-semibold" onclick="goToStep(3)">&larr; Back</button>
                    <button type="button" class="btn btn-primary px-4 fw-semibold" style="background-color: #0066ff;" onclick="goToStep(5)">Continue &rarr;</button>
                </div>
            </div>
        </div>

        <!-- ================= STEP 5: CONTACT & LOCATION ================= -->
        <div class="wizard-step-content d-none" id="step-content-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="mb-4">
                    <h5 class="display-heading fw-bold text-dark mb-1">Contact & Location</h5>
                    <p class="text-muted small mb-0">Add contact details and location</p>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Business Phone <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">+91</span>
                            <input type="text" name="phone" id="inputPhone" class="form-control" placeholder="Enter 10-digit mobile number" value="{{ old('phone', '') }}" oninput="if(document.getElementById('samePhoneCheck')?.checked){ document.getElementById('inputWhatsapp').value = this.value; }" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold text-dark small mb-0">WhatsApp Number</label>
                            <div class="form-check form-check-inline me-0">
                                <input class="form-check-input" type="checkbox" id="samePhoneCheck" onchange="document.getElementById('inputWhatsapp').value = this.checked ? document.getElementById('inputPhone').value : ''; syncSidePreview();">
                                <label class="form-check-label small text-muted" for="samePhoneCheck" style="font-size: 0.725rem;">Same as business phone</label>
                            </div>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-light">+91</span>
                            <input type="text" name="whatsapp_number" id="inputWhatsapp" class="form-control" placeholder="Enter WhatsApp number" value="{{ old('whatsapp_number', '') }}">
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Business Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="inputEmail" class="form-control" placeholder="contact@yourbusiness.com" value="{{ old('email', '') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Website (Optional)</label>
                        <input type="url" name="website" id="inputWebsite" class="form-control" placeholder="https://www.yourbusiness.com" value="{{ old('website', '') }}">
                    </div>
                </div>

                <!-- Structured Business Address -->
                <div class="mb-3">
                    <label class="form-label fw-bold text-dark small">Business Address (Building, Floor, Flat/Shop No., Street) <span class="text-danger">*</span></label>
                    <input type="text" name="address" id="inputAddress" class="form-control" placeholder="e.g. 3rd Floor, Shreeji Complex, Near Cross Road" value="{{ old('address', '') }}" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Area / Locality <span class="text-danger">*</span></label>
                        <input type="text" name="area" id="inputArea" class="form-control" placeholder="e.g. Nikol, Bopal, Vastrapur" value="{{ old('area', '') }}" required>
                        <div class="form-text text-muted" style="font-size: 0.72rem;">Area helps local customers discover your business in neighborhood searches.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">Landmark (Optional)</label>
                        <input type="text" name="landmark" id="inputLandmark" class="form-control" placeholder="e.g. Near Shreeji Complex, Opp. Metro Station" value="{{ old('landmark', '') }}">
                        <div class="form-text text-muted" style="font-size: 0.72rem;">Prominent landmark nearby for easy navigation.</div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark small">City <span class="text-danger">*</span></label>
                        <input type="text" name="city" id="inputCity" class="form-control" placeholder="e.g. Ahmedabad" value="{{ old('city', '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark small">State <span class="text-danger">*</span></label>
                        <input type="text" name="state" id="inputState" class="form-control" placeholder="e.g. Gujarat" value="{{ old('state', '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark small">Pincode / Zip Code <span class="text-danger">*</span></label>
                        <input type="text" name="pincode" id="inputPincode" class="form-control font-mono-code" placeholder="e.g. 382350" value="{{ old('pincode', '') }}" required>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary px-4 fw-semibold" onclick="goToStep(4)">&larr; Back</button>
                    <button type="button" class="btn btn-primary px-4 fw-semibold" style="background-color: #0066ff;" onclick="goToStep(6)">Continue &rarr;</button>
                </div>
            </div>
        </div>

        <!-- ================= STEP 6: PLAN & PUBLISH ================= -->
        <div class="wizard-step-content d-none" id="step-content-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="mb-4">
                    <h5 class="display-heading fw-bold text-dark mb-1">Plan & Publish</h5>
                    <p class="text-muted small mb-0">Choose a listing plan and publish your business</p>
                </div>

                <input type="hidden" name="plan_name" id="inputPlanName" value="Premium Listing">
                <input type="hidden" name="plan_price" id="inputPlanPrice" value="1499.00">
                <input type="hidden" name="coupon_code" id="inputCouponCode" value="">
                <input type="hidden" name="discount_amount" id="inputDiscountAmount" value="0.00">
                <input type="hidden" name="raw_subtotal" id="inputRawSubtotal" value="1998.00">

                <div class="row g-3 mb-4">
                    <!-- Plan 1: Free Listing -->
                    <div class="col-md-4">
                        <div class="pricing-plan-card" id="cardPlanFree" onclick="selectPlan('Free Listing', 0, this)">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <input type="radio" name="plan_radio" class="form-check-input" style="cursor: pointer;">
                                <h6 class="fw-bold text-dark mb-0 fs-6">Free Listing</h6>
                            </div>
                            <div class="d-flex align-items-baseline mb-3">
                                <span class="fs-3 fw-bolder text-dark font-mono-code">₹0</span>
                                <span class="text-secondary small ms-2 fw-medium">/ lifetime</span>
                            </div>
                            <ul class="plan-feature-list">
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Basic business profile</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>3 images</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Appear in search results</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Get customer inquiries</span>
                                </li>
                            </ul>
                            <button type="button" class="btn btn-plan-action">Select Plan</button>
                        </div>
                    </div>

                    <!-- Plan 2: Premium Listing (Most Popular) -->
                    <div class="col-md-4">
                        <div class="pricing-plan-card selected" id="cardPlanPremium" onclick="selectPlan('Premium Listing', 1499, this)">
                            <span class="badge position-absolute top-0 end-0 m-3 rounded-pill px-2.5 py-1 fw-bold shadow-sm text-white" style="font-size: 0.7rem; letter-spacing: 0.02em; background: linear-gradient(135deg, #7c3aed, #6d28d9);">Most Popular</span>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <input type="radio" name="plan_radio" class="form-check-input" style="cursor: pointer;" checked>
                                <h6 class="fw-bold text-dark mb-0 fs-6">Premium Listing</h6>
                            </div>
                            <div class="d-flex align-items-baseline mb-3">
                                <span class="fs-3 fw-bolder text-dark font-mono-code">₹1,499</span>
                                <span class="text-muted small ms-2 text-decoration-line-through fw-medium">₹2,999</span>
                                <span class="text-secondary small ms-2 fw-medium">/ year</span>
                            </div>
                            <ul class="plan-feature-list">
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Business profile with banner</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>10 images + 1 video</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Featured in search results</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Show contact details</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Get verified badge</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-headset text-success"></i></span>
                                    <span class="fw-bold text-success">High Support Assistance</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-bolt text-warning"></i></span>
                                    <span class="fw-bold text-dark">Suggested First in Search & Listings</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Priority in listings</span>
                                </li>
                            </ul>
                            <button type="button" class="btn btn-plan-action">Selected ✓</button>
                        </div>
                    </div>

                    <!-- Plan 3: Featured Listing -->
                    <div class="col-md-4">
                        <div class="pricing-plan-card" id="cardPlanFeatured" onclick="selectPlan('Featured Listing', 2999, this)">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <input type="radio" name="plan_radio" class="form-check-input" style="cursor: pointer;">
                                <h6 class="fw-bold text-dark mb-0 fs-6">Featured Listing</h6>
                            </div>
                            <div class="d-flex align-items-baseline mb-3">
                                <span class="fs-3 fw-bolder text-dark font-mono-code">₹2,999</span>
                                <span class="text-muted small ms-2 text-decoration-line-through fw-medium">₹4,999</span>
                                <span class="text-secondary small ms-2 fw-medium">/ year</span>
                            </div>
                            <ul class="plan-feature-list">
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>All Premium features</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Top position in category</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Homepage featured</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Special highlight badge</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>More visibility & leads</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-headset text-success"></i></span>
                                    <span class="fw-bold text-success">High Priority 24/7 Support</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-bolt text-warning"></i></span>
                                    <span class="fw-bold text-dark">Top Suggestion First Everywhere</span>
                                </li>
                                <li class="plan-feature-item">
                                    <span class="plan-feature-check"><i class="fa-solid fa-check"></i></span>
                                    <span>Dedicated support</span>
                                </li>
                            </ul>
                            <button type="button" class="btn btn-plan-action">Select Plan</button>
                        </div>
                    </div>
                </div>

                <!-- Add-on Features & Order Summary Box -->
                <div class="row g-3 align-items-start">
                    <div class="col-md-7">
                        <label class="form-label fw-bold text-dark small mb-2">Add-on Features (Optional)</label>
                        <div class="d-flex flex-column gap-2">
                            <div class="p-3 border rounded-3 d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="add_ons[]" value="Verified Business Badge" id="addon1" checked onchange="updateSummary()">
                                    <label class="form-check-label small fw-semibold text-dark" for="addon1">
                                        Verified Business Badge
                                    </label>
                                </div>
                                <span class="fw-bold text-dark font-mono-code small">₹499 / year</span>
                            </div>

                            <div class="p-3 border rounded-3 d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="add_ons[]" value="Additional Gallery Images" id="addon2" onchange="updateSummary()">
                                    <label class="form-check-label small fw-semibold text-dark" for="addon2">
                                        Additional Gallery Images (up to 20)
                                    </label>
                                </div>
                                <span class="fw-bold text-dark font-mono-code small">₹299 / year</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="p-3 rounded-3 bg-light border shadow-sm">
                            <h6 class="fw-bold text-dark mb-2.5 d-flex align-items-center justify-content-between" style="font-size: 0.88rem;">
                                <span><i class="fa-solid fa-receipt text-primary me-1.5"></i>Order Summary</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small px-2 py-0.5" style="font-size: 0.68rem;">1 Year Validity</span>
                            </h6>
                            <div class="d-flex justify-content-between py-1 small">
                                <span class="text-secondary" id="summaryPlanText">Premium Listing (1 Year)</span>
                                <span class="fw-semibold font-mono-code text-dark" id="summaryPlanPrice">₹1,499</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 small" id="summaryBadgeRow">
                                <span class="text-secondary">Verified Business Badge</span>
                                <span class="fw-semibold font-mono-code text-dark">₹499</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 small" id="summaryImagesRow" style="display: none;">
                                <span class="text-secondary">Additional Gallery Images</span>
                                <span class="fw-semibold font-mono-code text-dark">₹299</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 small border-top text-muted mt-1 pt-1" id="summarySubtotalRow">
                                <span>Subtotal</span>
                                <span class="font-mono-code fw-semibold text-dark" id="summarySubtotalPrice">₹1,998</span>
                            </div>
                            <div class="d-flex justify-content-between py-1 small text-success fw-bold" id="summaryDiscountRow" style="display: none;">
                                <span class="d-flex align-items-center gap-1">
                                    <i class="fa-solid fa-tag"></i>
                                    <span>Coupon (<span id="summaryCouponName"></span>)</span>
                                    <button type="button" class="btn btn-link text-danger p-0 ms-1 text-decoration-none small" style="font-size: 0.72rem;" onclick="removeCoupon()" title="Remove coupon">&times; Remove</button>
                                </span>
                                <span class="font-mono-code" id="summaryDiscountPrice">-₹0</span>
                            </div>
                            <div class="d-flex justify-content-between pt-2 border-top mt-2 fw-bold text-dark align-items-baseline">
                                <span class="fs-6">Total Due:</span>
                                <span class="font-mono-code text-primary fs-5" id="summaryTotalPrice">₹1,998</span>
                            </div>

                            <!-- Coupon Code Input Box -->
                            <div class="mt-3 pt-2.5 border-top">
                                <label class="form-label small fw-bold text-dark mb-1 d-flex align-items-center justify-content-between">
                                    <span><i class="fa-solid fa-ticket text-primary me-1"></i> Have a Discount Coupon?</span>
                                </label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="couponCodeInput" class="form-control text-uppercase font-mono-code fw-semibold" placeholder="e.g. WELCOME10" style="letter-spacing: 0.05em;">
                                    <button class="btn btn-primary fw-semibold px-3" type="button" id="btnApplyCoupon" onclick="applyCoupon()">
                                        Apply
                                    </button>
                                </div>
                                <div id="couponFeedback" class="small mt-1" style="display: none;"></div>

                                <!-- Quick Apply Coupon Pills (Loaded dynamically from Admin coupons) -->
                                <div class="mt-2">
                                    <div class="text-muted small fw-medium mb-1" style="font-size: 0.72rem;">Available Offers from Admin:</div>
                                    <div class="d-flex flex-wrap gap-1" id="availableCouponsContainer">
                                        @forelse($availableCoupons ?? [] as $ac)
                                            @php
                                                $isPct = strtolower($ac->discount_type) === 'percentage';
                                                $discVal = $isPct ? intval($ac->discount_value) . '% OFF' : '₹' . number_format($ac->discount_value, 0) . ' OFF';
                                                $minVal = $ac->min_order_amount > 0 ? '(Min ₹' . number_format($ac->min_order_amount, 0) . ')' : '';
                                            @endphp
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2 rounded-pill font-mono-code" style="font-size: 0.72rem;" onclick="quickApplyCoupon('{{ $ac->coupon_code }}')">
                                                🏷️ {{ $ac->coupon_code }} <span class="fw-normal text-muted">{{ $discVal }} {{ $minVal }}</span>
                                            </button>
                                        @empty
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2 rounded-pill font-mono-code" style="font-size: 0.72rem;" onclick="quickApplyCoupon('WELCOME10')">
                                                🏷️ WELCOME10 <span class="fw-normal text-muted">10% OFF (Min ₹499)</span>
                                            </button>
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2 rounded-pill font-mono-code" style="font-size: 0.72rem;" onclick="quickApplyCoupon('FESTIVE500')">
                                                🏷️ FESTIVE500 <span class="fw-normal text-muted">₹500 OFF (Min ₹2,499)</span>
                                            </button>
                                            <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2 rounded-pill font-mono-code" style="font-size: 0.72rem;" onclick="quickApplyCoupon('DIGITAL20')">
                                                🏷️ DIGITAL20 <span class="fw-normal text-muted">20% OFF (Min ₹1,999)</span>
                                            </button>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary px-4 fw-semibold" onclick="goToStep(5)">&larr; Back</button>
                    <button type="button" class="btn btn-primary px-4 fw-semibold" style="background-color: #0066ff;" onclick="goToStep(7)">Continue &rarr;</button>
                </div>
            </div>
        </div>

        <!-- ================= STEP 7: PREVIEW & PUBLISH ================= -->
        <div class="wizard-step-content d-none" id="step-content-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h5 class="display-heading fw-bold text-dark mb-1">Preview &amp; Submit</h5>
                        <p class="text-muted small mb-0">Review your business listing details and submit for admin approval</p>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Step 7 preview viewport toggle">
                        <button type="button" class="btn btn-primary fw-semibold px-3" id="btnStep7Desktop" onclick="setStep7PreviewMode('desktop')">Desktop View</button>
                        <button type="button" class="btn btn-outline-secondary fw-semibold px-3" id="btnStep7Mobile" onclick="setStep7PreviewMode('mobile')">Mobile View</button>
                    </div>
                </div>

                <!-- Full Business Directory Live Card Preview -->
                <div class="border rounded-4 overflow-hidden mb-4 shadow-sm step7-preview-card" id="step7PreviewCardFrame">
                    <!-- Banner -->
                    <div id="previewBannerBox" class="text-white text-center d-flex align-items-center justify-content-center p-4 position-relative" style="background: linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.72)), url('https://images.unsplash.com/photo-1531482615713-2afd69097998?w=800') center/cover; min-height: 160px;">
                        <h4 class="display-heading fw-bold mb-0 text-white px-2" style="letter-spacing: 0.04em;" id="previewBannerHeading">BUSINESS SHOWCASE</h4>
                    </div>

                    <!-- Header Content -->
                    <div class="p-3 bg-white border-bottom">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 step7-header-row">
                            <div class="d-flex align-items-center gap-3" style="min-width: 0;">
                                <div class="rounded-3 border d-flex flex-column align-items-center justify-content-center bg-light flex-shrink-0 overflow-hidden" style="width: 60px; height: 60px;">
                                    <img id="previewLogoImg" src="" alt="Business Logo" class="w-100 h-100 object-fit-cover d-none">
                                    <div id="previewLogoFallback" class="text-center lh-1 p-1">
                                        <span class="fw-bold text-primary display-heading fs-5 d-block" id="previewLogoChar">B</span>
                                        <small class="fw-bold text-muted" style="font-size: 0.6rem;" id="previewLogoSub">LOGO</small>
                                    </div>
                                </div>
                                <div style="min-width: 0;">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h5 class="display-heading fw-bold text-dark mb-0" id="previewTitle">
                                            Your Business Name
                                        </h5>
                                        <span class="badge bg-primary rounded-pill small px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i> Verified</span>
                                    </div>
                                    <div class="d-flex align-items-center flex-wrap gap-2 small mt-1">
                                        <div class="text-warning">
                                            <i class="fa-solid fa-star"></i>
                                            <strong class="text-dark ms-1">New</strong>
                                        </div>
                                        <span class="text-muted">(0 reviews)</span>
                                        <span class="text-muted">&bull;</span>
                                        <span class="text-muted" id="previewCategory">Category not selected</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex flex-wrap gap-2 step7-action-row">
                                <button type="button" class="btn btn-success btn-sm px-3 fw-semibold"><i class="fa-solid fa-phone me-1"></i> Contact</button>
                                <button type="button" class="btn btn-outline-success btn-sm px-3 fw-semibold"><i class="fa-brands fa-whatsapp me-1"></i> WhatsApp</button>
                                <button type="button" class="btn btn-outline-primary btn-sm px-3 fw-semibold"><i class="fa-solid fa-globe me-1"></i> Website</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm px-2 fw-semibold"><i class="fa-solid fa-share-nodes"></i></button>
                            </div>
                        </div>

                        <!-- Info Chips Row -->
                        <div class="d-flex flex-wrap gap-3 mt-3 pt-3 border-top small text-secondary">
                            <div><i class="fa-regular fa-calendar text-muted me-1"></i> Year <strong class="text-dark" id="previewYear">-</strong></div>
                            <div><i class="fa-solid fa-users text-muted me-1"></i> Employees <strong class="text-dark" id="previewEmployees">-</strong></div>
                            <div><i class="fa-solid fa-location-dot text-danger me-1"></i> Location <strong class="text-dark" id="previewLocation">-</strong></div>
                            <div><i class="fa-solid fa-chart-line text-primary me-1"></i> Inquiries <strong class="text-dark">0</strong></div>
                        </div>
                    </div>

                    <!-- Inner Nav Tabs & Content -->
                    <div class="p-3 bg-light bg-opacity-50">
                        <ul class="nav nav-pills mb-3 gap-1" id="step7InnerTabs">
                            <li class="nav-item"><button type="button" class="nav-link active py-1 px-3 small fw-semibold" onclick="switchStep7InnerTab('about', this)">About</button></li>
                            <li class="nav-item"><button type="button" class="nav-link text-secondary py-1 px-3 small fw-semibold" onclick="switchStep7InnerTab('services', this)">Services <span class="badge bg-light text-dark border ms-1 d-none" id="step7ServicesBadge">0</span></button></li>
                            <li class="nav-item"><button type="button" class="nav-link text-secondary py-1 px-3 small fw-semibold" onclick="switchStep7InnerTab('photos', this)">Photos <span class="badge bg-light text-dark border ms-1 d-none" id="step7PhotosBadge">0</span></button></li>
                            <li class="nav-item"><button type="button" class="nav-link text-secondary py-1 px-3 small fw-semibold" onclick="switchStep7InnerTab('reviews', this)">Reviews</button></li>
                            <li class="nav-item"><button type="button" class="nav-link text-secondary py-1 px-3 small fw-semibold" onclick="switchStep7InnerTab('location', this)">Location</button></li>
                        </ul>

                        <div id="step7-pane-about" class="step7-inner-pane p-3 bg-white rounded-3 border">
                            <h6 class="fw-bold text-dark mb-2" id="previewAboutHeading">About Your Business</h6>
                            <p class="text-muted small mb-0" id="previewAbout">
                                Detailed business description will appear here.
                            </p>
                            <div id="previewHighlightsWrap" class="mt-3 pt-2 border-top d-none">
                                <div class="fw-semibold text-dark small mb-2"><i class="fa-solid fa-star text-primary me-1"></i> Key Highlights</div>
                                <div class="d-flex flex-wrap gap-1" id="previewHighlightsChips"></div>
                            </div>
                            <div id="previewAwardsWrap" class="mt-3 pt-2 border-top d-none">
                                <div class="fw-semibold text-dark small mb-2"><i class="fa-solid fa-award text-warning me-1"></i> Awards &amp; Certifications</div>
                                <div class="d-flex flex-wrap gap-1" id="previewAwardsChips"></div>
                            </div>
                            <div id="previewQuickGalleryWrap" class="mt-3 pt-2 border-top d-none">
                                <div class="fw-semibold text-dark small mb-2"><i class="fa-regular fa-images text-primary me-1"></i> Added Photos</div>
                                <div class="d-flex flex-wrap gap-2" id="previewQuickGalleryStrip"></div>
                            </div>
                        </div>

                        <div id="step7-pane-services" class="step7-inner-pane p-3 bg-white rounded-3 border d-none">
                            <h6 class="fw-bold text-dark mb-2">Services Offered</h6>
                            <div id="previewServicesList" class="d-flex flex-column gap-2 small text-muted">
                                No services added yet.
                            </div>
                        </div>

                        <div id="step7-pane-photos" class="step7-inner-pane p-3 bg-white rounded-3 border d-none">
                            <h6 class="fw-bold text-dark mb-2">Uploaded Media &amp; Gallery</h6>
                            <div class="d-flex flex-wrap gap-3 mb-3 align-items-center" id="step7LogoAndBannerWrap">
                                <div class="d-flex align-items-center gap-2 d-none" id="step7PhotoLogoWrap">
                                    <img id="step7PhotoLogoImg" src="" alt="Logo Preview" class="rounded border object-fit-cover" style="width: 56px; height: 56px;">
                                    <span class="small fw-semibold text-dark">Business Logo</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 d-none" id="step7PhotoBannerWrap">
                                    <img id="step7PhotoBannerImg" src="" alt="Banner Preview" class="rounded border object-fit-cover" style="width: 112px; height: 56px;">
                                    <span class="small fw-semibold text-dark">Cover Banner</span>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2" id="step7PreviewGalleryGrid"></div>
                            <div class="text-muted small" id="step7NoPhotosMsg">No custom logo, banner, or gallery photos uploaded yet.</div>
                            <div id="step7PreviewVideoBox" class="mt-3 pt-2 border-top d-none">
                                <div class="fw-semibold small text-dark mb-1"><i class="fa-solid fa-video text-primary me-1"></i> Intro Video</div>
                                <video id="step7PreviewVideoPlayer" class="w-100 rounded border d-none" style="max-height: 200px;" controls playsinline></video>
                                <div id="step7PreviewVideoUrlText" class="small text-primary text-break d-none"></div>
                            </div>
                        </div>

                        <div id="step7-pane-reviews" class="step7-inner-pane p-3 bg-white rounded-3 border d-none">
                            <h6 class="fw-bold text-dark mb-1">Customer Reviews</h6>
                            <p class="text-muted small mb-0">New Listing &mdash; Verified customer ratings and reviews will appear here after publication.</p>
                        </div>

                        <div id="step7-pane-location" class="step7-inner-pane p-3 bg-white rounded-3 border d-none">
                            <h6 class="fw-bold text-dark mb-2">Contact &amp; Location Details</h6>
                            <div class="row g-2 small">
                                <div class="col-md-6"><span class="text-muted">Address:</span> <strong class="text-dark" id="previewLocAddress">-</strong></div>
                                <div class="col-md-6"><span class="text-muted">Area / Landmark:</span> <strong class="text-dark" id="previewLocArea">-</strong></div>
                                <div class="col-md-6"><span class="text-muted">City / State / PIN:</span> <strong class="text-dark" id="previewLocCityState">-</strong></div>
                                <div class="col-md-6"><span class="text-muted">Phone / WhatsApp:</span> <strong class="text-dark" id="previewLocPhone">-</strong></div>
                                <div class="col-md-6"><span class="text-muted">Email:</span> <strong class="text-dark" id="previewLocEmail">-</strong></div>
                                <div class="col-md-6"><span class="text-muted">Website:</span> <strong class="text-dark text-break" id="previewLocWebsite">-</strong></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Plan & Payment Review Card -->
                <div class="card border border-primary-subtle rounded-3 p-3 bg-light mb-4 shadow-xs">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                <i class="fa-solid fa-crown fs-5"></i>
                            </div>
                            <div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-0.5 small fw-bold">Selected Listing Plan</span>
                                <h6 class="fw-bold text-dark mt-1 mb-0" id="previewPlanName">Premium Listing (1 Year)</h6>
                                <div class="text-muted small mt-0.5" id="previewPlanAddons">Includes Verified Business Badge</div>
                            </div>
                        </div>
                        <div class="text-md-end">
                            <div class="text-muted small">Total Due Payable</div>
                            <div class="d-flex align-items-baseline gap-2 justify-content-md-end">
                                <span class="fs-4 fw-bolder text-primary font-mono-code" id="previewPlanTotal">₹1,998</span>
                            </div>
                            <div class="text-success small fw-semibold" id="previewDiscountRow" style="display: none;">
                                <i class="fa-solid fa-tag me-1"></i> Coupon Discount: <span id="previewDiscountAmount">-₹0</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary px-4 fw-semibold" onclick="goToStep(6)">&larr; Back</button>
                    <div class="text-end">
                        <button type="submit" class="btn btn-success px-5 fw-bold btn-lg shadow-sm">
                            <i class="fa-solid fa-paper-plane me-2"></i> Submit for Admin Review
                        </button>
                        <div class="text-muted small mt-1">
                            <i class="fa-solid fa-shield-halved text-primary me-1"></i> Requires admin approval before going live on the marketplace
                        </div>
                    </div>
                </div>
            </div>
        </div>

            </div><!-- /Left 8 cols -->

            <!-- ================= PERSISTENT RIGHT-SIDE LIVE PREVIEW (ALL 7 STEPS) ================= -->
            <div class="col-xl-4 col-lg-5" id="sidePreviewColumn">
                <div class="sticky-preview-panel">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1 fw-bold" style="font-size: 0.72rem;">
                                <i class="fa-solid fa-eye me-1"></i> Live Preview
                            </span>
                            <span class="text-muted fw-semibold" style="font-size: 0.74rem;" id="sidePreviewStepBadge">Step 1 of 7</span>
                        </div>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Preview viewport toggle">
                            <button type="button" class="btn btn-primary fw-semibold px-2 py-1" id="btnSidePreviewDesktop" onclick="setSidePreviewMode('desktop')" style="font-size: 0.72rem;">Desktop</button>
                            <button type="button" class="btn btn-outline-secondary fw-semibold px-2 py-1" id="btnSidePreviewMobile" onclick="setSidePreviewMode('mobile')" style="font-size: 0.72rem;">Mobile</button>
                        </div>
                    </div>

                    <div class="side-preview-card" id="sidePreviewCardFrame">
                        <!-- Cover Banner -->
                        <div class="side-preview-banner" id="sidePreviewBanner">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="badge bg-dark bg-opacity-75 text-white border border-light border-opacity-25 rounded-pill px-2 py-1" style="font-size: 0.68rem;" id="sidePreviewTypeBadge">
                                    Business Profile
                                </span>
                                <span class="badge bg-warning text-dark fw-bold rounded-pill px-2 py-1" style="font-size: 0.68rem;" id="sidePreviewPlanBadge">
                                    Premium Listing
                                </span>
                            </div>
                            <div class="mt-3">
                                <div class="fw-bold text-white text-uppercase" style="font-size: 0.74rem; letter-spacing: 0.05em; opacity: 0.92;" id="sidePreviewBannerText">
                                    Business Showcase
                                </div>
                            </div>
                        </div>

                        <!-- Identity Header -->
                        <div class="p-3 bg-white border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <div class="side-preview-logo-box">
                                    <img id="sidePreviewLogoImg" src="" alt="Logo" class="w-100 h-100 object-fit-cover d-none">
                                    <div id="sidePreviewLogoFallback" class="text-center lh-1">
                                        <span class="fw-bold text-primary display-heading d-block" style="font-size: 1.15rem;" id="sidePreviewLogoChar">B</span>
                                        <small class="fw-bold text-muted" style="font-size: 0.54rem;" id="sidePreviewLogoSub">LOGO</small>
                                    </div>
                                </div>
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <h6 class="fw-bold text-dark mb-0 text-truncate" style="font-size: 0.98rem; max-width: 100%;" id="sidePreviewTitle">
                                            Your Business Name
                                        </h6>
                                        <span class="badge bg-primary rounded-pill flex-shrink-0" style="font-size: 0.64rem;" id="sidePreviewVerifiedBadge">
                                            <i class="fa-solid fa-circle-check me-1"></i>Verified
                                        </span>
                                    </div>
                                    <div class="text-muted text-truncate mt-1" style="font-size: 0.75rem;" id="sidePreviewCategory">
                                        Category not selected
                                    </div>
                                </div>
                            </div>

                            <p class="text-secondary small mb-3 mt-3" style="font-size: 0.78rem; line-height: 1.5;" id="sidePreviewTagline"></p>

                            <!-- Quick Action Buttons Preview -->
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge bg-success text-white px-2 py-1 fw-semibold" style="font-size: 0.72rem;" id="sidePreviewCallBtn">
                                    <i class="fa-solid fa-phone me-1"></i> Contact
                                </span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fw-semibold" style="font-size: 0.72rem;" id="sidePreviewWhatsappBtn">
                                    <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
                                </span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 fw-semibold d-none" style="font-size: 0.72rem;" id="sidePreviewWebsiteBtn">
                                    <i class="fa-solid fa-globe me-1"></i> Website
                                </span>
                            </div>
                        </div>

                        <!-- Meta, Highlights & Contact Summary -->
                        <div class="p-3 bg-light bg-opacity-50 d-flex flex-column gap-2" style="font-size: 0.76rem;">
                            <div class="side-preview-section-box">
                                <div class="fw-bold text-dark mb-1" style="font-size: 0.78rem;">Overview &amp; Highlights</div>
                                <p class="text-muted mb-2" style="font-size: 0.74rem; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;" id="sidePreviewDesc"></p>
                                <div class="d-flex flex-wrap gap-1" id="sidePreviewHighlights"></div>
                                <div class="d-flex flex-wrap gap-1 mt-2 d-none" id="sidePreviewServices"></div>
                                <div class="d-flex flex-wrap gap-1 mt-2 d-none" id="sidePreviewAwards"></div>
                            </div>

                            <div class="side-preview-section-box d-flex flex-column gap-2 text-secondary">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span><i class="fa-regular fa-calendar text-primary me-1"></i> Est. Year</span>
                                    <strong class="text-dark" id="sidePreviewYear">-</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span><i class="fa-solid fa-users text-primary me-1"></i> Team Size</span>
                                    <strong class="text-dark" id="sidePreviewEmployees">-</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span><i class="fa-solid fa-location-dot text-danger me-1"></i> Location</span>
                                    <strong class="text-dark text-end text-truncate" style="max-width: 175px;" id="sidePreviewLocation">-</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span><i class="fa-solid fa-phone text-success me-1"></i> Phone</span>
                                    <strong class="text-dark font-mono-code" id="sidePreviewPhone">-</strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span><i class="fa-regular fa-envelope text-primary me-1"></i> Email</span>
                                    <strong class="text-dark text-truncate" style="max-width: 175px;" id="sidePreviewEmail">-</strong>
                                </div>
                            </div>

                            <!-- Gallery & Video Status -->
                            <div class="side-preview-section-box d-flex align-items-center justify-content-between gap-2 d-none" id="sidePreviewMediaBox">
                                <div class="d-flex align-items-center gap-2 flex-wrap" id="sidePreviewGalleryStrip"></div>
                                <span class="badge bg-dark text-white d-none" style="font-size: 0.66rem;" id="sidePreviewVideoBadge">
                                    <i class="fa-solid fa-video me-1 text-info"></i> Video Added
                                </span>
                            </div>

                            <!-- Selected Plan Footer -->
                            <div class="side-preview-section-box border-primary-subtle d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="text-muted" style="font-size: 0.68rem;">Selected Plan</div>
                                    <div class="fw-bold text-dark" style="font-size: 0.8rem;" id="sidePreviewPlan">Premium Listing</div>
                                </div>
                                <div class="text-end">
                                    <div class="text-muted" style="font-size: 0.68rem;">Payable</div>
                                    <div class="fw-bolder text-primary font-mono-code" style="font-size: 0.94rem;" id="sidePreviewTotal">₹1,998</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </form>

</div>
@endsection

@section('scripts')
<script>
    let currentStep = 1;

    function goToStep(step) {
        currentStep = step;

        // Hide all step contents
        for (let i = 1; i <= 7; i++) {
            const content = document.getElementById('step-content-' + i);
            const nav = document.getElementById('step-nav-' + i);
            if (content) content.classList.add('d-none');
            if (nav) {
                nav.classList.remove('active');
                if (i < step) {
                    nav.classList.add('completed');
                } else {
                    nav.classList.remove('completed');
                }
            }
        }

        // Show active content
        const activeContent = document.getElementById('step-content-' + step);
        const activeNav = document.getElementById('step-nav-' + step);
        if (activeContent) activeContent.classList.remove('d-none');
        if (activeNav) activeNav.classList.add('active');

        // Scroll smoothly to top
        window.scrollTo({ top: 0, behavior: 'smooth' });

        // Update step 7 preview fields dynamically
        if (step === 7) {
            syncStep7Preview();
        }

        syncSidePreview();
    }

    function switchStep3Tab(tabName, buttonEl) {
        document.querySelectorAll('#step3SubTabs .nav-link').forEach(btn => {
            btn.classList.remove('active');
            btn.classList.add('text-secondary');
        });
        if (buttonEl) {
            buttonEl.classList.add('active');
            buttonEl.classList.remove('text-secondary');
        }
        document.querySelectorAll('.step3-tab-pane').forEach(pane => pane.classList.add('d-none'));
        const activePane = document.getElementById('step3-pane-' + tabName);
        if (activePane) activePane.classList.remove('d-none');
    }

    function switchStep7InnerTab(tabName, buttonEl) {
        document.querySelectorAll('#step7InnerTabs .nav-link').forEach(btn => {
            btn.classList.remove('active');
            btn.classList.add('text-secondary');
        });
        if (buttonEl) {
            buttonEl.classList.add('active');
            buttonEl.classList.remove('text-secondary');
        }
        document.querySelectorAll('.step7-inner-pane').forEach(pane => pane.classList.add('d-none'));
        const activePane = document.getElementById('step7-pane-' + tabName);
        if (activePane) activePane.classList.remove('d-none');
    }

    function formatDescription(type) {
        const textarea = document.getElementById('inputDescription');
        if (!textarea) return;
        const start = textarea.selectionStart || 0;
        const end = textarea.selectionEnd || 0;
        const selected = textarea.value.substring(start, end);
        let insertText = '';
        if (type === 'bold') {
            insertText = '**' + (selected || 'Bold Text') + '**';
        } else if (type === 'italic') {
            insertText = '_' + (selected || 'Italic Text') + '_';
        } else if (type === 'underline') {
            insertText = (selected || 'Highlighted Point');
        } else if (type === 'ul') {
            insertText = '\n• ' + (selected || 'Key point');
        } else if (type === 'ol') {
            insertText = '\n1. ' + (selected || 'Key point');
        }
        const nextVal = textarea.value.substring(0, start) + insertText + textarea.value.substring(end);
        textarea.value = nextVal.substring(0, 1000);
        const counter = document.getElementById('descCounter');
        if (counter) counter.textContent = textarea.value.length + '/1000';
        textarea.focus();
        syncSidePreview();
        syncStep7Preview();
    }

    function setStep7PreviewMode(mode) {
        const frame = document.getElementById('step7PreviewCardFrame');
        const btnDesktop = document.getElementById('btnStep7Desktop');
        const btnMobile = document.getElementById('btnStep7Mobile');
        if (!frame || !btnDesktop || !btnMobile) return;

        if (mode === 'mobile') {
            frame.classList.add('mobile-mode');
            btnMobile.className = 'btn btn-primary fw-semibold px-3';
            btnDesktop.className = 'btn btn-outline-secondary fw-semibold px-3';
        } else {
            frame.classList.remove('mobile-mode');
            btnDesktop.className = 'btn btn-primary fw-semibold px-3';
            btnMobile.className = 'btn btn-outline-secondary fw-semibold px-3';
        }
    }

    function setSidePreviewMode(mode) {
        const frame = document.getElementById('sidePreviewCardFrame');
        const btnDesktop = document.getElementById('btnSidePreviewDesktop');
        const btnMobile = document.getElementById('btnSidePreviewMobile');
        if (!frame || !btnDesktop || !btnMobile) return;

        if (mode === 'mobile') {
            frame.classList.add('mobile-mode');
            btnMobile.className = 'btn btn-primary fw-semibold px-2 py-1';
            btnDesktop.className = 'btn btn-outline-secondary fw-semibold px-2 py-1';
        } else {
            frame.classList.remove('mobile-mode');
            btnDesktop.className = 'btn btn-primary fw-semibold px-2 py-1';
            btnMobile.className = 'btn btn-outline-secondary fw-semibold px-2 py-1';
        }
    }

    function getStep3Values(selector) {
        return Array.from(document.querySelectorAll(selector))
            .map(el => el.value.trim())
            .filter(Boolean);
    }

    function syncStep7Preview() {
        const bName = (document.getElementById('inputBusinessName')?.value || '').trim();
        const bCat = (document.getElementById('inputCategory')?.value || '').trim();
        const bSub = (document.getElementById('inputSubCategory')?.value || '').trim();
        const bYear = (document.getElementById('inputYear')?.value || '').trim();
        const bEmp = (document.getElementById('inputEmployees')?.value || '').trim();
        const bAddress = (document.getElementById('inputAddress')?.value || '').trim();
        const bArea = (document.getElementById('inputArea')?.value || '').trim();
        const bLandmark = (document.getElementById('inputLandmark')?.value || '').trim();
        const bCity = (document.getElementById('inputCity')?.value || '').trim();
        const bState = (document.getElementById('inputState')?.value || '').trim();
        const bPincode = (document.getElementById('inputPincode')?.value || '').trim();
        const bPhone = (document.getElementById('inputPhone')?.value || '').trim();
        const bWhatsapp = (document.getElementById('inputWhatsapp')?.value || '').trim();
        const bEmail = (document.getElementById('inputEmail')?.value || '').trim();
        const bWebsite = (document.getElementById('inputWebsite')?.value || '').trim();
        const bDesc = (document.querySelector('textarea[name="description"]')?.value || '').trim();

        const previewTitle = document.getElementById('previewTitle');
        const previewAboutHeading = document.getElementById('previewAboutHeading');
        const previewLogoChar = document.getElementById('previewLogoChar');
        const previewLogoSub = document.getElementById('previewLogoSub');
        const previewBannerHeading = document.getElementById('previewBannerHeading');
        if (bName) {
            if (previewTitle) previewTitle.textContent = bName;
            if (previewAboutHeading) previewAboutHeading.textContent = 'About ' + bName;
            if (previewLogoChar) previewLogoChar.textContent = bName.charAt(0).toUpperCase();
            if (previewLogoSub) previewLogoSub.textContent = bName.split(' ')[0].substring(0, 4).toUpperCase();
            if (previewBannerHeading) previewBannerHeading.textContent = bName.toUpperCase();
        } else {
            if (previewTitle) previewTitle.textContent = 'Your Business Name';
            if (previewAboutHeading) previewAboutHeading.textContent = 'About Your Business';
            if (previewLogoChar) previewLogoChar.textContent = 'B';
            if (previewLogoSub) previewLogoSub.textContent = 'LOGO';
            if (previewBannerHeading) previewBannerHeading.textContent = 'BUSINESS SHOWCASE';
        }

        const catParts = [bSub, bCat].filter(Boolean);
        const previewCat = document.getElementById('previewCategory');
        if (previewCat) previewCat.textContent = catParts.length ? catParts.join(' • ') : 'Category not selected';

        const previewYear = document.getElementById('previewYear');
        if (previewYear) previewYear.textContent = bYear || '-';

        const previewEmployees = document.getElementById('previewEmployees');
        if (previewEmployees) previewEmployees.textContent = bEmp || '-';

        const locParts = [bArea, bCity, bState].filter(Boolean);
        const previewLocation = document.getElementById('previewLocation');
        if (previewLocation) previewLocation.textContent = locParts.length ? locParts.join(', ') : '-';

        const previewAbout = document.getElementById('previewAbout');
        if (previewAbout) previewAbout.textContent = bDesc || 'Detailed business description will appear here.';

        // Highlights, Services, Awards
        const highlights = getStep3Values('#highlightsContainer input[name="features[]"]');
        const services = getStep3Values('#servicesContainer input[name="services[]"]');
        const awards = getStep3Values('#awardsContainer input[name="awards[]"]');

        const hlWrap = document.getElementById('previewHighlightsWrap');
        const hlChips = document.getElementById('previewHighlightsChips');
        if (hlWrap && hlChips) {
            hlChips.innerHTML = '';
            highlights.forEach(item => {
                const span = document.createElement('span');
                span.className = 'badge bg-light text-dark border fw-normal';
                span.textContent = '✓ ' + item;
                hlChips.appendChild(span);
            });
            hlWrap.classList.toggle('d-none', highlights.length === 0);
        }

        const awWrap = document.getElementById('previewAwardsWrap');
        const awChips = document.getElementById('previewAwardsChips');
        if (awWrap && awChips) {
            awChips.innerHTML = '';
            awards.forEach(item => {
                const span = document.createElement('span');
                span.className = 'badge bg-warning-subtle text-dark border border-warning-subtle fw-normal';
                span.textContent = '★ ' + item;
                awChips.appendChild(span);
            });
            awWrap.classList.toggle('d-none', awards.length === 0);
        }

        const srvList = document.getElementById('previewServicesList');
        if (srvList) {
            srvList.innerHTML = '';
            if (services.length) {
                services.forEach(item => {
                    const row = document.createElement('div');
                    row.className = 'd-flex align-items-center gap-2 text-dark';
                    row.innerHTML = '<i class="fa-solid fa-circle-check text-success"></i>';
                    const txt = document.createElement('span');
                    txt.textContent = item;
                    row.appendChild(txt);
                    srvList.appendChild(row);
                });
            } else {
                srvList.textContent = 'No services added yet.';
            }
        }

        // Location tab details
        const setEl = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val || '-';
        };
        setEl('previewLocAddress', bAddress);
        setEl('previewLocArea', [bArea, bLandmark].filter(Boolean).join(' • '));
        setEl('previewLocCityState', [bCity, bState, bPincode].filter(Boolean).join(', '));
        setEl('previewLocPhone', [bPhone ? '+91 ' + bPhone : '', bWhatsapp ? 'WA: +91 ' + bWhatsapp : ''].filter(Boolean).join(' | '));
        setEl('previewLocEmail', bEmail);
        setEl('previewLocWebsite', bWebsite);

        syncMediaPreviews();
    }

    function syncSidePreview() {
        const stepBadge = document.getElementById('sidePreviewStepBadge');
        if (stepBadge) stepBadge.textContent = 'Step ' + currentStep + ' of 7';

        const lType = document.getElementById('inputListingType')?.value || 'Business Profile';
        const bName = (document.getElementById('inputBusinessName')?.value || '').trim();
        const tagline = (document.querySelector('textarea[name="tagline"]')?.value || '').trim();
        const bCat = (document.getElementById('inputCategory')?.value || '').trim();
        const bSub = (document.getElementById('inputSubCategory')?.value || '').trim();
        const bYear = (document.getElementById('inputYear')?.value || '').trim() || '-';
        const bEmp = (document.getElementById('inputEmployees')?.value || '').trim() || '-';
        const bDesc = (document.querySelector('textarea[name="description"]')?.value || '').trim();
        const phone = (document.getElementById('inputPhone')?.value || '').trim();
        const whatsapp = (document.getElementById('inputWhatsapp')?.value || '').trim();
        const email = (document.getElementById('inputEmail')?.value || '').trim();
        const website = (document.getElementById('inputWebsite')?.value || '').trim();
        const city = (document.getElementById('inputCity')?.value || '').trim();
        const state = (document.getElementById('inputState')?.value || '').trim();
        const area = (document.getElementById('inputArea')?.value || '').trim();
        const planName = document.getElementById('inputPlanName')?.value || 'Premium Listing';
        const addon1 = document.getElementById('addon1')?.checked || false;
        const summaryTotal = document.getElementById('summaryTotalPrice')?.textContent || '₹1,998';

        const typeBadge = document.getElementById('sidePreviewTypeBadge');
        if (typeBadge) typeBadge.textContent = lType;

        const planBadge = document.getElementById('sidePreviewPlanBadge');
        if (planBadge) planBadge.textContent = planName;

        const titleEl = document.getElementById('sidePreviewTitle');
        const charEl = document.getElementById('sidePreviewLogoChar');
        const subEl = document.getElementById('sidePreviewLogoSub');
        const bannerTextEl = document.getElementById('sidePreviewBannerText');
        const displayName = bName || 'Your Business Name';
        if (titleEl) titleEl.textContent = displayName;
        if (charEl) charEl.textContent = bName ? bName.charAt(0).toUpperCase() : 'B';
        if (subEl) subEl.textContent = bName ? bName.split(' ')[0].substring(0, 4).toUpperCase() : 'LOGO';
        if (bannerTextEl) bannerTextEl.textContent = bName || 'Business Showcase';

        const verifiedBadge = document.getElementById('sidePreviewVerifiedBadge');
        if (verifiedBadge) {
            verifiedBadge.classList.toggle('d-none', !addon1 && planName === 'Free Listing');
        }

        const catEl = document.getElementById('sidePreviewCategory');
        const sideCatParts = [bSub, bCat].filter(Boolean);
        if (catEl) catEl.textContent = sideCatParts.length ? sideCatParts.join(' • ') : 'Category not selected';

        const taglineEl = document.getElementById('sidePreviewTagline');
        if (taglineEl) taglineEl.textContent = tagline || 'Short business summary will appear here.';

        const descEl = document.getElementById('sidePreviewDesc');
        if (descEl) descEl.textContent = bDesc || 'Detailed business description will appear here.';

        // Highlights, Services, Awards badges & chips
        const hlItems = getStep3Values('#highlightsContainer input[name="features[]"]');
        const srvItems = getStep3Values('#servicesContainer input[name="services[]"]');
        const awItems = getStep3Values('#awardsContainer input[name="awards[]"]');

        const updateCountBadge = (id, count) => {
            const b = document.getElementById(id);
            if (!b) return;
            b.textContent = count;
            b.classList.toggle('d-none', count === 0);
        };
        updateCountBadge('step3ServicesBadge', srvItems.length);
        updateCountBadge('step3HighlightsBadge', hlItems.length);
        updateCountBadge('step3AwardsBadge', awItems.length);

        const hlContainer = document.getElementById('sidePreviewHighlights');
        if (hlContainer) {
            hlContainer.innerHTML = '';
            hlItems.slice(0, 5).forEach(text => {
                const span = document.createElement('span');
                span.className = 'badge bg-light text-dark border fw-normal';
                span.style.fontSize = '0.68rem';
                span.textContent = '✓ ' + text;
                hlContainer.appendChild(span);
            });
            if (hlItems.length === 0) {
                hlContainer.innerHTML = '<span class="text-muted" style="font-size: 0.7rem;">No highlights added yet</span>';
            }
        }

        const srvContainer = document.getElementById('sidePreviewServices');
        if (srvContainer) {
            srvContainer.innerHTML = '';
            srvItems.slice(0, 4).forEach(text => {
                const span = document.createElement('span');
                span.className = 'badge bg-primary-subtle text-primary border border-primary-subtle fw-normal';
                span.style.fontSize = '0.66rem';
                span.textContent = text;
                srvContainer.appendChild(span);
            });
            srvContainer.classList.toggle('d-none', srvItems.length === 0);
        }

        const awContainer = document.getElementById('sidePreviewAwards');
        if (awContainer) {
            awContainer.innerHTML = '';
            awItems.slice(0, 4).forEach(text => {
                const span = document.createElement('span');
                span.className = 'badge bg-warning-subtle text-dark border border-warning-subtle fw-normal';
                span.style.fontSize = '0.66rem';
                span.textContent = '★ ' + text;
                awContainer.appendChild(span);
            });
            awContainer.classList.toggle('d-none', awItems.length === 0);
        }

        if (currentStep === 7) {
            syncStep7Preview();
        }

        const yearEl = document.getElementById('sidePreviewYear');
        if (yearEl) yearEl.textContent = bYear;

        const empEl = document.getElementById('sidePreviewEmployees');
        if (empEl) empEl.textContent = bEmp;

        const locParts = [area, city, state].filter(Boolean);
        const locEl = document.getElementById('sidePreviewLocation');
        if (locEl) locEl.textContent = locParts.length ? locParts.join(', ') : '-';

        const phoneEl = document.getElementById('sidePreviewPhone');
        if (phoneEl) phoneEl.textContent = phone ? ('+91 ' + phone) : '-';

        const emailEl = document.getElementById('sidePreviewEmail');
        if (emailEl) emailEl.textContent = email || '-';

        const webBtn = document.getElementById('sidePreviewWebsiteBtn');
        if (webBtn) webBtn.classList.toggle('d-none', !website);

        const waBtn = document.getElementById('sidePreviewWhatsappBtn');
        if (waBtn) waBtn.classList.toggle('d-none', !whatsapp);

        const planEl = document.getElementById('sidePreviewPlan');
        if (planEl) planEl.textContent = planName;

        const totalEl = document.getElementById('sidePreviewTotal');
        if (totalEl) totalEl.textContent = summaryTotal;
    }

    function selectType(type, element) {
        document.querySelectorAll('.type-select-card').forEach(c => {
            c.classList.remove('selected');
            const radio = c.querySelector('input[type="radio"]');
            if (radio) radio.checked = false;
        });
        element.classList.add('selected');
        const r = element.querySelector('input[type="radio"]');
        if (r) r.checked = true;
        document.getElementById('inputListingType').value = type;
        syncSidePreview();
    }

    function addServiceRow() {
        const container = document.getElementById('servicesContainer');
        const div = document.createElement('div');
        div.className = 'input-group input-group-sm';
        div.innerHTML = `
            <span class="input-group-text bg-light text-primary"><i class="fa-solid fa-briefcase"></i></span>
            <input type="text" name="services[]" class="form-control" placeholder="e.g. Digital Marketing Training, Software Consulting">
            <button class="btn btn-outline-danger" type="button" onclick="this.parentElement.remove(); syncSidePreview();"><i class="fa-solid fa-trash"></i></button>
        `;
        container.appendChild(div);
        syncSidePreview();
    }

    function addHighlightRow() {
        const container = document.getElementById('highlightsContainer');
        const div = document.createElement('div');
        div.className = 'input-group input-group-sm';
        div.innerHTML = `
            <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-plus"></i></span>
            <input type="text" name="features[]" class="form-control" placeholder="Enter feature highlight...">
            <button class="btn btn-outline-danger" type="button" onclick="this.parentElement.remove(); syncSidePreview();"><i class="fa-solid fa-trash"></i></button>
        `;
        container.appendChild(div);
        syncSidePreview();
    }

    function addAwardRow() {
        const container = document.getElementById('awardsContainer');
        const div = document.createElement('div');
        div.className = 'input-group input-group-sm';
        div.innerHTML = `
            <span class="input-group-text bg-light text-warning"><i class="fa-solid fa-award"></i></span>
            <input type="text" name="awards[]" class="form-control" placeholder="e.g. Best Training Institute Award 2025, ISO 9001 Certified">
            <button class="btn btn-outline-danger" type="button" onclick="this.parentElement.remove(); syncSidePreview();"><i class="fa-solid fa-trash"></i></button>
        `;
        container.appendChild(div);
        syncSidePreview();
    }

    function selectPlan(name, price, element) {
        document.querySelectorAll('.pricing-plan-card').forEach(p => {
            p.classList.remove('selected');
            const r = p.querySelector('input[type="radio"]');
            if (r) r.checked = false;
            const btn = p.querySelector('.btn-plan-action');
            if (btn) {
                btn.textContent = 'Select Plan';
                btn.removeAttribute('style');
            }
        });

        element.classList.add('selected');
        const r = element.querySelector('input[type="radio"]');
        if (r) r.checked = true;
        const btn = element.querySelector('.btn-plan-action');
        if (btn) {
            btn.textContent = 'Selected ✓';
            btn.removeAttribute('style');
        }

        document.getElementById('inputPlanName').value = name;
        document.getElementById('inputPlanPrice').value = price.toFixed(2);
        updateSummary();
    }

    let currentCoupon = null;

    function updateSummary() {
        const planName = document.getElementById('inputPlanName').value;
        const planPrice = parseFloat(document.getElementById('inputPlanPrice').value) || 0;
        const addon1 = document.getElementById('addon1')?.checked || false;
        const addon2 = document.getElementById('addon2')?.checked || false;

        document.getElementById('summaryPlanText').textContent = planName + ' (1 Year)';
        document.getElementById('summaryPlanPrice').textContent = '₹' + planPrice.toLocaleString('en-IN');

        let subtotal = planPrice;
        if (addon1) subtotal += 499;
        if (addon2) subtotal += 299;

        const badgeRow = document.getElementById('summaryBadgeRow');
        if (badgeRow) badgeRow.style.display = addon1 ? 'flex' : 'none';

        const imagesRow = document.getElementById('summaryImagesRow');
        if (imagesRow) imagesRow.style.display = addon2 ? 'flex' : 'none';

        const subtotalEl = document.getElementById('summarySubtotalPrice');
        if (subtotalEl) subtotalEl.textContent = '₹' + subtotal.toLocaleString('en-IN');

        const rawSubtotalInput = document.getElementById('inputRawSubtotal');
        if (rawSubtotalInput) rawSubtotalInput.value = subtotal.toFixed(2);

        // Re-evaluate discount if a coupon was applied
        let discountAmount = 0;
        if (currentCoupon) {
            if (subtotal < (currentCoupon.min_order_amount || 0)) {
                showCouponFeedback('Subtotal dropped below required ₹' + currentCoupon.min_order_amount + '. Coupon removed.', 'danger');
                removeCoupon(false);
            } else {
                if (currentCoupon.discount_type === 'percentage') {
                    discountAmount = Math.round((subtotal * currentCoupon.discount_value) / 100);
                } else {
                    discountAmount = Math.min(subtotal, currentCoupon.discount_value);
                }
            }
        }

        const discountRow = document.getElementById('summaryDiscountRow');
        const discountEl = document.getElementById('summaryDiscountPrice');
        const discountInput = document.getElementById('inputDiscountAmount');
        const couponInput = document.getElementById('inputCouponCode');

        if (discountAmount > 0 && currentCoupon) {
            if (discountRow) discountRow.style.display = 'flex';
            if (discountEl) discountEl.textContent = '-₹' + discountAmount.toLocaleString('en-IN');
            const summaryName = document.getElementById('summaryCouponName');
            if (summaryName) summaryName.textContent = currentCoupon.code;
            if (discountInput) discountInput.value = discountAmount.toFixed(2);
            if (couponInput) couponInput.value = currentCoupon.code;
        } else {
            if (discountRow) discountRow.style.display = 'none';
            if (discountInput) discountInput.value = '0.00';
            if (couponInput && !currentCoupon) couponInput.value = '';
        }

        const finalTotal = Math.max(0, subtotal - discountAmount);
        document.getElementById('summaryTotalPrice').textContent = '₹' + finalTotal.toLocaleString('en-IN');

        // Also update Step 7 preview summary
        const previewPlanName = document.getElementById('previewPlanName');
        if (previewPlanName) previewPlanName.textContent = planName + ' (1 Year)';
        const previewTotal = document.getElementById('previewPlanTotal');
        if (previewTotal) previewTotal.textContent = '₹' + finalTotal.toLocaleString('en-IN');
        
        let addonsDesc = [];
        if (addon1) addonsDesc.push('Verified Business Badge (+₹499)');
        if (addon2) addonsDesc.push('Additional Gallery Images (+₹299)');
        const previewAddons = document.getElementById('previewPlanAddons');
        if (previewAddons) {
            previewAddons.textContent = addonsDesc.length ? 'Add-ons: ' + addonsDesc.join(', ') : 'No optional add-ons selected';
        }

        const previewDiscountRow = document.getElementById('previewDiscountRow');
        if (previewDiscountRow) {
            if (discountAmount > 0 && currentCoupon) {
                previewDiscountRow.style.display = 'block';
                const previewDiscAmount = document.getElementById('previewDiscountAmount');
                if (previewDiscAmount) previewDiscAmount.textContent = '-₹' + discountAmount.toLocaleString('en-IN') + ' (' + currentCoupon.code + ')';
            } else {
                previewDiscountRow.style.display = 'none';
            }
        }
        syncSidePreview();
    }

    function quickApplyCoupon(code) {
        const input = document.getElementById('couponCodeInput');
        if (input) {
            input.value = code;
            applyCoupon();
        }
    }

    async function applyCoupon() {
        const input = document.getElementById('couponCodeInput');
        const btn = document.getElementById('btnApplyCoupon');
        const code = input ? input.value.trim().toUpperCase() : '';

        if (!code) {
            showCouponFeedback('Please enter a coupon code.', 'danger');
            return;
        }

        const planPrice = parseFloat(document.getElementById('inputPlanPrice')?.value) || 0;
        const addon1 = document.getElementById('addon1')?.checked || false;
        const addon2 = document.getElementById('addon2')?.checked || false;
        let subtotal = planPrice + (addon1 ? 499 : 0) + (addon2 ? 299 : 0);

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
        }

        try {
            const response = await fetch("{{ route('coupons.validate') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    code: code,
                    total: subtotal,
                    context: 'business_listing'
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                currentCoupon = {
                    code: data.code,
                    discount_type: data.discount_type,
                    discount_value: data.discount_value,
                    min_order_amount: data.min_order_amount,
                    discount_amount: data.discount_amount
                };
                showCouponFeedback('✓ ' + data.message, 'success');
                updateSummary();
            } else {
                showCouponFeedback('✕ ' + (data.message || 'Invalid coupon code.'), 'danger');
            }
        } catch (err) {
            showCouponFeedback('✕ Failed to validate coupon. Please try again.', 'danger');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Apply';
            }
        }
    }

    function removeCoupon(clearFeedback = true) {
        currentCoupon = null;
        const input = document.getElementById('couponCodeInput');
        if (input) input.value = '';
        if (clearFeedback) {
            showCouponFeedback('Coupon removed.', 'info');
            setTimeout(() => {
                const feedback = document.getElementById('couponFeedback');
                if (feedback) feedback.style.display = 'none';
            }, 2000);
        }
        updateSummary();
    }

    function showCouponFeedback(msg, type) {
        const feedback = document.getElementById('couponFeedback');
        if (!feedback) return;
        feedback.className = 'small mt-1 text-' + (type === 'danger' ? 'danger' : (type === 'success' ? 'success fw-semibold' : 'muted'));
        feedback.innerHTML = msg;
        feedback.style.display = 'block';
    }

    // ==========================================
    // MEDIA & GALLERY FILE UPLOAD HANDLERS
    // ==========================================
    const uploadApiUrl = "{{ route('seller.media.upload') }}";
    const csrfToken = "{{ csrf_token() }}";

    function uploadFileAjax(file, type, onSuccess, onError, onProgress) {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('type', type);
        formData.append('_token', csrfToken);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', uploadApiUrl, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        if (onProgress && xhr.upload) {
            xhr.upload.onprogress = function(e) {
                if (e.lengthComputable) {
                    const percent = Math.round((e.loaded / e.total) * 100);
                    onProgress(percent);
                }
            };
        }

        xhr.onload = function() {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const res = JSON.parse(xhr.responseText);
                    if (res.success) {
                        if (onSuccess) onSuccess(res);
                        return;
                    }
                } catch(e) {}
            }
            if (onError) onError(xhr.statusText || 'Upload failed');
        };

        xhr.onerror = function() {
            if (onError) onError('Network error occurred during upload');
        };

        xhr.send(formData);
    }

    // Track selected / uploaded media sources cleanly for Step 4, Side Preview, and Step 7 Preview
    let currentLogoPreviewUrl = '';
    let currentCoverPreviewUrl = '';
    let galleryItems = [];
    let gallerySeq = 0;
    let currentVideoPreviewSrc = '';

    function syncMediaPreviews() {
        // 1. Logo in Step 4, Side Preview & Step 7
        const logoSrc = currentLogoPreviewUrl || (document.getElementById('inputThumbnailUrl')?.value || '').trim();
        const badgeImg = document.getElementById('badgePreviewImg');
        const badgeFallback = document.getElementById('badgeDefaultPlaceholder');
        if (badgeImg && logoSrc) {
            badgeImg.src = logoSrc;
            badgeImg.classList.remove('d-none');
            if (badgeFallback) badgeFallback.classList.add('d-none');
        }
        const sideLogo = document.getElementById('sidePreviewLogoImg');
        const sideFallback = document.getElementById('sidePreviewLogoFallback');
        if (sideLogo) {
            if (logoSrc) sideLogo.src = logoSrc;
            sideLogo.classList.toggle('d-none', !logoSrc);
        }
        if (sideFallback) sideFallback.classList.toggle('d-none', !!logoSrc);

        const step7Logo = document.getElementById('previewLogoImg');
        const step7Fallback = document.getElementById('previewLogoFallback');
        if (step7Logo) {
            if (logoSrc) step7Logo.src = logoSrc;
            step7Logo.classList.toggle('d-none', !logoSrc);
        }
        if (step7Fallback) step7Fallback.classList.toggle('d-none', !!logoSrc);

        const step7PhotoLogoWrap = document.getElementById('step7PhotoLogoWrap');
        const step7PhotoLogoImg = document.getElementById('step7PhotoLogoImg');
        if (step7PhotoLogoWrap && step7PhotoLogoImg) {
            if (logoSrc) step7PhotoLogoImg.src = logoSrc;
            step7PhotoLogoWrap.classList.toggle('d-none', !logoSrc);
        }

        // 2. Cover Banner in Side Preview & Step 7
        const coverSrc = currentCoverPreviewUrl || (document.getElementById('inputCoverUrl')?.value || '').trim();
        const defaultBanner = 'https://images.unsplash.com/photo-1531482615713-2afd69097998?w=800';
        const effectiveCover = coverSrc || defaultBanner;

        const bannerBox = document.getElementById('bannerPreviewBox');
        if (bannerBox) {
            bannerBox.style.background = coverSrc
                ? "linear-gradient(rgba(0,0,0,0.35), rgba(0,0,0,0.65)), url('" + coverSrc + "') center/cover"
                : "linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.7)), url('" + defaultBanner + "') center/cover";
        }
        const sideBanner = document.getElementById('sidePreviewBanner');
        if (sideBanner) {
            sideBanner.style.background = coverSrc
                ? "linear-gradient(rgba(15, 23, 42, 0.35), rgba(15, 23, 42, 0.72)), url('" + coverSrc + "') center/cover"
                : "linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.78)), url('" + defaultBanner + "') center/cover";
        }
        const previewBannerBox = document.getElementById('previewBannerBox');
        if (previewBannerBox) {
            previewBannerBox.style.background = coverSrc
                ? "linear-gradient(rgba(0,0,0,0.35), rgba(0,0,0,0.65)), url('" + effectiveCover + "') center/cover"
                : "linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.72)), url('" + defaultBanner + "') center/cover";
        }
        const step7PhotoBannerWrap = document.getElementById('step7PhotoBannerWrap');
        const step7PhotoBannerImg = document.getElementById('step7PhotoBannerImg');
        if (step7PhotoBannerWrap && step7PhotoBannerImg) {
            if (coverSrc) step7PhotoBannerImg.src = coverSrc;
            step7PhotoBannerWrap.classList.toggle('d-none', !coverSrc);
        }

        // 3. Gallery strip (Side Preview) & Photos grid (Step 7)
        const mediaBox = document.getElementById('sidePreviewMediaBox');
        const strip = document.getElementById('sidePreviewGalleryStrip');
        const grid = document.getElementById('step7PreviewGalleryGrid');
        const videoVal = (document.getElementById('inputVideoUrl')?.value || '').trim();
        const videoFieldVal = (document.getElementById('inputVideoUrlField')?.value || '').trim();
        const hasVideo = !!(currentVideoPreviewSrc || videoVal || videoFieldVal);

        if (strip) {
            strip.innerHTML = '';
            galleryItems.forEach(item => {
                const miniImg = document.createElement('img');
                miniImg.src = item.previewSrc || item.url;
                miniImg.className = 'rounded border object-fit-cover';
                miniImg.style.width = '36px';
                miniImg.style.height = '28px';
                strip.appendChild(miniImg);
            });
        }

        const videoBadge = document.getElementById('sidePreviewVideoBadge');
        if (videoBadge) videoBadge.classList.toggle('d-none', !hasVideo);
        if (mediaBox) mediaBox.classList.toggle('d-none', galleryItems.length === 0 && !hasVideo);

        if (grid) {
            grid.innerHTML = '';
            galleryItems.forEach(item => {
                const wrap = document.createElement('div');
                wrap.className = 'rounded-3 border overflow-hidden';
                wrap.style.width = '88px';
                wrap.style.height = '64px';
                const img = document.createElement('img');
                img.src = item.previewSrc || item.url;
                img.alt = 'Gallery image';
                img.className = 'w-100 h-100 object-fit-cover';
                wrap.appendChild(img);
                grid.appendChild(wrap);
            });
        }

        const srvBadge7 = document.getElementById('step7ServicesBadge');
        if (srvBadge7) {
            const srvCount = getStep3Values('#servicesContainer input[name="services[]"]').length;
            srvBadge7.textContent = srvCount;
            srvBadge7.classList.toggle('d-none', srvCount === 0);
        }

        const photosBadge7 = document.getElementById('step7PhotosBadge');
        const photoTotal = (logoSrc ? 1 : 0) + (coverSrc ? 1 : 0) + galleryItems.length + (hasVideo ? 1 : 0);
        if (photosBadge7) {
            photosBadge7.textContent = photoTotal;
            photosBadge7.classList.toggle('d-none', photoTotal === 0);
        }

        const quickWrap = document.getElementById('previewQuickGalleryWrap');
        const quickStrip = document.getElementById('previewQuickGalleryStrip');
        if (quickWrap && quickStrip) {
            quickStrip.innerHTML = '';
            galleryItems.forEach(item => {
                const img = document.createElement('img');
                img.src = item.previewSrc || item.url;
                img.alt = 'Uploaded photo';
                img.className = 'rounded border object-fit-cover';
                img.style.width = '68px';
                img.style.height = '50px';
                quickStrip.appendChild(img);
            });
            quickWrap.classList.toggle('d-none', galleryItems.length === 0);
        }

        const noPhotosMsg = document.getElementById('step7NoPhotosMsg');
        if (noPhotosMsg) {
            const hasAnyPhoto = !!(logoSrc || coverSrc || galleryItems.length > 0);
            noPhotosMsg.classList.toggle('d-none', hasAnyPhoto);
        }

        // 4. Video in Step 7 Photos tab
        const step7VideoBox = document.getElementById('step7PreviewVideoBox');
        const step7VideoPlayer = document.getElementById('step7PreviewVideoPlayer');
        const step7VideoUrlText = document.getElementById('step7PreviewVideoUrlText');
        if (step7VideoBox) {
            step7VideoBox.classList.toggle('d-none', !hasVideo);
            if (step7VideoPlayer) {
                if (currentVideoPreviewSrc) {
                    step7VideoPlayer.src = currentVideoPreviewSrc;
                    step7VideoPlayer.classList.remove('d-none');
                } else {
                    step7VideoPlayer.classList.add('d-none');
                }
            }
            if (step7VideoUrlText) {
                const urlText = videoFieldVal || videoVal;
                if (urlText && !currentVideoPreviewSrc) {
                    step7VideoUrlText.textContent = urlText;
                    step7VideoUrlText.classList.remove('d-none');
                } else {
                    step7VideoUrlText.classList.add('d-none');
                }
            }
        }
    }

    // 1. Thumbnail / Business Logo
    function handleThumbnailSelect(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        const reader = new FileReader();
        reader.onload = function(e) {
            currentLogoPreviewUrl = e.target.result;
            const previewImg = document.getElementById('badgePreviewImg');
            const defaultPlaceholder = document.getElementById('badgeDefaultPlaceholder');
            if (previewImg) {
                previewImg.src = e.target.result;
                previewImg.classList.remove('d-none');
            }
            if (defaultPlaceholder) defaultPlaceholder.classList.add('d-none');
            syncMediaPreviews();
        };
        reader.readAsDataURL(file);

        const uploadText = document.getElementById('badgeUploadText');
        const uploadSub = document.getElementById('badgeUploadSubtext');
        const uploadIcon = document.getElementById('badgeUploadIcon');
        if (uploadText) uploadText.innerHTML = '<span class="text-primary"><i class="fa-solid fa-spinner fa-spin me-1"></i> Uploading ' + file.name + '...</span>';

        uploadFileAjax(file, 'thumbnail', function(res) {
            if (uploadText) uploadText.innerHTML = '<span class="text-success"><i class="fa-solid fa-circle-check me-1"></i> Logo Ready: ' + file.name + '</span>';
            if (uploadSub) uploadSub.textContent = (file.size / 1024).toFixed(1) + ' KB • Click to change';
            if (uploadIcon) uploadIcon.className = 'fa-solid fa-circle-check text-success fs-4 mb-1';
            document.getElementById('inputThumbnailUrl').value = res.url;
            currentLogoPreviewUrl = currentLogoPreviewUrl || res.url;
            syncMediaPreviews();
        }, function(err) {
            if (uploadText) uploadText.innerHTML = '<span class="text-primary"><i class="fa-solid fa-circle-check me-1"></i> Logo Selected: ' + file.name + '</span>';
            if (uploadSub) uploadSub.textContent = (file.size / 1024).toFixed(1) + ' KB • Ready for save';
        });
    }

    // 2. Cover Banner
    function handleCoverSelect(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        const reader = new FileReader();
        reader.onload = function(e) {
            currentCoverPreviewUrl = e.target.result;
            syncMediaPreviews();
        };
        reader.readAsDataURL(file);

        const sub = document.getElementById('bannerSubtext');
        if (sub) sub.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Uploading ' + file.name + '...';

        uploadFileAjax(file, 'cover', function(res) {
            if (sub) sub.innerHTML = '<i class="fa-solid fa-circle-check text-success me-1"></i> Custom Banner Ready: ' + file.name;
            document.getElementById('inputCoverUrl').value = res.url;
            currentCoverPreviewUrl = currentCoverPreviewUrl || res.url;
            syncMediaPreviews();
        }, function(err) {
            if (sub) sub.innerHTML = '<i class="fa-solid fa-check text-success me-1"></i> Banner Selected: ' + file.name;
        });
    }

    function clearBannerImage() {
        const input = document.getElementById('inputCoverFile');
        if (input) input.value = '';
        document.getElementById('inputCoverUrl').value = '';
        currentCoverPreviewUrl = '';
        syncMediaPreviews();
        const sub = document.getElementById('bannerSubtext');
        if (sub) sub.textContent = 'Cover Banner Preview • Click anywhere to upload';
    }

    // 3. Gallery Multi-files
    let galleryList = [];
    function handleGallerySelect(input) {
        if (!input.files || input.files.length === 0) return;
        const container = document.getElementById('galleryContainer');
        const addBtn = container.querySelector('.border-dashed');

        Array.from(input.files).forEach(file => {
            const itemId = ++gallerySeq;
            const entry = { id: itemId, url: '', previewSrc: '' };
            galleryItems.push(entry);

            const reader = new FileReader();
            reader.onload = function(e) {
                entry.previewSrc = e.target.result;
                const itemDiv = document.createElement('div');
                itemDiv.className = 'rounded-2 border overflow-hidden position-relative';
                itemDiv.style.width = '70px';
                itemDiv.style.height = '50px';
                itemDiv.dataset.galleryId = String(itemId);
                itemDiv.innerHTML = `
                    <img src="${e.target.result}" class="w-100 h-100 object-fit-cover">
                    <span class="position-absolute top-0 end-0 bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" 
                          style="width: 16px; height: 16px; font-size: 0.55rem; cursor: pointer; margin: 2px;"
                          onclick="removeGalleryItem(${itemId}, this.parentElement)" title="Remove">&times;</span>
                `;
                container.insertBefore(itemDiv, addBtn);
                syncMediaPreviews();
            };
            reader.readAsDataURL(file);

            uploadFileAjax(file, 'gallery', function(res) {
                entry.url = res.url;
                galleryList = galleryItems.map(i => i.url).filter(Boolean);
                updateGalleryJson();
                syncMediaPreviews();
            });
        });
    }

    function removeGalleryItem(itemId, element) {
        if (element) element.remove();
        galleryItems = galleryItems.filter(i => i.id !== itemId);
        galleryList = galleryItems.map(i => i.url).filter(Boolean);
        updateGalleryJson();
        syncMediaPreviews();
    }

    function updateGalleryJson() {
        document.getElementById('inputGalleryJson').value = JSON.stringify(galleryList);
    }

    // 4. Video Upload
    function handleVideoSelect(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        currentVideoPreviewSrc = URL.createObjectURL(file);
        const player = document.getElementById('videoPreviewPlayer');
        const placeholder = document.getElementById('videoPreviewPlaceholder');
        if (player) {
            player.src = currentVideoPreviewSrc;
            player.classList.remove('d-none');
        }
        if (placeholder) placeholder.classList.add('d-none');

        const uploadText = document.getElementById('videoUploadText');
        const uploadSub = document.getElementById('videoUploadSubtext');
        const uploadIcon = document.getElementById('videoUploadIcon');
        const sizeMb = (file.size / (1024 * 1024)).toFixed(1);

        if (uploadText) uploadText.innerHTML = '<span class="text-primary"><i class="fa-solid fa-spinner fa-spin me-1"></i> Uploading ' + file.name + ' (' + sizeMb + ' MB)...</span>';

        uploadFileAjax(file, 'video', function(res) {
            if (uploadText) uploadText.innerHTML = '<span class="text-success"><i class="fa-solid fa-circle-check me-1"></i> Video Ready: ' + file.name + '</span>';
            if (uploadSub) uploadSub.textContent = sizeMb + ' MB • Uploaded successfully';
            if (uploadIcon) uploadIcon.className = 'fa-solid fa-circle-check text-success fs-4 mb-1';
            document.getElementById('inputVideoUrl').value = res.url;
            const urlField = document.getElementById('inputVideoUrlField');
            if (urlField) urlField.value = res.url;
            syncMediaPreviews();
        }, function(err) {
            if (uploadText) uploadText.innerHTML = '<span class="text-primary"><i class="fa-solid fa-circle-check me-1"></i> Video Selected: ' + file.name + '</span>';
            if (uploadSub) uploadSub.textContent = sizeMb + ' MB • Ready for save';
        }, function(progress) {
            if (uploadSub) uploadSub.textContent = 'Uploading: ' + progress + '% (' + sizeMb + ' MB)';
        });

        syncMediaPreviews();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const formEl = document.getElementById('listingWizardForm');
        if (formEl) {
            formEl.addEventListener('input', syncSidePreview);
            formEl.addEventListener('change', syncSidePreview);
        }
        const videoUrlField = document.getElementById('inputVideoUrlField');
        if (videoUrlField) {
            videoUrlField.addEventListener('input', syncMediaPreviews);
        }
        syncSidePreview();
        syncStep7Preview();
    });
</script>
@endsection
