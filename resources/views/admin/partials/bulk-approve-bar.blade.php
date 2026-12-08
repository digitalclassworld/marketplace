@php
    $bulkEntity = $entity ?? 'all';
    $bulkCheckboxSelector = $checkboxClass ?? ('.bulk-row-check-' . $bulkEntity);
    $bulkPendingCount = (int) ($pendingCount ?? 0);
    $bulkLabel = $label ?? ucfirst($bulkEntity);
@endphp
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 bg-light border-bottom">
    <div class="d-flex align-items-center gap-2 small">
        <span class="fw-semibold text-secondary"><i class="fa-regular fa-square-check text-primary me-1"></i> Bulk Actions ({{ $bulkLabel }}):</span>
        <span class="badge bg-primary-subtle text-primary rounded-pill" id="bulkSelectedCount_{{ $bulkEntity }}">0 selected</span>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <form method="POST" action="{{ route('admin.approvals.bulk-approve') }}" class="d-inline" onsubmit="return prepareBulkApproveSelected('{{ $bulkEntity }}', '{{ $bulkCheckboxSelector }}', this)">
            @csrf
            <input type="hidden" name="entity" value="{{ $bulkEntity }}">
            <input type="hidden" name="mode" value="selected">
            <div class="bulk-hidden-ids"></div>
            <button type="submit" class="btn btn-success btn-sm fw-bold rounded-pill px-3" id="bulkApproveSelBtn_{{ $bulkEntity }}" disabled>
                <i class="fa-solid fa-check-double me-1"></i> Approve Selected
            </button>
        </form>

        @if($bulkPendingCount > 0)
            <form method="POST" action="{{ route('admin.approvals.bulk-approve') }}" class="d-inline" onsubmit="return confirm('Approve ALL {{ number_format($bulkPendingCount) }} pending {{ strtolower($bulkLabel) }} now?');">
                @csrf
                <input type="hidden" name="entity" value="{{ $bulkEntity }}">
                <input type="hidden" name="mode" value="all_pending">
                <button type="submit" class="btn btn-warning text-dark btn-sm fw-bold rounded-pill px-3 border border-warning-subtle">
                    <i class="fa-solid fa-bolt me-1"></i> Approve All Pending ({{ number_format($bulkPendingCount) }})
                </button>
            </form>
        @endif
    </div>
</div>

@once
<script>
    function refreshBulkApproveState(entity, selector) {
        const boxes = Array.from(document.querySelectorAll(selector));
        const checked = boxes.filter(b => b.checked);
        const badge = document.getElementById('bulkSelectedCount_' + entity);
        const btn = document.getElementById('bulkApproveSelBtn_' + entity);
        if (badge) badge.textContent = checked.length + ' selected';
        if (btn) btn.disabled = checked.length === 0;
    }

    function toggleAllBulkCheckboxes(masterCheckbox, entity, selector) {
        document.querySelectorAll(selector).forEach(cb => {
            cb.checked = !!masterCheckbox.checked;
        });
        refreshBulkApproveState(entity, selector);
    }

    function prepareBulkApproveSelected(entity, selector, form) {
        const checked = Array.from(document.querySelectorAll(selector)).filter(b => b.checked);
        if (!checked.length) {
            alert('Please select at least one item to approve.');
            return false;
        }
        const holder = form.querySelector('.bulk-hidden-ids');
        holder.innerHTML = '';
        checked.forEach(cb => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'ids[]';
            inp.value = cb.value;
            holder.appendChild(inp);
        });
        return true;
    }
</script>
@endonce
