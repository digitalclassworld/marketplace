@extends('admin.layouts.admin')

@section('title', 'Roles & Permissions - Super Admin')

@section('content')
<div class="container-fluid px-0">

    <!-- Header Section -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h2 class="fw-bold text-dark mb-1" style="font-size: 1.55rem; letter-spacing: -0.02em;">
                Roles &amp; Permissions Management
            </h2>
            <p class="text-secondary small mb-0">Easily create or remove roles, toggle module permissions, and add or remove admin staff members.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-primary btn-sm px-3 py-1.5 fw-bold d-flex align-items-center gap-1.5 rounded-pill" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                <i class="fa-solid fa-shield-halved"></i>
                <span>+ Add Role</span>
            </button>
            <button type="button" class="btn btn-primary btn-sm px-3 py-1.5 fw-bold d-flex align-items-center gap-1.5 rounded-pill shadow-sm" style="background-color: #0066ff;" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                <i class="fa-solid fa-user-plus"></i>
                <span>+ Add Staff Member</span>
            </button>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-3 small py-2.5 mb-3" role="alert">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close py-2.5" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Roles Grid Cards -->
    <div class="row g-3 mb-4">
        @foreach($roles as $role)
            <div class="col-xl-3 col-md-6">
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-{{ $role['badge'] }}-subtle text-{{ $role['badge'] }} fw-bold px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                                {{ $role['staff_count'] }} Active Staff
                            </span>
                            @if($role['is_system'])
                                <span class="badge bg-light text-muted border rounded-pill" style="font-size: 0.65rem;">
                                    <i class="fa-solid fa-lock me-1"></i>System Role
                                </span>
                            @else
                                <form method="POST" action="{{ route('admin.roles.role.destroy', $role['id']) }}" class="d-inline" onsubmit="return confirm('Remove role {{ addslashes($role['name']) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none fw-semibold" style="font-size: 0.72rem;" title="Remove Role">
                                        <i class="fa-regular fa-trash-can me-0.5"></i> Remove
                                    </button>
                                </form>
                            @endif
                        </div>
                        <h6 class="fw-bold text-dark mb-1">{{ $role['name'] }}</h6>
                        <p class="text-muted small mb-3" style="font-size: 0.75rem; line-height: 1.4;">{{ $role['description'] }}</p>
                    </div>

                    <div>
                        <div class="d-flex flex-wrap gap-1 border-top pt-2.5 mb-2.5">
                            @foreach($role['permissions'] as $permKey)
                                <span class="badge bg-light text-secondary border px-2 py-0.5 rounded-pill" style="font-size: 0.65rem;">
                                    <i class="fa-solid fa-check text-success me-0.5"></i> {{ $permissionCatalog[$permKey]['short'] ?? ucfirst($permKey) }}
                                </span>
                            @endforeach
                        </div>
                        @if($role['slug'] !== 'superadmin')
                            <button type="button"
                                    class="btn btn-outline-primary btn-sm w-100 rounded-pill fw-semibold"
                                    style="font-size: 0.75rem;"
                                    onclick='openEditRoleModal(@json($role))'>
                                <i class="fa-solid fa-sliders me-1"></i> Edit Role &amp; Permissions
                            </button>
                        @else
                            <div class="text-center text-muted small py-1" style="font-size: 0.72rem;">
                                <i class="fa-solid fa-crown text-warning me-1"></i> Full Access (All Modules)
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Staff Members List Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
        <div class="card-header bg-white border-0 py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h5 class="fw-bold text-dark mb-0 fs-6">Administrative Staff Members</h5>
                <span class="text-muted small">Add staff, assign roles or module permissions, block, or remove access anytime</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary text-white rounded-pill px-2.5 py-1">{{ $admins->count() }} Staff</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0 text-nowrap" style="font-size: 0.85rem;">
                <thead class="bg-light text-muted small text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                    <tr>
                        <th class="ps-3 py-3">Staff Name</th>
                        <th class="py-3">Email Address</th>
                        <th class="py-3">Role Assigned</th>
                        <th class="py-3">Permissions</th>
                        <th class="py-3">Date Added</th>
                        <th class="py-3">Status</th>
                        <th class="pe-3 py-3 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($staffList as $item)
                        @php
                            $staffUser = $item['user'];
                            $isSelf = Auth::id() === $staffUser->id;
                            $staffPayload = [
                                'id'              => $staffUser->id,
                                'name'            => $staffUser->name,
                                'email'           => $staffUser->email,
                                'role_slug'       => $item['role_slug'],
                                'permission_mode' => $item['has_custom_perms'] ? 'custom' : 'role',
                                'permissions'     => $item['effective_perms'],
                                'is_self'         => $isSelf,
                            ];
                        @endphp
                        <tr>
                            <td class="ps-3 py-3">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; font-size: 0.8rem;">
                                        {{ strtoupper(substr($staffUser->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark">
                                            {{ $staffUser->name }}
                                            @if($isSelf)
                                                <span class="badge bg-info-subtle text-info ms-1" style="font-size: 0.62rem;">You</span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;">User ID: #{{ $staffUser->id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 font-monospace text-secondary" style="font-size: 0.8rem;">
                                {{ $staffUser->email }}
                            </td>
                            <td class="py-3">
                                <span class="badge bg-{{ $item['role_badge'] }}-subtle text-{{ $item['role_badge'] }} px-2.5 py-1 rounded-pill fw-semibold" style="font-size: 0.72rem;">
                                    <i class="fa-solid {{ $staffUser->role === 'superadmin' ? 'fa-crown' : 'fa-user-shield' }} me-1"></i>
                                    {{ $item['role_name'] }}
                                </span>
                            </td>
                            <td class="py-3">
                                @if($staffUser->role === 'superadmin' || count($item['effective_perms']) >= $item['all_modules_count'])
                                    <span class="badge bg-success-subtle text-success px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">
                                        All {{ $item['all_modules_count'] }} Modules
                                    </span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">
                                        {{ count($item['effective_perms']) }} Modules {{ $item['has_custom_perms'] ? '(Custom)' : '' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 text-muted" style="font-size: 0.78rem;">
                                {{ $staffUser->created_at ? $staffUser->created_at->format('d M Y') : 'System Initial' }}
                            </td>
                            <td class="py-3">
                                @if($staffUser->is_blocked)
                                    <span class="badge bg-danger-subtle text-danger px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">Blocked</span>
                                @else
                                    <span class="badge bg-success text-white px-2 py-0.5 rounded-pill" style="font-size: 0.7rem;">Active</span>
                                @endif
                            </td>
                            <td class="pe-3 py-3 text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;" onclick='openEditStaffModal(@json($staffPayload))'>
                                        <i class="fa-solid fa-pen-to-square me-1"></i> Edit / Permissions
                                    </button>
                                    @if(!$isSelf)
                                        <form method="POST" action="{{ route('admin.roles.staff.toggle-block', $staffUser->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-{{ $staffUser->is_blocked ? 'success' : 'warning' }} btn-sm rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                                                {{ $staffUser->is_blocked ? 'Activate' : 'Block' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.roles.staff.destroy', $staffUser->id) }}" class="d-inline" onsubmit="return confirm('Remove {{ addslashes($staffUser->name) }} from admin staff?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;" title="Remove Staff Member">
                                                <i class="fa-regular fa-trash-can me-0.5"></i> Remove
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No staff members found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Permissions Matrix Card -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
        <form method="POST" action="{{ route('admin.roles.matrix.save') }}">
            @csrf
            <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-0 fs-6">
                        <i class="fa-solid fa-table-cells text-primary me-1.5"></i>Quick Module Permissions Matrix
                    </h5>
                    <span class="text-muted small">Check or uncheck permissions for each role and click Save Permissions.</span>
                </div>
                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold" style="background-color: #0066ff;">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Save Permissions
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.82rem;">
                    <thead class="bg-light text-muted small fw-bold">
                        <tr>
                            <th class="ps-3 py-2.5">Platform Module</th>
                            @foreach($roles as $role)
                                <th class="text-center py-2.5" style="min-width: 145px;">
                                    <div class="text-dark fw-bold">{{ $role['name'] }}</div>
                                    @if($role['slug'] !== 'superadmin')
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.68rem;" onclick="toggleMatrixColumn({{ $role['id'] }})">
                                            Toggle All
                                        </button>
                                    @else
                                        <span class="text-muted fw-normal" style="font-size: 0.66rem;">Locked (All)</span>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($permissionCatalog as $permKey => $permMeta)
                            <tr>
                                <td class="ps-3 py-2 fw-semibold text-dark">
                                    <i class="fa-solid {{ $permMeta['icon'] }} text-primary me-2" style="width: 16px;"></i>
                                    {{ $permMeta['label'] }}
                                </td>
                                @foreach($roles as $role)
                                    <td class="text-center py-2">
                                        @if($role['slug'] === 'superadmin')
                                            <input type="checkbox" class="form-check-input" checked disabled>
                                        @else
                                            <input type="checkbox"
                                                   class="form-check-input matrix-col-{{ $role['id'] }}"
                                                   name="matrix[{{ $role['id'] }}][]"
                                                   value="{{ $permKey }}"
                                                   {{ in_array($permKey, $role['permissions'], true) ? 'checked' : '' }}>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </form>
    </div>

</div>

<!-- Modal: Create New Role -->
<div class="modal fade" id="createRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light border-0 py-3">
                <h5 class="modal-title fw-bold text-dark fs-6">Create New Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('admin.roles.role.store') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-bold text-dark">Role Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Course Reviewer" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Badge Color</label>
                            <select name="badge" class="form-select">
                                <option value="primary" selected>Blue (Primary)</option>
                                <option value="success">Green (Success)</option>
                                <option value="info">Cyan (Info)</option>
                                <option value="warning">Orange (Warning)</option>
                                <option value="danger">Red (Danger)</option>
                                <option value="dark">Dark</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Short Description</label>
                        <input type="text" name="description" class="form-control" placeholder="Briefly describe what this role manages...">
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label small fw-bold text-dark mb-0">Module Permissions <span class="text-danger">*</span></label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-xs btn-link p-0 small text-decoration-none" onclick="setCheckboxes('.create-role-perm', true)">Select All</button>
                                <button type="button" class="btn btn-xs btn-link p-0 small text-danger text-decoration-none" onclick="setCheckboxes('.create-role-perm', false)">Clear</button>
                            </div>
                        </div>
                        <div class="row g-2 bg-light p-3 rounded-3 border">
                            @foreach($permissionCatalog as $permKey => $permMeta)
                                <div class="col-md-4 col-sm-6">
                                    <label class="form-check small d-flex align-items-center gap-2 mb-0 cursor-pointer">
                                        <input type="checkbox" class="form-check-input create-role-perm mt-0" name="permissions[]" value="{{ $permKey }}" {{ in_array($permKey, ['dashboard', 'catalog'], true) ? 'checked' : '' }}>
                                        <span>{{ $permMeta['short'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4" style="background-color: #0066ff;">Create Role</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Role & Permissions -->
<div class="modal fade" id="editRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light border-0 py-3">
                <h5 class="modal-title fw-bold text-dark fs-6">Edit Role &amp; Permissions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editRoleForm" action="#">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-bold text-dark">Role Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editRoleName" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-dark">Badge Color</label>
                            <select name="badge" id="editRoleBadge" class="form-select">
                                <option value="primary">Blue (Primary)</option>
                                <option value="success">Green (Success)</option>
                                <option value="info">Cyan (Info)</option>
                                <option value="warning">Orange (Warning)</option>
                                <option value="danger">Red (Danger)</option>
                                <option value="dark">Dark</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-dark">Short Description</label>
                        <input type="text" name="description" id="editRoleDesc" class="form-control">
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label small fw-bold text-dark mb-0">Module Permissions <span class="text-danger">*</span></label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-xs btn-link p-0 small text-decoration-none" onclick="setCheckboxes('.edit-role-perm', true)">Select All</button>
                                <button type="button" class="btn btn-xs btn-link p-0 small text-danger text-decoration-none" onclick="setCheckboxes('.edit-role-perm', false)">Clear</button>
                            </div>
                        </div>
                        <div class="row g-2 bg-light p-3 rounded-3 border">
                            @foreach($permissionCatalog as $permKey => $permMeta)
                                <div class="col-md-4 col-sm-6">
                                    <label class="form-check small d-flex align-items-center gap-2 mb-0 cursor-pointer">
                                        <input type="checkbox" class="form-check-input edit-role-perm mt-0" name="permissions[]" value="{{ $permKey }}">
                                        <span>{{ $permMeta['short'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4" style="background-color: #0066ff;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Add Staff Member -->
<div class="modal fade" id="addStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light border-0 py-3">
                <h5 class="modal-title fw-bold text-dark fs-6">Add Administrative Staff Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('admin.roles.store') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Staff Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Priyank Patel" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Official Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="priyank@digitalclassworld.in" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Assign Role <span class="text-danger">*</span></label>
                            <select name="role" class="form-select" id="addStaffRoleSelect" required onchange="syncAddStaffPermsFromRole(this)">
                                @foreach($roles as $role)
                                    <option value="{{ $role['slug'] }}" data-perms='@json($role['permissions'])'>{{ $role['name'] }}</option>
                                @endforeach
                                <option value="admin" data-perms='@json(array_keys($permissionCatalog))'>Administrator (All Operations)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Initial Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required minlength="6">
                        </div>
                    </div>

                    <div id="addStaffPermBox">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label small fw-bold text-dark mb-0">Module Permissions for this Staff</label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-xs btn-link p-0 small text-decoration-none" onclick="setCheckboxes('.add-staff-perm', true)">Select All</button>
                                <button type="button" class="btn btn-xs btn-link p-0 small text-danger text-decoration-none" onclick="setCheckboxes('.add-staff-perm', false)">Clear</button>
                            </div>
                        </div>
                        <div class="row g-2 bg-light p-3 rounded-3 border">
                            @foreach($permissionCatalog as $permKey => $permMeta)
                                <div class="col-md-4 col-sm-6">
                                    <label class="form-check small d-flex align-items-center gap-2 mb-0 cursor-pointer">
                                        <input type="checkbox" class="form-check-input add-staff-perm mt-0" name="permissions[]" value="{{ $permKey }}" checked>
                                        <span>{{ $permMeta['short'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4" style="background-color: #0066ff;">Create Staff Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Staff Member & Permissions -->
<div class="modal fade" id="editStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light border-0 py-3">
                <h5 class="modal-title fw-bold text-dark fs-6">Edit Staff &amp; Permissions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="editStaffForm" action="#">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editStaffName" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Email Address <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="editStaffEmail" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Assigned Role <span class="text-danger">*</span></label>
                            <select name="role" id="editStaffRole" class="form-select" onchange="toggleEditStaffPermVisibility()">
                                @foreach($roles as $role)
                                    <option value="{{ $role['slug'] }}" data-perms='@json($role['permissions'])'>{{ $role['name'] }}</option>
                                @endforeach
                                <option value="admin" data-perms='@json(array_keys($permissionCatalog))'>Administrator (All Operations)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Reset Password <span class="text-muted fw-normal">(Optional)</span></label>
                            <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current password" minlength="6">
                        </div>
                    </div>

                    <div id="editStaffCustomPermsSection">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="d-flex align-items-center gap-3">
                                <label class="form-label small fw-bold text-dark mb-0">Permission Mode:</label>
                                <label class="form-check form-check-inline small mb-0">
                                    <input class="form-check-input" type="radio" name="permission_mode" id="permModeRole" value="role" onchange="syncEditStaffPermMode()">
                                    <span>Inherit from Role</span>
                                </label>
                                <label class="form-check form-check-inline small mb-0">
                                    <input class="form-check-input" type="radio" name="permission_mode" id="permModeCustom" value="custom" onchange="syncEditStaffPermMode()">
                                    <span>Custom Checkboxes</span>
                                </label>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-xs btn-link p-0 small text-decoration-none" onclick="document.getElementById('permModeCustom').checked=true; syncEditStaffPermMode(); setCheckboxes('.edit-staff-perm', true)">Select All</button>
                                <button type="button" class="btn btn-xs btn-link p-0 small text-danger text-decoration-none" onclick="document.getElementById('permModeCustom').checked=true; syncEditStaffPermMode(); setCheckboxes('.edit-staff-perm', false)">Clear</button>
                            </div>
                        </div>

                        <div class="row g-2 bg-light p-3 rounded-3 border" id="editStaffPermGrid">
                            @foreach($permissionCatalog as $permKey => $permMeta)
                                <div class="col-md-4 col-sm-6">
                                    <label class="form-check small d-flex align-items-center gap-2 mb-0 cursor-pointer">
                                        <input type="checkbox" class="form-check-input edit-staff-perm mt-0" name="permissions[]" value="{{ $permKey }}" onchange="document.getElementById('permModeCustom').checked=true;">
                                        <span>{{ $permMeta['short'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4" style="background-color: #0066ff;">Save Staff Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function setCheckboxes(selector, checked) {
        document.querySelectorAll(selector).forEach(cb => {
            cb.checked = !!checked;
        });
    }

    function toggleMatrixColumn(roleId) {
        const boxes = Array.from(document.querySelectorAll('.matrix-col-' + roleId));
        const allChecked = boxes.length > 0 && boxes.every(b => b.checked);
        boxes.forEach(b => { b.checked = !allChecked; });
    }

    function openEditRoleModal(role) {
        const form = document.getElementById('editRoleForm');
        form.action = '/admin/roles/role/' + role.id;
        document.getElementById('editRoleName').value = role.name || '';
        document.getElementById('editRoleDesc').value = role.description || '';
        document.getElementById('editRoleBadge').value = role.badge || 'primary';

        const granted = Array.isArray(role.permissions) ? role.permissions : [];
        document.querySelectorAll('.edit-role-perm').forEach(cb => {
            cb.checked = granted.includes(cb.value);
        });

        bootstrap.Modal.getOrCreateInstance(document.getElementById('editRoleModal')).show();
    }

    function syncAddStaffPermsFromRole(selectEl) {
        const opt = selectEl.options[selectEl.selectedIndex];
        const permBox = document.getElementById('addStaffPermBox');
        if (!opt) return;
        if (opt.value === 'superadmin') {
            permBox.style.display = 'none';
            return;
        }
        permBox.style.display = 'block';
        try {
            const perms = JSON.parse(opt.getAttribute('data-perms') || '[]');
            document.querySelectorAll('.add-staff-perm').forEach(cb => {
                cb.checked = perms.includes(cb.value);
            });
        } catch (e) {}
    }

    function openEditStaffModal(staff) {
        const form = document.getElementById('editStaffForm');
        form.action = '/admin/roles/staff/' + staff.id;
        document.getElementById('editStaffName').value = staff.name || '';
        document.getElementById('editStaffEmail').value = staff.email || '';

        const roleSelect = document.getElementById('editStaffRole');
        roleSelect.value = staff.role_slug || 'admin';

        const isCustom = staff.permission_mode === 'custom';
        document.getElementById(isCustom ? 'permModeCustom' : 'permModeRole').checked = true;

        const granted = Array.isArray(staff.permissions) ? staff.permissions : [];
        document.querySelectorAll('.edit-staff-perm').forEach(cb => {
            cb.checked = granted.includes(cb.value);
        });

        toggleEditStaffPermVisibility();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editStaffModal')).show();
    }

    function toggleEditStaffPermVisibility() {
        const roleSelect = document.getElementById('editStaffRole');
        const section = document.getElementById('editStaffCustomPermsSection');
        if (!roleSelect || !section) return;
        if (roleSelect.value === 'superadmin') {
            section.style.display = 'none';
        } else {
            section.style.display = 'block';
            if (document.getElementById('permModeRole')?.checked) {
                syncEditStaffPermMode();
            }
        }
    }

    function syncEditStaffPermMode() {
        const isRoleMode = document.getElementById('permModeRole')?.checked;
        const roleSelect = document.getElementById('editStaffRole');
        if (isRoleMode && roleSelect) {
            const opt = roleSelect.options[roleSelect.selectedIndex];
            try {
                const perms = JSON.parse(opt.getAttribute('data-perms') || '[]');
                document.querySelectorAll('.edit-staff-perm').forEach(cb => {
                    cb.checked = perms.includes(cb.value);
                });
            } catch (e) {}
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const addSelect = document.getElementById('addStaffRoleSelect');
        if (addSelect) {
            // Default new staff modal to non-superadmin Operations role if available for easy permission picking
            const catalogOpt = Array.from(addSelect.options).find(o => o.value === 'catalog_manager');
            if (catalogOpt) addSelect.value = 'catalog_manager';
            syncAddStaffPermsFromRole(addSelect);
        }
    });
</script>
@endsection
