@extends('seller.layouts.seller')

@section('title', 'Bulk CSV Upload - Courses, Services & Products')

@section('content')
@php
    $sampleSchemas = [
        'courses' => [
            'required' => ['title'],
            'columns'  => ['title', 'category', 'level', 'language', 'price', 'discount_price', 'access_type', 'is_free', 'certificate_included', 'short_description', 'description', 'img_url', 'thumbnail', 'video_url'],
            'headers'  => ['title', 'category', 'level', 'language', 'price', 'discount_price', 'access_type', 'is_free', 'img_url', 'short_description'],
            'samples'  => [
                ['Python Automation Bootcamp', 'Programming', 'Beginner', 'English', '4999', '2999', 'lifetime', '0', 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?w=800', 'Hands-on Python scripting & automation projects.'],
                ['Digital Marketing Mastery 2026', 'Marketing', 'All Levels', 'Hindi, English', '3999', '1999', 'lifetime', '0', 'https://images.unsplash.com/photo-1533750349088-cd871a92f312?w=800', 'Complete SEO, Meta Ads & Google Ads training.'],
            ],
        ],
        'services' => [
            'required' => ['title'],
            'columns'  => ['title', 'category', 'package_name', 'delivery_days', 'price', 'tags', 'short_description', 'description', 'buyer_requirements', 'img_url', 'thumbnail'],
            'headers'  => ['title', 'category', 'package_name', 'delivery_days', 'price', 'tags', 'img_url', 'short_description'],
            'samples'  => [
                ['SEO Website Audit & Setup', 'Digital Marketing', 'Standard Package', '5', '3499', 'seo, audit, google-ranking', 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800', 'Complete technical SEO audit and keyword strategy.'],
                ['Institute Landing Page Design', 'Web Development', 'Starter Package', '7', '5999', 'website, landing-page', 'https://images.unsplash.com/photo-1551434678-e076c223a692?w=800', 'Mobile-responsive admissions landing page setup.'],
            ],
        ],
        'products' => [
            'required' => ['title'],
            'columns'  => ['title', 'category', 'product_type', 'price', 'mrp', 'stock_quantity', 'sku', 'weight_grams', 'shipping_details', 'description', 'img_url', 'thumbnail'],
            'headers'  => ['title', 'category', 'product_type', 'price', 'mrp', 'stock_quantity', 'sku', 'img_url', 'description'],
            'samples'  => [
                ['Complete UPSC Polity Notes PDF', 'Study Material', 'Digital', '299', '599', '999', 'SKU-UPSC-001', 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=800', 'Exam-ready notes with mind maps and chapter summaries.'],
                ['JEE Physics Formula Handbook', 'Books', 'Physical', '449', '699', '40', 'SKU-JEE-PHY', 'https://images.unsplash.com/photo-1518455027359-f3f8164ba6bd?w=800', 'Printed spiral-bound formula book for JEE prep.'],
            ],
        ],
    ];
    $schema = $sampleSchemas[$activeType] ?? $sampleSchemas['courses'];
@endphp

<div class="container-fluid px-0">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold text-dark mb-1">
                <i class="fa-solid fa-file-csv text-primary me-2"></i>Bulk CSV Upload (Courses, Services &amp; Products)
            </h1>
            <p class="text-muted small mb-0">
                Upload a <strong>.csv</strong> file only to bulk-submit Courses, Services, or Products for Super Admin approval.
            </p>
        </div>
        <a href="{{ route('seller.dashboard') }}" class="btn btn-outline-secondary btn-sm px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <!-- Category Selector Tabs & Sample CSV Download -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="nav nav-pills gap-2">
                    <a href="{{ route('seller.bulk-import.index', ['type' => 'courses']) }}"
                       class="nav-link rounded-pill px-4 fw-bold {{ $activeType === 'courses' ? 'active' : 'bg-light text-secondary border' }}">
                        <i class="fa-solid fa-graduation-cap me-1.5"></i> Bulk Add Courses
                    </a>
                    <a href="{{ route('seller.bulk-import.index', ['type' => 'services']) }}"
                       class="nav-link rounded-pill px-4 fw-bold {{ $activeType === 'services' ? 'active bg-success text-white' : 'bg-light text-secondary border' }}">
                        <i class="fa-solid fa-handshake-angle me-1.5"></i> Bulk Add Services
                    </a>
                    <a href="{{ route('seller.bulk-import.index', ['type' => 'products']) }}"
                       class="nav-link rounded-pill px-4 fw-bold {{ $activeType === 'products' ? 'active bg-danger text-white' : 'bg-light text-secondary border' }}">
                        <i class="fa-solid fa-box-open me-1.5"></i> Bulk Add Products
                    </a>
                </div>
                <a href="{{ route('seller.bulk-import.template', $activeType) }}" class="btn btn-sm btn-primary fw-bold px-3">
                    <i class="fa-solid fa-download me-1"></i> Download Sample {{ ucfirst($activeType) }} CSV
                </a>
            </div>
        </div>
    </div>

    <!-- Sample CSV Columns & Example Data -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0 fs-6">
                    <i class="fa-solid fa-table-columns text-primary me-2"></i>Sample CSV Column Titles &amp; Format ({{ ucfirst($activeType) }})
                </h5>
                <small class="text-muted">Your CSV first row must use these column names. <code>title</code> is required; all other columns are optional.</small>
            </div>
            <a href="{{ route('seller.bulk-import.template', $activeType) }}" class="btn btn-sm btn-outline-primary fw-semibold">
                <i class="fa-solid fa-file-csv me-1"></i> Download Sample CSV File
            </a>
        </div>
        <div class="card-body p-4">
            <div class="mb-3">
                <div class="small fw-bold text-dark mb-2">Accepted Column Titles:</div>
                <div class="d-flex flex-wrap gap-1.5">
                    @foreach($schema['columns'] as $col)
                        @if(in_array($col, $schema['required'], true))
                            <span class="badge bg-primary text-white font-monospace px-2 py-1">{{ $col }} * (Required)</span>
                        @else
                            <span class="badge bg-light text-dark border font-monospace px-2 py-1">{{ $col }}</span>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="small fw-bold text-dark mb-2">Sample CSV Preview:</div>
            <div class="table-responsive border rounded-3">
                <table class="table table-sm table-bordered mb-0 small align-middle">
                    <thead class="table-light font-monospace" style="font-size: 0.74rem;">
                        <tr>
                            @foreach($schema['headers'] as $h)
                                <th class="px-2 py-2">{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody style="font-size: 0.78rem;">
                        @foreach($schema['samples'] as $sampleRow)
                            <tr>
                                @foreach($sampleRow as $cell)
                                    <td class="px-2 py-1.5 text-secondary">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Strictly CSV Upload Form -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom px-4 py-3">
            <h5 class="fw-bold text-dark mb-0 fs-6">
                <i class="fa-solid fa-cloud-arrow-up text-success me-2"></i>Upload {{ ucfirst($activeType) }} CSV File
            </h5>
        </div>
        <form action="{{ route('seller.bulk-import.store', $activeType) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body p-4">
                <div class="alert alert-warning border-warning-subtle small py-2 px-3 mb-3">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    <strong>CSV Only:</strong> Only <code>.csv</code> files are accepted (max 5 MB). Excel (<code>.xlsx</code>, <code>.xls</code>), PDF, TXT, Word, or other file types will be rejected.
                </div>

                <label for="bulkCsvFileInput" class="form-label fw-bold text-dark small">
                    Select {{ ucfirst($activeType) }} CSV File (<code>.csv</code>) <span class="text-danger">*</span>
                </label>
                <input type="file"
                       name="csv_file"
                       id="bulkCsvFileInput"
                       class="form-control @error('csv_file') is-invalid @enderror"
                       accept=".csv,text/csv"
                       required
                       onchange="validateCsvOnlyFile(this)">
                @error('csv_file')
                    <div class="invalid-feedback d-block fw-semibold">{{ $message }}</div>
                @enderror
                <div id="csvClientError" class="text-danger small fw-semibold mt-1 d-none">
                    Invalid file selected. Only .csv files are accepted!
                </div>
            </div>
            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small text-muted">
                    <i class="fa-solid fa-clock text-warning me-1"></i>
                    Uploaded {{ $activeType }} start as <strong>Pending Approval</strong> until approved by Super Admin.
                </span>
                <button type="submit" class="btn btn-primary px-4 fw-bold" style="background-color: #0066ff;">
                    <i class="fa-solid fa-file-arrow-up me-1.5"></i> Upload CSV &amp; Submit
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function validateCsvOnlyFile(input) {
        const errBox = document.getElementById('csvClientError');
        if (!input || !input.files || input.files.length === 0) {
            errBox?.classList.add('d-none');
            return;
        }
        const fileName = (input.files[0].name || '').toLowerCase();
        if (!fileName.endsWith('.csv')) {
            errBox?.classList.remove('d-none');
            input.value = '';
        } else {
            errBox?.classList.add('d-none');
        }
    }
</script>
@endsection
