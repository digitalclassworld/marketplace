@extends('seller.layouts.seller')

@section('title', 'Business Listing Inquiries - Seller Dashboard')

@section('styles')
<style>
    .inq-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.2rem 1.35rem;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        height: 100%;
    }
    .inq-kpi-card:hover,
    .inq-kpi-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        border-color: #93c5fd;
        outline: none;
    }
    .inq-kpi-icon {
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
            <h2 class="fw-bold text-dark mb-1" style="font-size: 1.6rem;">Business Listing Inquiries</h2>
            <p class="text-muted small mb-0">Track customer inquiries, leads, and business bookings across your directory listings.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('seller.listings.index') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold btn-sm d-flex align-items-center gap-1">
                <i class="fa-solid fa-building"></i> All Listings
            </a>
            <a href="{{ route('seller.messages.index') }}" class="btn btn-primary rounded-pill px-3 fw-semibold btn-sm d-flex align-items-center gap-1">
                <i class="fa-solid fa-comments"></i> Open Messenger
            </a>
        </div>
    </div>

    <!-- 4 Clickable KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="inq-kpi-card" role="button" tabindex="0" onclick="openInqKpiPopup('total', 'All Business Inquiries', 'Every customer chat, directory lead, and business inquiry order')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Inquiries</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['total']) }}</h3>
                        <div class="text-muted small mt-1" style="font-size: 0.72rem;">Click to inspect all</div>
                    </div>
                    <div class="inq-kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-solid fa-inbox"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="inq-kpi-card" role="button" tabindex="0" onclick="openInqKpiPopup('active', 'Active / Pending Inquiries', 'Inquiries currently open or awaiting response')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Active Inquiries</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['active']) }}</h3>
                        <div class="text-muted small mt-1" style="font-size: 0.72rem;">Click for pending list</div>
                    </div>
                    <div class="inq-kpi-icon" style="background: #fff7ed; color: #ea580c;"><i class="fa-regular fa-clock"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="inq-kpi-card" role="button" tabindex="0" onclick="openInqKpiPopup('converted', 'Converted Business Bookings', 'Inquiries converted into completed business orders')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Converted Bookings</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['converted']) }}</h3>
                        <div class="text-muted small mt-1" style="font-size: 0.72rem;">Click to view conversions</div>
                    </div>
                    <div class="inq-kpi-icon" style="background: #ecfdf5; color: #059669;"><i class="fa-solid fa-circle-check"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="inq-kpi-card" role="button" tabindex="0" onclick="openInqKpiPopup('chats', 'Direct Chat Threads', 'Customer inquiries connected in Seller Messenger')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Business Revenue</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">₹{{ number_format($kpis['revenue']) }}</h3>
                        <div class="text-muted small mt-1" style="font-size: 0.72rem;">Click for chat inquiries</div>
                    </div>
                    <div class="inq-kpi-icon" style="background: #f5f3ff; color: #7c3aed;"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('seller.listings.inquiries') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search customer, email, listing or message...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Statuses</option>
                        <option value="Active" {{ $statusFilter === 'Active' ? 'selected' : '' }}>Active</option>
                        <option value="Pending" {{ $statusFilter === 'Pending' ? 'selected' : '' }}>Pending</option>
                        <option value="Converted" {{ $statusFilter === 'Converted' ? 'selected' : '' }}>Converted</option>
                        <option value="Resolved" {{ $statusFilter === 'Resolved' ? 'selected' : '' }}>Resolved</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2 justify-content-md-end">
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">Filter</button>
                    <a href="{{ route('seller.listings.inquiries') }}" class="btn btn-outline-secondary btn-sm px-3">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Inquiries Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size: 0.875rem;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Customer</th>
                        <th>Source</th>
                        <th>Subject / Listing</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>When</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($filtered as $inq)
                        <tr>
                            <td class="ps-3">
                                <div class="fw-bold text-dark">{{ $inq['customer_name'] }}</div>
                                <small class="text-muted">{{ $inq['customer_email'] }} @if($inq['customer_phone'] !== '-') • {{ $inq['customer_phone'] }} @endif</small>
                            </td>
                            <td>
                                <span class="badge {{ $inq['source_badge'] }} rounded-pill px-2.5 py-1">{{ $inq['source_type'] }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $inq['subject'] }}</div>
                                @if($inq['amount'] > 0)
                                    <small class="text-success fw-bold">₹{{ number_format($inq['amount']) }}</small>
                                @endif
                            </td>
                            <td style="max-width: 300px;">
                                <div class="text-secondary small" style="white-space: normal; word-break: break-word;">{{ \Illuminate\Support\Str::limit($inq['message'], 130) }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1">{{ $inq['status'] }}</span>
                            </td>
                            <td class="text-muted small text-nowrap">{{ $inq['date_human'] }}</td>
                            <td class="text-end pe-3 text-nowrap">
                                @if(!empty($inq['chat_url']))
                                    <a href="{{ $inq['chat_url'] }}" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                        <i class="fa-solid fa-reply me-1"></i> Open Chat
                                    </a>
                                @else
                                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" onclick="openReplyInquiryModal(@js($inq['customer_name']), @js($inq['customer_email']), @js($inq['customer_phone']), @js($inq['subject']))">
                                        <i class="fa-solid fa-paper-plane me-1"></i> Reply
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-regular fa-envelope-open fs-2 mb-2 d-block opacity-50"></i>
                                <div class="fw-semibold text-dark">No business inquiries yet</div>
                                <div class="small">Customer inquiries submitted on your business listings will appear here.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Start / Reply Inquiry Modal -->
<div class="modal fade" id="replyInquiryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Reply to Inquiry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('seller.listings.inquiries.reply') }}">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="customer_name" id="replyCustName">
                    <input type="hidden" name="customer_email" id="replyCustEmail">
                    <input type="hidden" name="customer_phone" id="replyCustPhone">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Subject</label>
                        <input type="text" name="subject" id="replySubject" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Your Message</label>
                        <textarea name="message" rows="4" class="form-control" placeholder="Write your response — this opens a direct Seller Messenger thread..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">Send &amp; Open Chat</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- KPI Popup Modal -->
<div class="modal fade" id="inquiriesKpiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="inqKpiTitle">Inquiries</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="inqKpiCount">0</span>
                    </div>
                    <small class="text-muted" id="inqKpiSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="inqKpiSearch" class="form-control form-control-sm mb-3" placeholder="Filter inquiries..." oninput="filterInqKpiRows()">
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Customer</th>
                                <th>Source</th>
                                <th>Subject &amp; Message</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Action</th>
                            </tr>
                        </thead>
                        <tbody id="inqKpiBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const inqKpiBuckets = @json($kpiPopupsData);
    let activeInqRows = [];

    function escHtml(v) {
        return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function openInqKpiPopup(key, title, sub) {
        activeInqRows = Array.isArray(inqKpiBuckets[key]) ? inqKpiBuckets[key] : [];
        document.getElementById('inqKpiTitle').textContent = title;
        document.getElementById('inqKpiSub').textContent = sub || '';
        document.getElementById('inqKpiSearch').value = '';
        renderInqKpiRows(activeInqRows);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('inquiriesKpiModal')).show();
    }

    function filterInqKpiRows() {
        const term = (document.getElementById('inqKpiSearch').value || '').trim().toLowerCase();
        if (!term) return renderInqKpiRows(activeInqRows);
        renderInqKpiRows(activeInqRows.filter(r =>
            `${r.customer_name} ${r.customer_email} ${r.subject} ${r.message} ${r.status}`.toLowerCase().includes(term)
        ));
    }

    function renderInqKpiRows(rows) {
        document.getElementById('inqKpiCount').textContent = rows.length;
        const tbody = document.getElementById('inqKpiBody');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No inquiries found.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(r => {
            const action = r.chat_url
                ? `<a href="${escHtml(r.chat_url)}" class="btn btn-outline-primary btn-sm rounded-pill px-3 text-nowrap">Open Chat</a>`
                : `<button type="button" class="btn btn-primary btn-sm rounded-pill px-3 text-nowrap" onclick='bootstrap.Modal.getInstance(document.getElementById("inquiriesKpiModal")).hide(); openReplyInquiryModal(${JSON.stringify(r.customer_name)}, ${JSON.stringify(r.customer_email)}, ${JSON.stringify(r.customer_phone)}, ${JSON.stringify(r.subject)})'>Reply</button>`;
            return `
                <tr>
                    <td class="ps-3"><div class="fw-bold">${escHtml(r.customer_name)}</div><small class="text-muted">${escHtml(r.customer_email)}</small></td>
                    <td><span class="badge bg-light text-dark border rounded-pill">${escHtml(r.source_type)}</span></td>
                    <td><div class="fw-semibold">${escHtml(r.subject)}</div><div class="small text-secondary">${escHtml(r.message)}</div><small class="text-muted">${escHtml(r.date_human)}</small></td>
                    <td><span class="badge bg-primary-subtle text-primary rounded-pill">${escHtml(r.status)}</span></td>
                    <td class="text-end pe-3">${action}</td>
                </tr>
            `;
        }).join('');
    }

    function openReplyInquiryModal(name, email, phone, subject) {
        document.getElementById('replyCustName').value = name || 'Customer';
        document.getElementById('replyCustEmail').value = email || '';
        document.getElementById('replyCustPhone').value = phone || '';
        document.getElementById('replySubject').value = subject || 'Business Inquiry';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('replyInquiryModal')).show();
    }
</script>
@endsection
