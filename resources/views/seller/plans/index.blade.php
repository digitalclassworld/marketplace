@extends('seller.layouts.seller')

@section('title', 'Upgrade to Pro & Seller Plans - Digital Class Marketplace')

@section('styles')
<style>
    .plan-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.2rem 1.35rem;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        height: 100%;
    }
    .plan-kpi-card:hover,
    .plan-kpi-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        border-color: #93c5fd;
        outline: none;
    }
    .plan-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }
    .pricing-tier-card {
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: 20px;
        padding: 1.75rem;
        height: 100%;
        display: flex;
        flex-direction: column;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        position: relative;
    }
    .pricing-tier-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 28px rgba(15, 23, 42, 0.08);
    }
    .pricing-tier-card.tier-popular {
        border-color: #0066ff;
        box-shadow: 0 12px 30px rgba(0, 102, 255, 0.12);
    }
    .pricing-tier-card.tier-active {
        background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
    }
    .billing-toggle-pill {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
    }
    .billing-toggle-btn {
        border: none;
        background: transparent;
        padding: 0.45rem 1.15rem;
        border-radius: 999px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .billing-toggle-btn.active {
        background: #0066ff;
        color: #ffffff;
        box-shadow: 0 2px 8px rgba(0, 102, 255, 0.25);
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-0">
    <!-- Header Banner -->
    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" style="background: linear-gradient(135deg, #0b1424 0%, #1e293b 55%, #0052cc 100%); color: #ffffff;">
        <div class="card-body p-4 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" style="background: rgba(245, 158, 11, 0.18); color: #fcd34d; font-size: 0.78rem; font-weight: 700;">
                    <i class="fa-solid fa-crown"></i>
                    Seller Growth Plans &amp; Commission Benefits
                </div>
                <h2 class="fw-bold mb-1">Upgrade to Pro — Get More Visibility &amp; Higher Sales</h2>
                <p class="mb-0 text-white-50 small">Unlock lower marketplace commissions (down to 5%), top search placement, verified Pro badge, and monthly promotion credits.</p>
            </div>
            <div class="text-lg-end flex-shrink-0">
                <div class="small text-white-50 mb-1">Current Active Plan</div>
                <span class="badge bg-warning text-dark fw-bold px-3 py-2 fs-6 rounded-pill">
                    <i class="fa-solid fa-shield-check me-1"></i> {{ $activePlan['name'] }}
                </span>
            </div>
        </div>
    </div>

    <!-- 4 Clickable KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="plan-kpi-card" role="button" tabindex="0" onclick="openPlanKpiModal('comparison', 'Compare Seller Plans', 'Side-by-side plan pricing and commission overview')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Current Plan</div>
                        <h4 class="fw-bold text-dark mb-0 mt-1">{{ $activePlan['name'] }}</h4>
                        <small class="text-primary">{{ ucfirst($activePlan['billing_cycle'] ?? 'monthly') }} billing</small>
                    </div>
                    <div class="plan-kpi-icon" style="background: #fef3c7; color: #d97706;"><i class="fa-solid fa-crown"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="plan-kpi-card" role="button" tabindex="0" onclick="openPlanKpiModal('comparison', 'Platform Commission Tiers', 'Compare seller keep-rate across Starter, Pro & Enterprise')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Platform Commission</div>
                        <h4 class="fw-bold text-dark mb-0 mt-1">{{ $activePlan['commission_rate'] }}%</h4>
                        <small class="text-success fw-semibold">You keep {{ 100 - $activePlan['commission_rate'] }}% of sales</small>
                    </div>
                    <div class="plan-kpi-icon" style="background: #dcfce7; color: #16a34a;"><i class="fa-solid fa-percent"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="plan-kpi-card" role="button" tabindex="0" onclick="openPlanKpiModal('history', 'Subscription Billing History', 'Your plan activations, upgrades, and renewal periods')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">Active Until</div>
                        <h4 class="fw-bold text-dark mb-0 mt-1">{{ !empty($activePlan['ends_at']) ? date('d M Y', strtotime((string)$activePlan['ends_at'])) : 'Unlimited' }}</h4>
                        <small class="text-muted">Click for billing history</small>
                    </div>
                    <div class="plan-kpi-icon" style="background: #eff6ff; color: #2563eb;"><i class="fa-regular fa-calendar-check"></i></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="plan-kpi-card" role="button" tabindex="0" onclick="openPlanKpiModal('comparison', 'Fee Savings Calculator', 'Estimated fee savings based on ₹{{ number_format($grossSales) }} lifetime sales')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold">{{ $activePlan['slug'] === 'starter' ? 'Pro Savings Potential' : 'Fees Saved So Far' }}</div>
                        <h4 class="fw-bold text-primary mb-0 mt-1">₹{{ number_format($activePlan['slug'] === 'starter' ? $proEstimatedSavings : $monthlySavingsOnCurrentSales) }}</h4>
                        <small class="text-muted">On ₹{{ number_format($grossSales) }} total sales</small>
                    </div>
                    <div class="plan-kpi-icon" style="background: #f5f3ff; color: #7c3aed;"><i class="fa-solid fa-piggy-bank"></i></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Billing Cycle Toggle -->
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 mb-4">
        <h4 class="fw-bold text-dark mb-0">Choose the Right Plan for Your Store</h4>
        <div class="billing-toggle-pill">
            <button type="button" class="billing-toggle-btn active" id="btnCycleMonthly" onclick="setPlanCycle('monthly')">Monthly Billing</button>
            <button type="button" class="billing-toggle-btn" id="btnCycleYearly" onclick="setPlanCycle('yearly')">Yearly Billing <span class="badge bg-warning text-dark ms-1">Save 17%</span></button>
        </div>
    </div>

    <!-- 3 Plan Cards -->
    <div class="row g-4 mb-4">
        @foreach($plans as $plan)
            @php
                $isCurrent = ($activePlan['slug'] === $plan['slug']);
            @endphp
            <div class="col-lg-4">
                <div class="pricing-tier-card {{ $plan['is_popular'] ? 'tier-popular' : '' }} {{ $isCurrent ? 'tier-active' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge rounded-pill px-3 py-1 fw-bold" style="background: {{ $plan['is_popular'] ? '#eff6ff' : '#f1f5f9' }}; color: {{ $plan['accent'] }};">
                            {{ $plan['badge'] }}
                        </span>
                        @if($isCurrent)
                            <span class="badge bg-success text-white rounded-pill px-2.5 py-1">
                                <i class="fa-solid fa-check me-1"></i> Active Plan
                            </span>
                        @endif
                    </div>

                    <h4 class="fw-bold text-dark mb-1">{{ $plan['name'] }}</h4>
                    <p class="text-muted small mb-3">{{ $plan['tagline'] }}</p>

                    <div class="mb-3 pb-3 border-bottom">
                        <div class="d-flex align-items-baseline gap-1">
                            <span class="h2 fw-bold text-dark mb-0 plan-price-display"
                                  data-monthly="₹{{ number_format($plan['monthly_price']) }}"
                                  data-yearly="₹{{ number_format($plan['yearly_price']) }}">
                                ₹{{ number_format($plan['monthly_price']) }}
                            </span>
                            <span class="text-muted small plan-period-label">{{ $plan['monthly_price'] === 0 ? '' : '/ month' }}</span>
                        </div>
                        <div class="small fw-semibold mt-1" style="color: {{ $plan['accent'] }};">
                            {{ $plan['commission_rate'] }}% Marketplace Fee • Keep {{ 100 - $plan['commission_rate'] }}%
                        </div>
                    </div>

                    <ul class="list-unstyled d-flex flex-column gap-2.5 mb-4 flex-grow-1 small text-dark">
                        @foreach($plan['features'] as $feat)
                            <li class="d-flex align-items-start gap-2">
                                <i class="fa-solid fa-circle-check text-success mt-1 flex-shrink-0"></i>
                                <span>{{ $feat }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <form method="POST" action="{{ route('seller.plans.subscribe') }}" class="mt-auto">
                        @csrf
                        <input type="hidden" name="plan_slug" value="{{ $plan['slug'] }}">
                        <input type="hidden" name="billing_cycle" class="plan-cycle-input" value="monthly">

                        @if($isCurrent && $plan['slug'] !== 'starter')
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-outline-primary rounded-pill fw-bold py-2">
                                    Renew / Switch Billing Cycle
                                </button>
                            </div>
                        @elseif($isCurrent)
                            <button type="button" class="btn btn-light border rounded-pill fw-bold py-2 w-100" disabled>
                                Currently on Starter Free
                            </button>
                        @else
                            <button type="submit" class="btn {{ $plan['is_popular'] ? 'btn-primary' : 'btn-dark' }} rounded-pill fw-bold py-2 w-100">
                                @if($plan['slug'] === 'starter')
                                    Switch to Starter Free
                                @else
                                    Upgrade to {{ $plan['name'] }} &rarr;
                                @endif
                            </button>
                        @endif
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Subscription History Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="fw-bold text-dark mb-0">Plan Subscription &amp; Billing History</h6>
                <small class="text-muted">All plan upgrades, switches, and active commission rates</small>
            </div>
            @if(($activePlan['slug'] ?? 'starter') !== 'starter')
                <form method="POST" action="{{ route('seller.plans.cancel') }}" onsubmit="return confirm('Revert your subscription back to Starter Free?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Cancel Paid Plan</button>
                </form>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size: 0.86rem;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Subscription ID</th>
                        <th>Plan</th>
                        <th>Billing Cycle</th>
                        <th>Amount</th>
                        <th>Commission Rate</th>
                        <th>Valid Period</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($history as $h)
                        <tr>
                            <td class="ps-3 fw-bold font-monospace">{{ $h->subscription_code }}</td>
                            <td class="fw-semibold text-dark">{{ $h->plan_name }}</td>
                            <td>{{ ucfirst($h->billing_cycle) }}</td>
                            <td class="fw-bold">₹{{ number_format((float)$h->price, 2) }}</td>
                            <td><span class="badge bg-success-subtle text-success">{{ number_format((float)$h->commission_rate, 0) }}%</span></td>
                            <td class="text-muted small">
                                {{ $h->starts_at ? date('d M Y', strtotime((string)$h->starts_at)) : '-' }}
                                @if($h->ends_at)
                                    &rarr; {{ date('d M Y', strtotime((string)$h->ends_at)) }}
                                @else
                                    (Ongoing)
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $h->status === 'Active' ? 'bg-success text-white' : 'bg-light text-dark border' }} rounded-pill px-2.5">
                                    {{ $h->status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Currently using Starter Free plan (no paid subscription transactions yet).</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Plans KPI Popup Modal -->
<div class="modal fade" id="plansKpiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title fw-bold mb-0" id="planModalTitle">Plans Overview</h5>
                        <span class="badge bg-primary-subtle text-primary rounded-pill" id="planModalCount">0</span>
                    </div>
                    <small class="text-muted" id="planModalSub"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Code / Tier</th>
                                <th>Plan Name</th>
                                <th>Billing</th>
                                <th>Price</th>
                                <th>Commission</th>
                                <th>Status</th>
                                <th>Details / Period</th>
                            </tr>
                        </thead>
                        <tbody id="planModalBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const planBuckets = @json($kpiPopupsData);

    function escPlan(v) {
        return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function setPlanCycle(cycle) {
        const isYearly = (cycle === 'yearly');
        document.getElementById('btnCycleMonthly').classList.toggle('active', !isYearly);
        document.getElementById('btnCycleYearly').classList.toggle('active', isYearly);

        document.querySelectorAll('.plan-price-display').forEach(el => {
            el.textContent = isYearly ? el.getAttribute('data-yearly') : el.getAttribute('data-monthly');
        });
        document.querySelectorAll('.plan-period-label').forEach((el, idx) => {
            if (idx === 0) {
                el.textContent = '';
            } else {
                el.textContent = isYearly ? '/ year' : '/ month';
            }
        });
        document.querySelectorAll('.plan-cycle-input').forEach(inp => {
            inp.value = cycle;
        });
    }

    function openPlanKpiModal(key, title, sub) {
        const rows = Array.isArray(planBuckets[key]) ? planBuckets[key] : [];
        document.getElementById('planModalTitle').textContent = title;
        document.getElementById('planModalSub').textContent = sub || '';
        document.getElementById('planModalCount').textContent = rows.length;
        const tbody = document.getElementById('planModalBody');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No subscription records yet.</td></tr>';
        } else {
            tbody.innerHTML = rows.map(r => `
                <tr>
                    <td class="ps-3 fw-bold font-monospace">${escPlan(r.code)}</td>
                    <td class="fw-semibold">${escPlan(r.plan)}</td>
                    <td>${escPlan(r.cycle)}</td>
                    <td class="fw-bold">${escPlan(r.price)}</td>
                    <td><span class="badge bg-success-subtle text-success">${escPlan(r.fee)}</span></td>
                    <td><span class="badge bg-primary-subtle text-primary">${escPlan(r.status)}</span></td>
                    <td class="small text-muted">${escPlan(r.period)}</td>
                </tr>
            `).join('');
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('plansKpiModal')).show();
    }
</script>
@endsection
