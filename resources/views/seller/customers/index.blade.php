@extends('seller.layouts.seller')

@section('title', 'Customers - Seller Dashboard')

@section('styles')
<style>
    .cust-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.25rem 1.4rem;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        height: 100%;
    }
    .cust-kpi-card:hover,
    .cust-kpi-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        border-color: #93c5fd;
        outline: none;
    }
    .cust-kpi-icon {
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
            <h2 class="fw-bold text-dark mb-1" style="font-size: 1.6rem;">Customers</h2>
            <p class="text-muted small mb-0">View all students, buyers, and leads across your orders and direct inquiries.</p>
        </div>
        <a href="{{ route('seller.messages.index') }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
            <i class="fa-solid fa-comments me-1"></i> Open Seller Messenger
        </a>
    </div>

    <!-- 4 Clickable KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="cust-kpi-card" role="button" tabindex="0" onclick="openCustKpi('all', 'All Customers', 'Every unique buyer & inquiry lead across your store')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Customers</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['total_customers']) }}</h3>
                        <small class="text-muted">Click for directory popup</small>
                    </div>
                    <div class="cust-kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-solid fa-users"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="cust-kpi-card" role="button" tabindex="0" onclick="openCustKpi('repeat', 'Repeat Buyers', 'Loyal customers who placed 2 or more orders')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Repeat Buyers</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['repeat_buyers']) }}</h3>
                        <small class="text-muted">2+ purchases</small>
                    </div>
                    <div class="cust-kpi-icon" style="background: #dcfce7; color: #16a34a;"><i class="fa-solid fa-repeat"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="cust-kpi-card" role="button" tabindex="0" onclick="openCustKpi('new_month', 'New Customers This Month', 'First-time buyers and inquiries added this month')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">New This Month</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['new_this_month']) }}</h3>
                        <small class="text-muted">Current billing month</small>
                    </div>
                    <div class="cust-kpi-icon" style="background: #fff7ed; color: #ea580c;"><i class="fa-solid fa-user-plus"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="cust-kpi-card" role="button" tabindex="0" onclick="openCustKpi('top_spenders', 'Top Spending Customers', 'Highest lifetime value buyers in your store')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Avg. Customer Value</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">₹{{ number_format($kpis['avg_value']) }}</h3>
                        <small class="text-muted">Click for top spenders</small>
                    </div>
                    <div class="cust-kpi-icon" style="background: #f5f3ff; color: #7c3aed;"><i class="fa-solid fa-crown"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Sort -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('seller.customers.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search name, email, phone, city, or purchased item...">
                </div>
                <div class="col-md-3">
                    <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="recent" {{ $sortBy === 'recent' ? 'selected' : '' }}>Most Recent Activity</option>
                        <option value="spent" {{ $sortBy === 'spent' ? 'selected' : '' }}>Highest Lifetime Spend</option>
                        <option value="orders" {{ $sortBy === 'orders' ? 'selected' : '' }}>Most Orders</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2 justify-content-md-end">
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">Filter</button>
                    <a href="{{ route('seller.customers.index') }}" class="btn btn-outline-secondary btn-sm px-3">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Customers Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size: 0.86rem;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Customer</th>
                        <th>Location &amp; Phone</th>
                        <th>Latest Interest</th>
                        <th>Orders</th>
                        <th>Lifetime Spend</th>
                        <th>Last Activity</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $idx => $c)
                        @php
                            $custChatUrl = !empty($c['conversation_id'])
                                ? route('seller.messages.index', ['conversation_id' => $c['conversation_id'], 'tab' => 'all'])
                                : route('seller.customers.open-chat', [
                                    'name'    => $c['name'],
                                    'email'   => $c['email'],
                                    'phone'   => $c['phone'],
                                    'city'    => $c['city'],
                                    'subject' => $c['last_item'],
                                ]);
                            $custInitials = \App\Support\ChatAttachmentHelper::initials($c['name']);
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <a href="{{ $custChatUrl }}" class="d-flex align-items-center gap-2 text-decoration-none">
                                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.8rem;">
                                        {{ $custInitials }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">{{ $c['name'] }}</div>
                                        <small class="text-muted">{{ $c['email'] }}</small>
                                    </div>
                                </a>
                            </td>
                            <td>
                                <div class="text-dark small">{{ $c['city'] }}</div>
                                <small class="text-muted">{{ $c['phone'] }}</small>
                            </td>
                            <td style="max-width: 240px;">
                                <div class="text-truncate fw-semibold text-secondary">{{ $c['last_item'] }}</div>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5">{{ $c['orders_count'] }}</span>
                            </td>
                            <td class="fw-bold text-success">₹{{ number_format($c['total_spent']) }}</td>
                            <td class="text-muted small">{{ $c['last_activity'] ?: '-' }}</td>
                            <td class="text-end pe-3 text-nowrap">
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 me-1" onclick="openCustomerDossier(@js($c))">
                                    <i class="fa-regular fa-id-card me-1"></i> Details
                                </button>
                                <a href="{{ $custChatUrl }}" class="btn btn-primary btn-sm rounded-pill px-2.5">
                                    <i class="fa-solid fa-comments me-1"></i> Message
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-users fs-2 mb-2 d-block opacity-50"></i>
                                <div class="fw-semibold text-dark">No customers recorded yet</div>
                                <div class="small">Customers from orders and direct chats appear here automatically.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Customer Details Modal -->
<div class="modal fade" id="customerDossierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="cdName">Customer Profile</h5>
                    <small class="text-muted" id="cdMeta"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6 class="fw-bold small text-uppercase text-muted mb-2">Purchase History</h6>
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Order</th>
                                <th>Item</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="cdOrdersBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Message Customer Modal -->
<div class="modal fade" id="msgCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Message Customer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('seller.customers.message') }}">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="customer_name" id="mcName">
                    <input type="hidden" name="customer_email" id="mcEmail">
                    <input type="hidden" name="customer_phone" id="mcPhone">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Subject</label>
                        <input type="text" name="subject" id="mcSubject" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Message</label>
                        <textarea name="message" rows="4" class="form-control" placeholder="Type message to customer..." required></textarea>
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
<div class="modal fade" id="customersKpiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="ckTitle">Customers</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="ckCount">0</span>
                    </div>
                    <small class="text-muted" id="ckSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="ckSearch" class="form-control form-control-sm mb-3" placeholder="Filter customers..." oninput="filterCustKpi()">
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Customer</th>
                                <th>City / Phone</th>
                                <th>Orders</th>
                                <th>Lifetime Spend</th>
                                <th class="text-end pe-3">Last Activity</th>
                            </tr>
                        </thead>
                        <tbody id="ckBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const custBuckets = @json($kpiPopupsData);
    let activeCustRows = [];

    function escC(v) {
        return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function openCustKpi(key, title, sub) {
        activeCustRows = Array.isArray(custBuckets[key]) ? custBuckets[key] : [];
        document.getElementById('ckTitle').textContent = title;
        document.getElementById('ckSub').textContent = sub || '';
        document.getElementById('ckSearch').value = '';
        renderCustRows(activeCustRows);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('customersKpiModal')).show();
    }

    function filterCustKpi() {
        const t = (document.getElementById('ckSearch').value || '').trim().toLowerCase();
        if (!t) return renderCustRows(activeCustRows);
        renderCustRows(activeCustRows.filter(c => `${c.name} ${c.email} ${c.city} ${c.phone}`.toLowerCase().includes(t)));
    }

    function renderCustRows(rows) {
        document.getElementById('ckCount').textContent = rows.length;
        const tbody = document.getElementById('ckBody');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-muted">No customers in this segment.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(c => `
            <tr>
                <td class="ps-3"><div class="fw-bold">${escC(c.name)}</div><small class="text-muted">${escC(c.email)}</small></td>
                <td><div>${escC(c.city)}</div><small class="text-muted">${escC(c.phone)}</small></td>
                <td><span class="badge bg-primary-subtle text-primary rounded-pill">${escC(c.orders_count)}</span></td>
                <td class="fw-bold text-success">₹${Number(c.total_spent || 0).toLocaleString()}</td>
                <td class="text-end pe-3 text-muted small">${escC(c.last_activity || '-')}</td>
            </tr>
        `).join('');
    }

    function openCustomerDossier(c) {
        document.getElementById('cdName').textContent = c.name || 'Customer';
        document.getElementById('cdMeta').textContent = `${c.email || '-'} • ${c.phone || '-'} • ${c.city || '-'}`;
        const tbody = document.getElementById('cdOrdersBody');
        const ords = Array.isArray(c.orders) ? c.orders : [];
        tbody.innerHTML = ords.length
            ? ords.map(o => `<tr><td class="ps-3 font-monospace fw-bold">${escC(o.order_number)}<div class="small fw-normal text-muted">${escC(o.date)}</div></td><td>${escC(o.item_title)}</td><td>${escC(o.order_type)}</td><td class="fw-bold">₹${Number(o.amount||0).toLocaleString()}</td><td>${escC(o.status)}</td></tr>`).join('')
            : '<tr><td colspan="5" class="text-center py-4 text-muted">Engaged via direct chat / inquiry (no paid orders yet).</td></tr>';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('customerDossierModal')).show();
    }

    function openMsgCustModal(name, email, phone, item) {
        document.getElementById('mcName').value = name || 'Customer';
        document.getElementById('mcEmail').value = email || '';
        document.getElementById('mcPhone').value = phone || '';
        document.getElementById('mcSubject').value = item ? ('Regarding ' + item) : 'Message from Store';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('msgCustomerModal')).show();
    }
</script>
@endsection
