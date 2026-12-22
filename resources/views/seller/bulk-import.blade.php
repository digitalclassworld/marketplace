@extends('seller.layouts.seller')

@section('title', 'Bulk Add Courses, Services & Products - Digital Class Seller')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h4 fw-bold text-dark mb-1">
                <i class="fa-solid fa-layer-group text-primary me-2"></i>Bulk Add Courses, Services &amp; Products
            </h1>
            <p class="text-muted small mb-0">
                Add multiple courses, services, or products at once using multi-row entry or CSV upload. All items are submitted as Pending for Super Admin review.
            </p>
        </div>
        <a href="{{ route('seller.dashboard') }}" class="btn btn-outline-secondary btn-sm px-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <!-- Type Selector Tabs -->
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
                <a href="{{ route('seller.bulk-import.template', $activeType) }}" class="btn btn-sm btn-outline-primary fw-semibold">
                    <i class="fa-solid fa-file-csv me-1"></i> Download Sample {{ ucfirst($activeType) }} CSV
                </a>
            </div>
        </div>
    </div>

    <form action="{{ route('seller.bulk-import.store', $activeType) }}" method="POST" enctype="multipart/form-data">
        @csrf

        <!-- METHOD 1: INTERACTIVE MULTI-ROW TABLE BUILDER -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-0 fs-6">
                        <i class="fa-solid fa-table-list text-primary me-2"></i>Quick Multi-Row Entry ({{ ucfirst($activeType) }})
                    </h5>
                    <small class="text-muted">Fill as many rows as you want, or leave blank if uploading a CSV below.</small>
                </div>
                <button type="button" class="btn btn-sm btn-primary fw-semibold" onclick="addBulkRow()">
                    <i class="fa-solid fa-plus me-1"></i> Add Row
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="bulkRowsTable">
                        <thead class="bg-light small text-uppercase text-muted">
                            @if($activeType === 'courses')
                                <tr>
                                    <th class="ps-3" style="min-width: 210px;">Course Title *</th>
                                    <th style="min-width: 140px;">Category</th>
                                    <th style="min-width: 120px;">Level</th>
                                    <th style="min-width: 120px;">Language</th>
                                    <th style="min-width: 100px;">Price (₹)</th>
                                    <th style="min-width: 110px;">Sale Price (₹)</th>
                                    <th style="min-width: 200px;">Short Description</th>
                                    <th class="pe-3 text-end" style="width: 60px;">Del</th>
                                </tr>
                            @elseif($activeType === 'services')
                                <tr>
                                    <th class="ps-3" style="min-width: 210px;">Service Title *</th>
                                    <th style="min-width: 140px;">Category</th>
                                    <th style="min-width: 140px;">Package Name</th>
                                    <th style="min-width: 105px;">Delivery (Days)</th>
                                    <th style="min-width: 110px;">Price (₹)</th>
                                    <th style="min-width: 150px;">Tags (comma sep.)</th>
                                    <th style="min-width: 200px;">Short Description</th>
                                    <th class="pe-3 text-end" style="width: 60px;">Del</th>
                                </tr>
                            @else
                                <tr>
                                    <th class="ps-3" style="min-width: 210px;">Product Title *</th>
                                    <th style="min-width: 140px;">Category</th>
                                    <th style="min-width: 120px;">Type</th>
                                    <th style="min-width: 105px;">Price (₹)</th>
                                    <th style="min-width: 105px;">MRP (₹)</th>
                                    <th style="min-width: 90px;">Stock</th>
                                    <th style="min-width: 120px;">SKU</th>
                                    <th style="min-width: 190px;">Description</th>
                                    <th class="pe-3 text-end" style="width: 60px;">Del</th>
                                </tr>
                            @endif
                        </thead>
                        <tbody id="bulkRowsBody">
                            @for($r = 0; $r < 2; $r++)
                                <tr class="bulk-item-row">
                                    @if($activeType === 'courses')
                                        <td class="ps-3"><input type="text" name="items[{{ $r }}][title]" class="form-control form-control-sm" placeholder="e.g. Digital Marketing Mastery"></td>
                                        <td><input type="text" name="items[{{ $r }}][category]" class="form-control form-control-sm" value="General"></td>
                                        <td>
                                            <select name="items[{{ $r }}][level]" class="form-select form-select-sm">
                                                <option value="Beginner">Beginner</option>
                                                <option value="Intermediate">Intermediate</option>
                                                <option value="Advanced">Advanced</option>
                                                <option value="All Levels">All Levels</option>
                                            </select>
                                        </td>
                                        <td><input type="text" name="items[{{ $r }}][language]" class="form-control form-control-sm" value="English, Hindi"></td>
                                        <td><input type="number" step="0.01" min="0" name="items[{{ $r }}][price]" class="form-control form-control-sm" placeholder="1999"></td>
                                        <td><input type="number" step="0.01" min="0" name="items[{{ $r }}][discount_price]" class="form-control form-control-sm" placeholder="999"></td>
                                        <td><input type="text" name="items[{{ $r }}][short_description]" class="form-control form-control-sm" placeholder="Course summary..."></td>
                                    @elseif($activeType === 'services')
                                        <td class="ps-3"><input type="text" name="items[{{ $r }}][title]" class="form-control form-control-sm" placeholder="e.g. Website SEO Audit"></td>
                                        <td><input type="text" name="items[{{ $r }}][category]" class="form-control form-control-sm" value="Consulting"></td>
                                        <td><input type="text" name="items[{{ $r }}][package_name]" class="form-control form-control-sm" value="Standard Package"></td>
                                        <td><input type="number" min="1" name="items[{{ $r }}][delivery_days]" class="form-control form-control-sm" value="3"></td>
                                        <td><input type="number" step="0.01" min="0" name="items[{{ $r }}][price]" class="form-control form-control-sm" placeholder="1499"></td>
                                        <td><input type="text" name="items[{{ $r }}][tags]" class="form-control form-control-sm" placeholder="seo, coaching"></td>
                                        <td><input type="text" name="items[{{ $r }}][short_description]" class="form-control form-control-sm" placeholder="Service summary..."></td>
                                    @else
                                        <td class="ps-3"><input type="text" name="items[{{ $r }}][title]" class="form-control form-control-sm" placeholder="e.g. JEE Physics Notes PDF"></td>
                                        <td><input type="text" name="items[{{ $r }}][category]" class="form-control form-control-sm" value="Study Material"></td>
                                        <td>
                                            <select name="items[{{ $r }}][product_type]" class="form-select form-select-sm">
                                                <option value="Digital">Digital</option>
                                                <option value="Physical">Physical</option>
                                            </select>
                                        </td>
                                        <td><input type="number" step="0.01" min="0" name="items[{{ $r }}][price]" class="form-control form-control-sm" placeholder="299"></td>
                                        <td><input type="number" step="0.01" min="0" name="items[{{ $r }}][mrp]" class="form-control form-control-sm" placeholder="599"></td>
                                        <td><input type="number" min="0" name="items[{{ $r }}][stock_quantity]" class="form-control form-control-sm" value="50"></td>
                                        <td><input type="text" name="items[{{ $r }}][sku]" class="form-control form-control-sm" placeholder="Auto SKU"></td>
                                        <td><input type="text" name="items[{{ $r }}][description]" class="form-control form-control-sm" placeholder="Product details..."></td>
                                    @endif
                                    <td class="pe-3 text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeBulkRow(this)" title="Remove row">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- METHOD 2: CSV UPLOAD / PASTE -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <h5 class="fw-bold text-dark mb-0 fs-6">
                    <i class="fa-solid fa-file-csv text-success me-2"></i>Or Import From CSV File / Paste CSV Rows
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold text-dark">Upload CSV Spreadsheet (.csv)</label>
                        <input type="file" name="csv_file" class="form-control form-control-sm" accept=".csv,text/csv">
                        <div class="form-text small">Download the sample template above to see supported columns.</div>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-bold text-dark">Or Paste CSV Rows Directly</label>
                        <textarea name="csv_text" rows="4" class="form-control form-control-sm font-monospace" placeholder="Paste header + CSV rows here (optional)..."></textarea>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-light px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="small text-muted">
                    <i class="fa-solid fa-clock text-warning me-1"></i>
                    All bulk-added {{ $activeType }} start as <strong>Pending Approval</strong> and go live once Super Admin approves them.
                </span>
                <button type="submit" class="btn btn-primary px-4 fw-bold" style="background-color: #0066ff;">
                    <i class="fa-solid fa-cloud-arrow-up me-1.5"></i> Submit Bulk {{ ucfirst($activeType) }}
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    let bulkRowIndex = 2;
    const activeBulkType = @json($activeType);

    function addBulkRow() {
        const tbody = document.getElementById('bulkRowsBody');
        if (!tbody) return;
        const i = bulkRowIndex++;
        const tr = document.createElement('tr');
        tr.className = 'bulk-item-row';

        if (activeBulkType === 'courses') {
            tr.innerHTML = `
                <td class="ps-3"><input type="text" name="items[${i}][title]" class="form-control form-control-sm" placeholder="Course title..."></td>
                <td><input type="text" name="items[${i}][category]" class="form-control form-control-sm" value="General"></td>
                <td><select name="items[${i}][level]" class="form-select form-select-sm"><option value="Beginner">Beginner</option><option value="Intermediate">Intermediate</option><option value="Advanced">Advanced</option><option value="All Levels">All Levels</option></select></td>
                <td><input type="text" name="items[${i}][language]" class="form-control form-control-sm" value="English, Hindi"></td>
                <td><input type="number" step="0.01" min="0" name="items[${i}][price]" class="form-control form-control-sm" placeholder="1999"></td>
                <td><input type="number" step="0.01" min="0" name="items[${i}][discount_price]" class="form-control form-control-sm" placeholder="999"></td>
                <td><input type="text" name="items[${i}][short_description]" class="form-control form-control-sm" placeholder="Course summary..."></td>
                <td class="pe-3 text-end"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeBulkRow(this)"><i class="fa-solid fa-trash-can"></i></button></td>
            `;
        } else if (activeBulkType === 'services') {
            tr.innerHTML = `
                <td class="ps-3"><input type="text" name="items[${i}][title]" class="form-control form-control-sm" placeholder="Service title..."></td>
                <td><input type="text" name="items[${i}][category]" class="form-control form-control-sm" value="Consulting"></td>
                <td><input type="text" name="items[${i}][package_name]" class="form-control form-control-sm" value="Standard Package"></td>
                <td><input type="number" min="1" name="items[${i}][delivery_days]" class="form-control form-control-sm" value="3"></td>
                <td><input type="number" step="0.01" min="0" name="items[${i}][price]" class="form-control form-control-sm" placeholder="1499"></td>
                <td><input type="text" name="items[${i}][tags]" class="form-control form-control-sm" placeholder="seo, coaching"></td>
                <td><input type="text" name="items[${i}][short_description]" class="form-control form-control-sm" placeholder="Service summary..."></td>
                <td class="pe-3 text-end"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeBulkRow(this)"><i class="fa-solid fa-trash-can"></i></button></td>
            `;
        } else {
            tr.innerHTML = `
                <td class="ps-3"><input type="text" name="items[${i}][title]" class="form-control form-control-sm" placeholder="Product title..."></td>
                <td><input type="text" name="items[${i}][category]" class="form-control form-control-sm" value="Study Material"></td>
                <td><select name="items[${i}][product_type]" class="form-select form-select-sm"><option value="Digital">Digital</option><option value="Physical">Physical</option></select></td>
                <td><input type="number" step="0.01" min="0" name="items[${i}][price]" class="form-control form-control-sm" placeholder="299"></td>
                <td><input type="number" step="0.01" min="0" name="items[${i}][mrp]" class="form-control form-control-sm" placeholder="599"></td>
                <td><input type="number" min="0" name="items[${i}][stock_quantity]" class="form-control form-control-sm" value="50"></td>
                <td><input type="text" name="items[${i}][sku]" class="form-control form-control-sm" placeholder="Auto SKU"></td>
                <td><input type="text" name="items[${i}][description]" class="form-control form-control-sm" placeholder="Product details..."></td>
                <td class="pe-3 text-end"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeBulkRow(this)"><i class="fa-solid fa-trash-can"></i></button></td>
            `;
        }

        tbody.appendChild(tr);
    }

    function removeBulkRow(btn) {
        const tbody = document.getElementById('bulkRowsBody');
        if (!tbody) return;
        const rows = tbody.querySelectorAll('.bulk-item-row');
        if (rows.length <= 1) {
            rows[0].querySelectorAll('input').forEach(el => {
                if (el.type === 'number' && el.name.includes('delivery_days')) el.value = '3';
                else if (el.type === 'number' && el.name.includes('stock_quantity')) el.value = '50';
                else if (!el.name.includes('category') && !el.name.includes('language') && !el.name.includes('package_name')) el.value = '';
            });
            return;
        }
        btn.closest('tr')?.remove();
    }
</script>
@endsection
