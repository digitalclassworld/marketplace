@extends('seller.layouts.seller')

@section('title', 'Customer / Students - Seller Dashboard')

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
            <h2 class="fw-bold text-dark mb-1" style="font-size: 1.6rem;">Customer / Students</h2>
            <p class="text-muted small mb-0">Track buyers, enrolled students, course completion progress, and what each student is learning.</p>
        </div>
        <a href="{{ route('seller.messages.index') }}" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
            <i class="fa-solid fa-comments me-1"></i> Open Seller Messenger
        </a>
    </div>

    <!-- 5 Clickable KPI Cards -->
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-5 g-3 mb-4">
        <div class="col">
            <div class="cust-kpi-card" role="button" tabindex="0" onclick="openCustKpi('all', 'All Customer / Students', 'Every unique buyer, student, and inquiry lead across your store')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Customer / Students</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['total_customers']) }}</h3>
                        <small class="text-muted">Click for directory popup</small>
                    </div>
                    <div class="cust-kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-solid fa-users"></i></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="cust-kpi-card" role="button" tabindex="0" onclick="openCustKpi('enrolled', 'Enrolled Students & Progress', 'Students enrolled in your courses with live lesson completion')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Enrolled Students</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['enrolled_students'] ?? 0) }}</h3>
                        <small class="text-muted">{{ number_format($kpis['completed_courses'] ?? 0) }} course completions</small>
                    </div>
                    <div class="cust-kpi-icon" style="background: #ecfeff; color: #0891b2;"><i class="fa-solid fa-graduation-cap"></i></div>
                </div>
            </div>
        </div>
        <div class="col">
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
        <div class="col">
            <div class="cust-kpi-card" role="button" tabindex="0" onclick="openCustKpi('new_month', 'New Customer / Students This Month', 'First-time buyers, students, and inquiries added this month')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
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
        <div class="col">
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
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search student name, email, course, or learned lesson...">
                </div>
                <div class="col-md-3">
                    <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="recent" {{ $sortBy === 'recent' ? 'selected' : '' }}>Most Recent Activity</option>
                        <option value="progress" {{ $sortBy === 'progress' ? 'selected' : '' }}>Highest Course Progress</option>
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

    <!-- Customer / Students Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size: 0.86rem;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Customer / Student</th>
                        <th>Location &amp; Phone</th>
                        <th>Course Progress</th>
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
                            $enrs = $c['enrollments'] ?? [];
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <a href="{{ $custChatUrl }}" class="d-flex align-items-center gap-2 text-decoration-none">
                                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.8rem;">
                                        {{ $custInitials }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark d-flex align-items-center gap-1 flex-wrap">
                                            <span>{{ $c['name'] }}</span>
                                            @if(!empty($enrs))
                                                <span class="badge bg-info-subtle text-info rounded-pill" style="font-size: 0.68rem;">Student</span>
                                            @endif
                                        </div>
                                        <small class="text-muted">{{ $c['email'] }}</small>
                                    </div>
                                </a>
                            </td>
                            <td>
                                <div class="text-dark small">{{ $c['city'] }}</div>
                                <small class="text-muted">{{ $c['phone'] }}</small>
                            </td>
                            <td style="max-width: 250px;">
                                @if(!empty($enrs))
                                    @foreach(array_slice($enrs, 0, 2) as $enr)
                                        @php
                                            $pct = (int) ($enr['progress_percent'] ?? 0);
                                            $isDone = ($enr['status'] ?? '') === 'Completed';
                                            $barColor = $isDone ? 'bg-success' : ($pct > 0 ? 'bg-primary' : 'bg-secondary');
                                            $badgeCls = $isDone
                                                ? 'bg-success-subtle text-success'
                                                : ($pct > 0 ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary');
                                        @endphp
                                        <div class="{{ !$loop->last ? 'mb-2 pb-1 border-bottom' : '' }}">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <span class="fw-semibold text-dark text-truncate" title="{{ $enr['course_title'] }}">{{ $enr['course_title'] }}</span>
                                                <span class="badge {{ $badgeCls }} rounded-pill flex-shrink-0" style="font-size: 0.68rem;">
                                                    {{ $enr['status'] }} ({{ $pct }}%)
                                                </span>
                                            </div>
                                            <div class="progress mb-1" style="height: 5px; background: #e2e8f0;">
                                                <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between gap-2 text-muted" style="font-size: 0.72rem;">
                                                <span>
                                                    @if(($enr['total_lessons'] ?? 0) > 0)
                                                        {{ $enr['completed_count'] }}/{{ $enr['total_lessons'] }} lessons
                                                    @else
                                                        {{ $pct }}% progress
                                                    @endif
                                                </span>
                                                @if($isDone && !empty($enr['completed_at']))
                                                    <span class="text-success fw-semibold">{{ $enr['completed_at'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                    @if(count($enrs) > 2)
                                        <small class="text-primary fw-semibold">+{{ count($enrs) - 2 }} more course(s)</small>
                                    @endif
                                @else
                                    <div class="text-truncate fw-semibold text-secondary">{{ $c['last_item'] }}</div>
                                    <small class="text-muted" style="font-size: 0.72rem;">Order / Inquiry</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5">{{ $c['orders_count'] }}</span>
                            </td>
                            <td class="fw-bold text-success">₹{{ number_format($c['total_spent']) }}</td>
                            <td class="text-muted small">{{ $c['last_activity'] ?: '-' }}</td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <button type="button" class="btn btn-info text-white btn-sm rounded-pill px-2.5 fw-semibold" onclick="openStudentProgressModal(@js($c))">
                                        <i class="fa-solid fa-chart-line me-1"></i> See Progress
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5" onclick="openCustomerDossier(@js($c))">
                                        <i class="fa-regular fa-id-card me-1"></i> Details
                                    </button>
                                    <a href="{{ $custChatUrl }}" class="btn btn-primary btn-sm rounded-pill px-2.5">
                                        <i class="fa-solid fa-comments me-1"></i> Message
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-users fs-2 mb-2 d-block opacity-50"></i>
                                <div class="fw-semibold text-dark">No customer / students recorded yet</div>
                                <div class="small">Students from course enrollments, buyers from orders, and direct chats appear here automatically.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Dedicated Student Course Progress Popup Modal -->
<div class="modal fade" id="studentProgressModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom bg-light-subtle">
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="modal-title fw-bold mb-0" id="spName">Student Progress</h5>
                        <span class="badge bg-info-subtle text-info rounded-pill" id="spSummaryBadge">0 Courses</span>
                    </div>
                    <small class="text-muted" id="spMeta"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="spBody"></div>
            <div class="modal-footer bg-light justify-content-between">
                <span class="small text-muted" id="spFooterNote"></span>
                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Customer / Student Details & Learning Progress Modal -->
<div class="modal fade" id="customerDossierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="cdName">Customer / Student Profile</h5>
                    <small class="text-muted" id="cdMeta"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="cdLearningSection" class="mb-4"></div>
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
                                <th class="ps-3">Customer / Student</th>
                                <th>City / Phone</th>
                                <th>Course Progress</th>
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
        renderCustRows(activeCustRows.filter(c => `${c.name} ${c.email} ${c.city} ${c.phone} ${c.current_learning || ''}`.toLowerCase().includes(t)));
    }

    function renderCustRows(rows) {
        document.getElementById('ckCount').textContent = rows.length;
        const tbody = document.getElementById('ckBody');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No customer / students in this segment.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(c => {
            const progHtml = (c.enrolled_count > 0)
                ? `<div class="fw-semibold text-primary">${escC(c.avg_progress)}% avg (${escC(c.completed_lessons_count)}/${escC(c.total_lessons_count)} lessons)</div><small class="text-muted">${escC(c.current_learning || '-')}</small>`
                : `<span class="text-muted small">${escC(c.last_item || 'Buyer / Lead')}</span>`;
            return `
            <tr>
                <td class="ps-3"><div class="fw-bold">${escC(c.name)}</div><small class="text-muted">${escC(c.email)}</small></td>
                <td><div>${escC(c.city)}</div><small class="text-muted">${escC(c.phone)}</small></td>
                <td>${progHtml}</td>
                <td><span class="badge bg-primary-subtle text-primary rounded-pill">${escC(c.orders_count)}</span></td>
                <td class="fw-bold text-success">₹${Number(c.total_spent || 0).toLocaleString()}</td>
                <td class="text-end pe-3 text-muted small">${escC(c.last_activity || '-')}</td>
            </tr>
        `;
        }).join('');
    }

    function renderEnrollmentProgressHtml(c) {
        const enrollments = Array.isArray(c.enrollments) ? c.enrollments : [];
        if (!enrollments.length) {
            return `
                <div class="alert alert-light border rounded-3 py-3 px-3 small text-muted mb-0">
                    <i class="fa-solid fa-circle-info me-1"></i> This customer has no course enrollments yet (product/service order or direct inquiry).
                </div>
            `;
        }
        return `
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <h6 class="fw-bold small text-uppercase text-muted mb-0">Course Completion &amp; What Student Learned</h6>
                <span class="badge bg-info-subtle text-info rounded-pill">${enrollments.length} Enrolled Course(s) • ${escC(c.avg_progress || 0)}% Avg Completion</span>
            </div>
            <div class="d-flex flex-column gap-3">
                ${enrollments.map(enr => {
                    const pct = Number(enr.progress_percent || 0);
                    const isDone = enr.status === 'Completed';
                    const barCls = isDone ? 'bg-success' : (pct > 0 ? 'bg-primary' : 'bg-secondary');
                    const badgeCls = isDone ? 'bg-success-subtle text-success' : (pct > 0 ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary');
                    const completed = Array.isArray(enr.completed_lessons) ? enr.completed_lessons : [];
                    const remaining = Array.isArray(enr.remaining_lessons) ? enr.remaining_lessons : [];
                    const completedListHtml = completed.length
                        ? completed.map(l => `
                            <li class="list-group-item px-0 py-1.5 border-0 d-flex justify-content-between align-items-start gap-2" style="font-size:0.82rem;">
                                <span><i class="fa-solid fa-circle-check text-success me-1"></i><strong>${escC(l.title)}</strong> <span class="text-muted">(${escC(l.section)})</span></span>
                                ${l.completed_at ? `<span class="text-muted text-nowrap" style="font-size:0.74rem;">${escC(l.completed_at)}</span>` : ''}
                            </li>`).join('')
                        : '<div class="text-muted small fst-italic py-1">No lessons completed yet.</div>';
                    const remainingListHtml = remaining.length
                        ? remaining.map(l => `
                            <li class="list-group-item px-0 py-1 border-0 text-muted" style="font-size:0.8rem;">
                                <i class="fa-regular fa-circle me-1"></i>${escC(l.title)} <span class="opacity-75">(${escC(l.section)})</span>
                            </li>`).join('')
                        : '<div class="text-success small fw-semibold py-1"><i class="fa-solid fa-award me-1"></i>All modules completed!</div>';

                    return `
                    <div class="border rounded-4 p-3 bg-light-subtle">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <div class="fw-bold text-dark fs-6">${escC(enr.course_title)}</div>
                                <div class="small text-muted">Enrolled: ${escC(enr.enrolled_at || '-')}${enr.completed_at ? ` • Completed: <strong class="text-success">${escC(enr.completed_at)}</strong>` : ''}</div>
                            </div>
                            <span class="badge ${badgeCls} rounded-pill px-3 py-1">${escC(enr.status)} — ${pct}%</span>
                        </div>
                        <div class="progress mb-2" style="height: 8px; background: #e2e8f0;">
                            <div class="progress-bar ${barCls}" style="width: ${pct}%;"></div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between gap-2 small mb-3">
                            <span class="text-dark fw-semibold">${escC(enr.completed_count || 0)} of ${escC(enr.total_lessons || 0)} lessons completed</span>
                            <span class="text-primary fw-semibold"><i class="fa-solid fa-bullseye me-1"></i>Current / Next Topic: ${escC(enr.current_lesson || '-')}</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="bg-white border rounded-3 p-2.5 h-100">
                                    <div class="small fw-bold text-success mb-1"><i class="fa-solid fa-check-double me-1"></i>What Student Learned (${completed.length})</div>
                                    <ul class="list-group list-group-flush">${completedListHtml}</ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="bg-white border rounded-3 p-2.5 h-100">
                                    <div class="small fw-bold text-secondary mb-1"><i class="fa-regular fa-clock me-1"></i>Remaining Lessons (${remaining.length})</div>
                                    <ul class="list-group list-group-flush">${remainingListHtml}</ul>
                                </div>
                            </div>
                        </div>
                    </div>`;
                }).join('')}
            </div>
        `;
    }

    function openStudentProgressModal(c) {
        const enrollments = Array.isArray(c.enrollments) ? c.enrollments : [];
        document.getElementById('spName').textContent = (c.name || 'Student') + ' — Course Progress';
        document.getElementById('spMeta').textContent = `${c.email || '-'} • ${c.phone || '-'} • ${c.city || '-'}`;
        document.getElementById('spSummaryBadge').textContent = enrollments.length
            ? `${enrollments.length} Enrolled Course(s) • ${Number(c.avg_progress || 0)}% Avg`
            : 'No Course Enrollment';
        document.getElementById('spBody').innerHTML = renderEnrollmentProgressHtml(c);
        document.getElementById('spFooterNote').textContent = c.last_activity
            ? `Last learning / store activity: ${c.last_activity}`
            : 'Live progress fetched from student enrollments and completed lessons';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('studentProgressModal')).show();
    }

    function openCustomerDossier(c) {
        document.getElementById('cdName').textContent = c.name || 'Customer / Student';
        document.getElementById('cdMeta').textContent = `${c.email || '-'} • ${c.phone || '-'} • ${c.city || '-'}`;

        document.getElementById('cdLearningSection').innerHTML = renderEnrollmentProgressHtml(c);

        const tbody = document.getElementById('cdOrdersBody');
        const ords = Array.isArray(c.orders) ? c.orders : [];
        tbody.innerHTML = ords.length
            ? ords.map(o => `<tr><td class="ps-3 font-monospace fw-bold">${escC(o.order_number)}<div class="small fw-normal text-muted">${escC(o.date)}</div></td><td>${escC(o.item_title)}</td><td>${escC(o.order_type)}</td><td class="fw-bold">₹${Number(o.amount||0).toLocaleString()}</td><td>${escC(o.status)}</td></tr>`).join('')
            : '<tr><td colspan="5" class="text-center py-4 text-muted">Enrolled directly or engaged via inquiry chat.</td></tr>';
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
