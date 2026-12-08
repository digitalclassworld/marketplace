@extends('seller.layouts.seller')

@section('title', 'Earnings & Payouts - Seller Dashboard')

@section('styles')
<style>
    .earn-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.25rem 1.4rem;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        height: 100%;
    }
    .earn-kpi-card:hover,
    .earn-kpi-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        border-color: #93c5fd;
        outline: none;
    }
    .earn-kpi-icon {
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
            <h2 class="fw-bold text-dark mb-1" style="font-size: 1.6rem;">Earnings &amp; Payouts</h2>
            <p class="text-muted small mb-0">Track net seller earnings (85% share), manage bank/UPI payout accounts, and request withdrawals.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('seller.earnings.export') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold d-flex align-items-center gap-1">
                <i class="fa-solid fa-download"></i> Export Statement CSV
            </a>
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#withdrawPayoutModal">
                <i class="fa-solid fa-money-bill-transfer"></i> Request Payout
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger rounded-3 mb-4">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- 4 Clickable KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="earn-kpi-card" role="button" tabindex="0" onclick="openEarnKpiModal('net_earnings', 'Total Net Earnings (85%)', 'Order-by-order net revenue breakdown after 15% marketplace fee')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Total Net Earnings</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">₹{{ number_format($kpis['net_earnings'], 2) }}</h3>
                        <small class="text-muted">From {{ $kpis['orders_count'] }} orders</small>
                    </div>
                    <div class="earn-kpi-icon" style="background: #dcfce7; color: #16a34a;"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="earn-kpi-card" role="button" tabindex="0" onclick="openEarnKpiModal('available_balance', 'Available for Payout', 'Settled completed orders eligible for withdrawal')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Available Balance</div>
                        <h3 class="fw-bold text-primary mb-0 mt-1">₹{{ number_format($kpis['available_balance'], 2) }}</h3>
                        <small class="text-muted">Ready to withdraw</small>
                    </div>
                    <div class="earn-kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-solid fa-wallet"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="earn-kpi-card" role="button" tabindex="0" onclick="openEarnKpiModal('withdrawn', 'Withdrawal & Payout History', 'All submitted payout requests and processed transfers')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Requested / Withdrawn</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">₹{{ number_format($kpis['withdrawn_total'], 2) }}</h3>
                        <small class="text-muted">{{ $kpis['payouts_count'] }} payout requests</small>
                    </div>
                    <div class="earn-kpi-icon" style="background: #f5f3ff; color: #7c3aed;"><i class="fa-solid fa-building-columns"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="earn-kpi-card" role="button" tabindex="0" onclick="openEarnKpiModal('platform_fee', 'Platform Commission (15%)', 'Commission deducted per order out of ₹{{ number_format($kpis['gross_revenue'], 2) }} gross')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Platform Fee (15%)</div>
                        <h3 class="fw-bold text-dark mb-0 mt-1">₹{{ number_format($kpis['platform_fee'], 2) }}</h3>
                        <small class="text-muted">Gross ₹{{ number_format($kpis['gross_revenue'], 2) }}</small>
                    </div>
                    <div class="earn-kpi-icon" style="background: #fff7ed; color: #ea580c;"><i class="fa-solid fa-percent"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left: Order Earnings + Payout History -->
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden bg-white">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Order-by-Order Earnings Ledger</h6>
                    <span class="badge bg-light text-dark border">{{ $orders->count() }} transactions</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Order</th>
                                <th>Offering</th>
                                <th>Gross</th>
                                <th>Fee (15%)</th>
                                <th>Net Earnings</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders->take(20) as $o)
                                <tr>
                                    <td class="ps-3 fw-bold font-monospace">{{ $o->order_number }}<div class="small fw-normal text-muted">{{ $o->placed_at?->format('d M Y') }}</div></td>
                                    <td><div class="fw-semibold">{{ $o->item_title }}</div><small class="text-muted">{{ $o->customer_name }} • {{ $o->order_type }}</small></td>
                                    <td>₹{{ number_format((float)$o->amount, 2) }}</td>
                                    <td class="text-muted">₹{{ number_format((float)$o->amount * 0.15, 2) }}</td>
                                    <td class="fw-bold text-success">₹{{ number_format((float)$o->amount * 0.85, 2) }}</td>
                                    <td><span class="badge bg-light text-dark border rounded-pill">{{ ucfirst(str_replace('_', ' ', $o->status)) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No completed sales recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0">Payout Requests &amp; Withdrawals</h6>
                    <span class="badge bg-primary-subtle text-primary">{{ $payoutRequests->count() }} requests</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Reference</th>
                                <th>Method &amp; Account</th>
                                <th>Amount</th>
                                <th>Requested On</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($payoutRequests as $pr)
                                <tr>
                                    <td class="ps-3 fw-bold font-monospace">{{ $pr->reference_code }}</td>
                                    <td><div class="fw-semibold">{{ $pr->payout_method }}</div><small class="text-muted">{{ $pr->account_details }}</small></td>
                                    <td class="fw-bold text-dark">₹{{ number_format((float)$pr->amount, 2) }}</td>
                                    <td class="text-muted small">{{ $pr->requested_at ? date('d M Y, h:i A', strtotime((string)$pr->requested_at)) : '' }}</td>
                                    <td>
                                        <span class="badge {{ $pr->status === 'Paid' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }} rounded-pill px-2.5">
                                            {{ $pr->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-4 text-muted">No payout requests yet. Use "Request Payout" to withdraw available earnings.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Payout Account Settings -->
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h6 class="fw-bold text-dark mb-1"><i class="fa-solid fa-building-columns text-primary me-1"></i> Payout Account Settings</h6>
                <p class="small text-muted mb-3">Configure where your marketplace payouts should be settled.</p>
                <form method="POST" action="{{ route('seller.earnings.settings') }}">
                    @csrf
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">Preferred Method</label>
                        <select name="preferred_method" class="form-select form-select-sm">
                            @foreach(['Bank Transfer', 'UPI', 'RazorpayX'] as $m)
                                <option value="{{ $m }}" {{ ($settings['preferred_method'] ?? '') === $m ? 'selected' : '' }}>{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">Account Holder Name</label>
                        <input type="text" name="account_holder" value="{{ $settings['account_holder'] ?? '' }}" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">UPI ID</label>
                        <input type="text" name="upi_id" value="{{ $settings['upi_id'] ?? '' }}" class="form-control form-control-sm" placeholder="name@upi">
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label small fw-bold">Bank Name</label>
                        <input type="text" name="bank_name" value="{{ $settings['bank_name'] ?? '' }}" class="form-control form-control-sm" placeholder="HDFC / SBI / ICICI">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-bold">Account Number</label>
                            <input type="text" name="account_number" value="{{ $settings['account_number'] ?? '' }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold">IFSC Code</label>
                            <input type="text" name="ifsc_code" value="{{ $settings['ifsc_code'] ?? '' }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold rounded-pill">Save Payout Settings</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Withdraw Payout Modal -->
<div class="modal fade" id="withdrawPayoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold">Request Seller Payout</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('seller.earnings.withdraw') }}">
                @csrf
                <div class="modal-body">
                    <div class="p-3 bg-light rounded-3 border mb-3 d-flex justify-content-between align-items-center">
                        <span class="small fw-semibold text-muted">Available Withdrawable Balance</span>
                        <strong class="text-success fs-5">₹{{ number_format($kpis['available_balance'], 2) }}</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Withdrawal Amount (₹) *</label>
                        <input type="number" step="0.01" min="100" max="{{ max(100, $kpis['available_balance']) }}" name="amount" value="{{ $kpis['available_balance'] >= 100 ? $kpis['available_balance'] : 100 }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Payout Method *</label>
                        <select name="payout_method" class="form-select" required>
                            @foreach(['Bank Transfer', 'UPI', 'RazorpayX'] as $m)
                                <option value="{{ $m }}" {{ ($settings['preferred_method'] ?? '') === $m ? 'selected' : '' }}>{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Bank Account / UPI Reference *</label>
                        @php
                            $defaultAcct = !empty($settings['upi_id'])
                                ? 'UPI: ' . $settings['upi_id']
                                : (!empty($settings['account_number']) ? $settings['bank_name'] . ' A/C ' . $settings['account_number'] . ' (' . $settings['ifsc_code'] . ')' : ($settings['account_holder'] ?: Auth::user()->name));
                        @endphp
                        <input type="text" name="account_details" value="{{ $defaultAcct }}" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Notes (Optional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Settlement note">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">Submit Payout Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- KPI Popup Modal -->
<div class="modal fade" id="earningsKpiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="earnKpiTitle">Earnings Details</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="earnKpiCount">0</span>
                    </div>
                    <small class="text-muted" id="earnKpiSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="earnKpiSearch" class="form-control form-control-sm mb-3" placeholder="Filter by reference, customer, or offering..." oninput="filterEarnKpi()">
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Reference</th>
                                <th>Customer / Method</th>
                                <th>Details</th>
                                <th>Gross</th>
                                <th>Fee</th>
                                <th>Net / Payout</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="earnKpiBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const earnBuckets = @json($kpiPopupsData);
    let activeEarnRows = [];

    function escEarn(v) {
        return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function openEarnKpiModal(key, title, sub) {
        activeEarnRows = Array.isArray(earnBuckets[key]) ? earnBuckets[key] : [];
        document.getElementById('earnKpiTitle').textContent = title;
        document.getElementById('earnKpiSub').textContent = sub || '';
        document.getElementById('earnKpiSearch').value = '';
        renderEarnRows(activeEarnRows);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('earningsKpiModal')).show();
    }

    function filterEarnKpi() {
        const t = (document.getElementById('earnKpiSearch').value || '').trim().toLowerCase();
        if (!t) return renderEarnRows(activeEarnRows);
        renderEarnRows(activeEarnRows.filter(r => `${r.ref} ${r.customer} ${r.item} ${r.status}`.toLowerCase().includes(t)));
    }

    function renderEarnRows(rows) {
        document.getElementById('earnKpiCount').textContent = rows.length;
        const tbody = document.getElementById('earnKpiBody');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No financial entries found.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td class="ps-3 fw-bold font-monospace">${escEarn(r.ref)}<div class="small fw-normal text-muted">${escEarn(r.date)}</div></td>
                <td>${escEarn(r.customer)}</td>
                <td>${escEarn(r.item)}</td>
                <td>₹${Number(r.gross || 0).toLocaleString()}</td>
                <td class="text-muted">₹${Number(r.fee || 0).toLocaleString()}</td>
                <td class="fw-bold text-success">₹${Number(r.net || 0).toLocaleString()}</td>
                <td><span class="badge bg-light text-dark border rounded-pill">${escEarn(r.status)}</span></td>
            </tr>
        `).join('');
    }
</script>
@endsection
