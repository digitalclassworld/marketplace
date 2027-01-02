@extends('seller.layouts.seller')

@section('title', 'Bulk CSV Upload - Courses, Services & Products')

@section('styles')
<style>
    .dc-bulk-header-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #e2e8f0;
        border-radius: 16px;
    }
    .dc-upload-dropzone {
        border: 2px dashed #cbd5e1;
        border-radius: 14px;
        background: #f8fafc;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .dc-upload-dropzone:hover,
    .dc-upload-dropzone.has-file {
        border-color: #0066ff;
        background: #eff6ff;
    }
    .dc-type-pill {
        border-radius: 999px;
        padding: 0.5rem 1.15rem;
        font-weight: 600;
        font-size: 0.85rem;
        transition: all 0.15s ease;
    }
</style>
@endsection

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
            'listRoute' => route('seller.courses.index'),
            'listLabel' => 'View All Courses',
        ],
        'services' => [
            'required' => ['title'],
            'columns'  => ['title', 'category', 'package_name', 'delivery_days', 'price', 'tags', 'short_description', 'description', 'buyer_requirements', 'img_url', 'thumbnail'],
            'headers'  => ['title', 'category', 'package_name', 'delivery_days', 'price', 'tags', 'img_url', 'short_description'],
            'samples'  => [
                ['SEO Website Audit & Setup', 'Digital Marketing', 'Standard Package', '5', '3499', 'seo, audit, google-ranking', 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=800', 'Complete technical SEO audit and keyword strategy.'],
                ['Institute Landing Page Design', 'Web Development', 'Starter Package', '7', '5999', 'website, landing-page', 'https://images.unsplash.com/photo-1551434678-e076c223a692?w=800', 'Mobile-responsive admissions landing page setup.'],
            ],
            'listRoute' => route('seller.services.index'),
            'listLabel' => 'View All Services',
        ],
        'products' => [
            'required' => ['title'],
            'columns'  => ['title', 'category', 'product_type', 'price', 'mrp', 'stock_quantity', 'sku', 'weight_grams', 'shipping_details', 'description', 'img_url', 'thumbnail'],
            'headers'  => ['title', 'category', 'product_type', 'price', 'mrp', 'stock_quantity', 'sku', 'img_url', 'description'],
            'samples'  => [
                ['Complete UPSC Polity Notes PDF', 'Study Material', 'Digital', '299', '599', '999', 'SKU-UPSC-001', 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=800', 'Exam-ready notes with mind maps and chapter summaries.'],
                ['JEE Physics Formula Handbook', 'Books', 'Physical', '449', '699', '40', 'SKU-JEE-PHY', 'https://images.unsplash.com/photo-1518455027359-f3f8164ba6bd?w=800', 'Printed spiral-bound formula book for JEE prep.'],
            ],
            'listRoute' => route('seller.products.index'),
            'listLabel' => 'View All Products',
        ],
    ];
    $schema = $sampleSchemas[$activeType] ?? $sampleSchemas['courses'];
    $previewRecords = $previewData['records'] ?? [];
@endphp

<div class="container-fluid px-0">
    <!-- Top Header & Type Switcher -->
    <div class="dc-bulk-header-card shadow-sm p-3 p-md-4 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div>
                <h1 class="h4 fw-bold text-dark mb-1">
                    <i class="fa-solid fa-file-csv text-primary me-2"></i>Bulk CSV Upload
                </h1>
                <p class="text-muted small mb-0">
                    Upload a <code>.csv</code> file, review all items, and submit them for Super Admin approval.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('seller.bulk-import.template', $activeType) }}" class="btn btn-outline-primary btn-sm fw-semibold px-3">
                    <i class="fa-solid fa-download me-1"></i> Sample {{ ucfirst($activeType) }} CSV
                </a>
                <a href="{{ route('seller.dashboard') }}" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
                </a>
            </div>
        </div>

        <div class="nav nav-pills gap-2 pt-2 border-top">
            <a href="{{ route('seller.bulk-import.index', ['type' => 'courses']) }}"
               class="nav-link dc-type-pill {{ $activeType === 'courses' ? 'active' : 'bg-white text-secondary border' }}">
                <i class="fa-solid fa-graduation-cap me-1.5"></i> Courses
            </a>
            <a href="{{ route('seller.bulk-import.index', ['type' => 'services']) }}"
               class="nav-link dc-type-pill {{ $activeType === 'services' ? 'active bg-success text-white' : 'bg-white text-secondary border' }}">
                <i class="fa-solid fa-handshake-angle me-1.5"></i> Services
            </a>
            <a href="{{ route('seller.bulk-import.index', ['type' => 'products']) }}"
               class="nav-link dc-type-pill {{ $activeType === 'products' ? 'active bg-danger text-white' : 'bg-white text-secondary border' }}">
                <i class="fa-solid fa-box-open me-1.5"></i> Products
            </a>
        </div>
    </div>

    <!-- STEP 1: TOP UPLOAD CARD (No scrolling required) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0 fs-6">
                    <i class="fa-solid fa-cloud-arrow-up text-primary me-2"></i>1. Upload {{ ucfirst($activeType) }} CSV File
                </h5>
                <small class="text-muted">Only <code>.csv</code> files are accepted (max 5 MB). Items will be previewed before submission.</small>
            </div>
            <span class="badge bg-light text-secondary border fw-semibold px-2.5 py-1.5">
                <i class="fa-solid fa-shield-check text-success me-1"></i> Review Before Submit
            </span>
        </div>

        <form action="{{ route('seller.bulk-import.store', $activeType) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="action" value="preview">
            <div class="card-body p-4">
                <label for="bulkCsvFileInput" class="dc-upload-dropzone w-100 p-4 text-center d-block" id="csvDropzoneLabel">
                    <div class="mb-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary" style="width: 48px; height: 48px;">
                            <i class="fa-solid fa-file-arrow-up fs-5"></i>
                        </span>
                    </div>
                    <div class="fw-bold text-dark mb-1" id="csvSelectedTitle">
                        Click to choose your {{ ucfirst($activeType) }} .csv file
                    </div>
                    <div class="text-muted small" id="csvSelectedSub">
                        Required column: <code>title</code> &bull; Excel (.xlsx/.xls), PDF, and other formats are rejected.
                    </div>
                    <input type="file"
                           name="csv_file"
                           id="bulkCsvFileInput"
                           class="d-none @error('csv_file') is-invalid @enderror"
                           accept=".csv,text/csv"
                           required
                           onchange="validateCsvOnlyFile(this)">
                </label>

                @error('csv_file')
                    <div class="invalid-feedback d-block fw-semibold mt-2">{{ $message }}</div>
                @enderror
                <div id="csvClientError" class="text-danger small fw-semibold mt-2 d-none">
                    Invalid file selected. Only .csv files are accepted!
                </div>
            </div>

            <div class="card-footer bg-white border-top px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small text-muted">
                    <i class="fa-solid fa-eye text-primary me-1"></i>
                    Next step: Review all parsed {{ $activeType }} on this page before final submission.
                </span>
                <button type="submit" class="btn btn-primary px-4 fw-bold rounded-3" style="background-color: #0066ff;">
                    <i class="fa-solid fa-magnifying-glass me-1.5"></i> Upload &amp; Review CSV
                </button>
            </div>
        </form>
    </div>

    <!-- STEP 2: REVIEW PARSED ITEMS BEFORE SUBMITTING -->
    @if(!empty($previewRecords))
        <div class="card border-0 shadow-sm rounded-4 mb-4 border-start border-4 border-primary">
            <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-0 fs-6">
                        <i class="fa-solid fa-list-check text-primary me-2"></i>2. Review {{ ucfirst($activeType) }} Before Submitting
                    </h5>
                    <small class="text-muted">
                        File: <strong>{{ $previewData['file_name'] ?? 'uploaded.csv' }}</strong> &bull;
                        {{ count($previewRecords) }} {{ count($previewRecords) === 1 ? 'item' : 'items' }} ready to review. Uncheck any row you don't want to submit.
                    </small>
                </div>
                <form action="{{ route('seller.bulk-import.store', $activeType) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="action" value="discard">
                    <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold">
                        <i class="fa-solid fa-xmark me-1"></i> Discard Preview
                    </button>
                </form>
            </div>

            <form action="{{ route('seller.bulk-import.store', $activeType) }}" method="POST">
                @csrf
                <input type="hidden" name="action" value="confirm">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                            <tr>
                                <th class="ps-4" style="width: 42px;">
                                    <input type="checkbox" class="form-check-input" id="selectAllPreviewRows" checked onchange="toggleAllPreviewCheckboxes(this)">
                                </th>
                                <th>#</th>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Details</th>
                                <th class="pe-4 text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($previewRecords as $idx => $row)
                                @php
                                    $thumb = $row['img_url'] ?? ($row['thumbnail'] ?? ($row['image_url'] ?? null));
                                    $priceVal = $row['discount_price'] ?? ($row['price'] ?? '0');
                                    $origVal = $row['price'] ?? ($row['mrp'] ?? '');
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <input type="checkbox" name="selected_indices[]" value="{{ $idx }}" class="form-check-input preview-row-checkbox" checked>
                                    </td>
                                    <td class="text-muted font-monospace">{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2.5">
                                            @if(!empty($thumb))
                                                <img src="{{ $thumb }}" alt="" class="rounded-2 border object-fit-cover" style="width: 42px; height: 32px;" onerror="this.style.display='none'">
                                            @endif
                                            <div>
                                                <div class="fw-bold text-dark">{{ $row['title'] }}</div>
                                                @if(!empty($row['short_description']))
                                                    <div class="text-muted text-truncate" style="max-width: 280px; font-size: 0.74rem;">{{ $row['short_description'] }}</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $row['category'] ?: 'General' }}</span>
                                    </td>
                                    <td class="font-monospace fw-semibold text-dark">
                                        @if(in_array(strtolower((string) ($row['is_free'] ?? '')), ['1', 'true', 'yes'], true))
                                            <span class="badge bg-success-subtle text-success">Free</span>
                                        @else
                                            ₹{{ $priceVal !== '' ? $priceVal : '0' }}
                                            @if($origVal !== '' && $origVal !== $priceVal)
                                                <span class="text-muted text-decoration-line-through ms-1" style="font-size: 0.72rem;">₹{{ $origVal }}</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="text-muted" style="font-size: 0.75rem;">
                                        @if($activeType === 'courses')
                                            {{ $row['level'] ?: 'Beginner' }} &bull; {{ $row['language'] ?: 'English, Hindi' }}
                                        @elseif($activeType === 'services')
                                            {{ $row['package_name'] ?: 'Standard Package' }} &bull; {{ $row['delivery_days'] ?: '3' }}d
                                        @else
                                            {{ $row['product_type'] ?: 'Digital' }} &bull; Stock: {{ $row['stock_quantity'] ?: '10' }}
                                        @endif
                                    </td>
                                    <td class="pe-4 text-end">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Ready to Submit</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="small text-muted">
                        <i class="fa-solid fa-clock text-warning me-1"></i>
                        Confirmed {{ $activeType }} are submitted as <strong>Pending Approval</strong> for Super Admin review.
                    </span>
                    <button type="submit" class="btn btn-success px-4 fw-bold rounded-3">
                        <i class="fa-solid fa-check-double me-1.5"></i> Confirm &amp; Submit Selected
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- STEP 3: RECENTLY UPLOADED ITEMS ON THIS PAGE -->
    @if(!empty($uploadedItems))
        <div class="card border-0 shadow-sm rounded-4 mb-4 border-start border-4 border-success">
            <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-0 fs-6">
                        <i class="fa-solid fa-circle-check text-success me-2"></i>Uploaded {{ ucfirst($activeType) }} ({{ count($uploadedItems) }})
                    </h5>
                    <small class="text-muted">These {{ $activeType }} have been submitted and are awaiting Super Admin review.</small>
                </div>
                <a href="{{ $schema['listRoute'] }}" class="btn btn-sm btn-outline-primary fw-semibold">
                    {{ $schema['listLabel'] }} <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Submitted</th>
                            <th class="pe-4 text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($uploadedItems as $index => $item)
                            <tr>
                                <td class="ps-4 text-muted font-monospace">{{ $index + 1 }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2.5">
                                        @if(!empty($item['thumbnail']))
                                            <img src="{{ $item['thumbnail'] }}" alt="" class="rounded-2 border object-fit-cover" style="width: 40px; height: 30px;" onerror="this.style.display='none'">
                                        @endif
                                        <div>
                                            <div class="fw-bold text-dark">{{ $item['title'] }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $item['meta'] ?? '' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $item['category'] }}</span></td>
                                <td class="font-monospace fw-semibold text-dark">{{ $item['price'] }}</td>
                                <td class="text-muted" style="font-size: 0.75rem;">{{ $item['created_at'] }}</td>
                                <td class="pe-4 text-end">
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                        <i class="fa-solid fa-clock me-1"></i>{{ $item['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- REFERENCE: SAMPLE CSV COLUMNS & FORMAT (Below Upload) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0 fs-6">
                    <i class="fa-solid fa-table-columns text-secondary me-2"></i>Sample CSV Format &amp; Column Reference ({{ ucfirst($activeType) }})
                </h5>
                <small class="text-muted">First row must include these column headers. <code>title</code> is required; all other columns are optional.</small>
            </div>
            <a href="{{ route('seller.bulk-import.template', $activeType) }}" class="btn btn-sm btn-light border fw-semibold">
                <i class="fa-solid fa-file-csv text-primary me-1"></i> Download Template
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
</div>

<script>
    function validateCsvOnlyFile(input) {
        const errBox = document.getElementById('csvClientError');
        const label = document.getElementById('csvDropzoneLabel');
        const titleEl = document.getElementById('csvSelectedTitle');
        const subEl = document.getElementById('csvSelectedSub');

        if (!input || !input.files || input.files.length === 0) {
            errBox?.classList.add('d-none');
            label?.classList.remove('has-file');
            return;
        }

        const file = input.files[0];
        const fileName = (file.name || '').toLowerCase();
        if (!fileName.endsWith('.csv')) {
            errBox?.classList.remove('d-none');
            label?.classList.remove('has-file');
            input.value = '';
            return;
        }

        errBox?.classList.add('d-none');
        label?.classList.add('has-file');
        if (titleEl) {
            titleEl.textContent = 'Selected: ' + file.name;
        }
        if (subEl) {
            subEl.textContent = (file.size / 1024).toFixed(1) + ' KB • Click "Upload & Review CSV" below to preview items.';
        }
    }

    function toggleAllPreviewCheckboxes(master) {
        document.querySelectorAll('.preview-row-checkbox').forEach(cb => {
            cb.checked = master.checked;
        });
    }
</script>
@endsection
