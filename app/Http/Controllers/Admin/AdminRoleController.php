<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminRbacService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminRoleController extends Controller
{
    /**
     * Display Roles & Permissions matrix and Staff members.
     */
    public function index(): View
    {
        AdminRbacService::ensureTables();
        $permissionCatalog = AdminRbacService::permissionCatalog();
        $allPermKeys = array_keys($permissionCatalog);
        $dbRoles = AdminRbacService::getRoles();
        $assignments = AdminRbacService::getAssignmentsMap();
        $admins = User::whereIn('role', ['admin', 'superadmin'])->latest()->get();

        // Count real staff per role slug
        $roleCounts = [];
        foreach ($admins as $staff) {
            $slug = $staff->role === 'superadmin'
                ? 'superadmin'
                : ($assignments[$staff->id]['role_slug'] ?? 'catalog_manager');
            $roleCounts[$slug] = ($roleCounts[$slug] ?? 0) + 1;
        }

        $roles = $dbRoles->map(function ($r) use ($roleCounts) {
            return [
                'id'          => $r->id,
                'name'        => $r->name,
                'slug'        => $r->slug,
                'description' => $r->description ?: '',
                'staff_count' => $roleCounts[$r->slug] ?? 0,
                'badge'       => $r->badge ?: 'primary',
                'permissions' => $r->permissions_list,
                'is_system'   => (bool) $r->is_system,
            ];
        })->values();

        $rolesBySlug = $roles->keyBy('slug');

        $staffList = $admins->map(function (User $staff) use ($assignments, $rolesBySlug, $allPermKeys) {
            $assign = $assignments[$staff->id] ?? null;
            $roleSlug = $staff->role === 'superadmin'
                ? 'superadmin'
                : ($assign['role_slug'] ?? 'admin');
            $roleMeta = $rolesBySlug->get($roleSlug);
            $effective = AdminRbacService::effectivePermissionsForUser($staff);
            $hasCustomPerms = $assign && $assign['custom_permissions'] !== null;

            return [
                'user'               => $staff,
                'role_slug'          => $roleSlug,
                'role_name'          => $staff->role === 'superadmin'
                    ? 'Super Administrator'
                    : ($roleMeta['name'] ?? 'Administrator'),
                'role_badge'         => $staff->role === 'superadmin'
                    ? 'danger'
                    : ($roleMeta['badge'] ?? 'primary'),
                'effective_perms'    => $effective,
                'has_custom_perms'   => $hasCustomPerms,
                'all_modules_count'  => count($allPermKeys),
            ];
        });

        return view('admin.roles.index', [
            'admins'            => $admins,
            'staffList'         => $staffList,
            'roles'             => $roles,
            'permissionCatalog' => $permissionCatalog,
        ]);
    }

    /**
     * Add a new staff member with an administrative role & optional module permissions.
     */
    public function store(Request $request): RedirectResponse
    {
        AdminRbacService::ensureTables();
        $validPerms = array_keys(AdminRbacService::permissionCatalog());

        $request->validate([
            'name'          => 'required|string|max:100',
            'email'         => 'required|email|unique:users,email',
            'role'          => 'required|string|max:80',
            'password'      => 'required|string|min:6',
            'permissions'   => 'nullable|array',
            'permissions.*' => ['string', Rule::in($validPerms)],
        ]);

        $requestedRole = trim((string) $request->input('role'));
        $isSuperAdmin = $requestedRole === 'superadmin';
        $userBaseRole = $isSuperAdmin ? 'superadmin' : 'admin';

        // If passed 'admin' (legacy form / tests), map to first non-superadmin role or 'admin'
        $roleSlug = $requestedRole;
        if ($requestedRole === 'admin') {
            $roleSlug = 'admin';
        } elseif (!$isSuperAdmin && !DB::table('admin_roles')->where('slug', $roleSlug)->exists()) {
            return back()->withErrors(['role' => 'Please select a valid administrative role.'])->withInput();
        }

        $plainPassword = (string) $request->input('password');
        $user = User::create([
            'name'               => trim((string) $request->input('name')),
            'email'              => strtolower(trim((string) $request->input('email'))),
            'role'               => $userBaseRole,
            'password'           => Hash::make($plainPassword),
            'encrypted_password' => User::encryptPasswordForAdmin($plainPassword),
            'email_verified_at'  => now(),
        ]);

        $customPerms = null;
        if (!$isSuperAdmin && $request->has('permissions')) {
            $customPerms = json_encode(array_values(array_intersect($validPerms, (array) $request->input('permissions', []))));
        }

        if ($roleSlug !== 'admin' || $customPerms !== null) {
            DB::table('admin_role_assignments')->updateOrInsert(
                ['user_id' => $user->id],
                [
                    'role_slug'          => $roleSlug,
                    'custom_permissions' => $customPerms,
                    'updated_at'         => now(),
                    'created_at'         => now(),
                ]
            );
        }

        return redirect()->route('admin.roles.index')
            ->with('success', "Staff account for {$user->name} created successfully.");
    }

    /**
     * Alias for store.
     */
    public function storeStaff(Request $request): RedirectResponse
    {
        return $this->store($request);
    }

    /**
     * Update an existing staff member's details, role assignment, or custom permissions.
     */
    public function updateStaff(Request $request, int $id): RedirectResponse
    {
        AdminRbacService::ensureTables();
        $staff = User::whereIn('role', ['admin', 'superadmin'])->findOrFail($id);
        $validPerms = array_keys(AdminRbacService::permissionCatalog());

        $request->validate([
            'name'            => 'required|string|max:100',
            'email'           => ['required', 'email', Rule::unique('users', 'email')->ignore($staff->id)],
            'role'            => 'required|string|max:80',
            'password'        => 'nullable|string|min:6',
            'permission_mode' => 'nullable|in:role,custom',
            'permissions'     => 'nullable|array',
            'permissions.*'   => ['string', Rule::in($validPerms)],
        ]);

        $requestedRole = trim((string) $request->input('role'));
        $isSuperAdmin = $requestedRole === 'superadmin';
        $userBaseRole = $isSuperAdmin ? 'superadmin' : 'admin';

        // Prevent removing the last Super Admin or demoting yourself
        if ($staff->id === Auth::id() && !$isSuperAdmin) {
            return back()->with('error', 'You cannot downgrade your own Super Administrator access.');
        }
        if ($staff->role === 'superadmin' && !$isSuperAdmin && User::where('role', 'superadmin')->count() <= 1) {
            return back()->with('error', 'At least one Super Administrator account must remain active.');
        }

        if (!$isSuperAdmin && $requestedRole !== 'admin' && !DB::table('admin_roles')->where('slug', $requestedRole)->exists()) {
            return back()->with('error', 'Selected role does not exist.');
        }

        $updateData = [
            'name'  => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'role'  => $userBaseRole,
        ];

        if ($request->filled('password')) {
            $plainPassword = (string) $request->input('password');
            $updateData['password'] = Hash::make($plainPassword);
            $updateData['encrypted_password'] = User::encryptPasswordForAdmin($plainPassword);
        }

        $staff->update($updateData);

        if ($isSuperAdmin) {
            DB::table('admin_role_assignments')->where('user_id', $staff->id)->delete();
        } else {
            $mode = $request->input('permission_mode', 'role');
            $customJson = $mode === 'custom'
                ? json_encode(array_values(array_intersect($validPerms, (array) $request->input('permissions', []))))
                : null;

            DB::table('admin_role_assignments')->updateOrInsert(
                ['user_id' => $staff->id],
                [
                    'role_slug'          => $requestedRole,
                    'custom_permissions' => $customJson,
                    'updated_at'         => now(),
                    'created_at'         => now(),
                ]
            );
        }

        return redirect()->route('admin.roles.index')
            ->with('success', "Updated staff member '{$staff->name}' and their permissions.");
    }

    /**
     * Toggle active/blocked status for an administrative staff account.
     */
    public function toggleStaffBlock(int $id): RedirectResponse
    {
        $staff = User::whereIn('role', ['admin', 'superadmin'])->findOrFail($id);
        if ($staff->id === Auth::id()) {
            return back()->with('error', 'You cannot block your own active session account.');
        }

        $nextState = !((bool) $staff->is_blocked);
        $staff->update(['is_blocked' => $nextState]);

        $label = $nextState ? 'blocked' : 'activated';
        return redirect()->route('admin.roles.index')
            ->with('success', "Staff account '{$staff->name}' has been {$label}.");
    }

    /**
     * Remove a staff member from administrative access (deletes standalone staff user or revokes admin role).
     */
    public function destroyStaff(int $id): RedirectResponse
    {
        AdminRbacService::ensureTables();
        $staff = User::whereIn('role', ['admin', 'superadmin'])->findOrFail($id);

        if ($staff->id === Auth::id()) {
            return back()->with('error', 'You cannot remove your own currently signed-in account.');
        }

        if ($staff->role === 'superadmin' && User::where('role', 'superadmin')->count() <= 1) {
            return back()->with('error', 'Cannot remove the last remaining Super Administrator.');
        }

        $name = $staff->name;
        DB::table('admin_role_assignments')->where('user_id', $staff->id)->delete();

        $hasSeller = Schema::hasTable('sellers') && DB::table('sellers')->where('user_id', $staff->id)->exists();
        $hasOrders = Schema::hasTable('orders') && DB::table('orders')->where('user_id', $staff->id)->exists();
        if ($hasSeller || $hasOrders) {
            $staff->update(['role' => 'customer']);
        } else {
            $staff->delete();
        }

        return redirect()->route('admin.roles.index')
            ->with('success', "Removed '{$name}' from Administrative Staff.");
    }

    /**
     * Create a new custom role with selected module permissions.
     */
    public function storeRole(Request $request): RedirectResponse
    {
        AdminRbacService::ensureTables();
        $validPerms = array_keys(AdminRbacService::permissionCatalog());

        $validated = $request->validate([
            'name'          => 'required|string|max:100',
            'description'   => 'nullable|string|max:400',
            'badge'         => 'nullable|in:primary,success,info,warning,danger,dark,secondary',
            'permissions'   => 'required|array|min:1',
            'permissions.*' => ['string', Rule::in($validPerms)],
        ], [
            'permissions.required' => 'Please select at least one module permission for this role.',
        ]);

        $baseSlug = Str::slug($validated['name'], '_');
        if ($baseSlug === '' || $baseSlug === 'admin' || $baseSlug === 'superadmin') {
            $baseSlug = 'custom_' . ($baseSlug ?: 'role');
        }
        $slug = $baseSlug;
        $i = 1;
        while (DB::table('admin_roles')->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '_' . $i++;
        }

        $perms = array_values(array_intersect($validPerms, $validated['permissions']));

        DB::table('admin_roles')->insert([
            'slug'        => $slug,
            'name'        => trim($validated['name']),
            'description' => trim((string) ($validated['description'] ?? '')) ?: 'Custom administrative staff role.',
            'badge'       => $validated['badge'] ?? 'primary',
            'permissions' => json_encode($perms),
            'is_system'   => false,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        return redirect()->route('admin.roles.index')
            ->with('success', "Role '{$validated['name']}' created with " . count($perms) . ' permissions.');
    }

    /**
     * Update a role's name, description, badge, and module permissions.
     */
    public function updateRole(Request $request, int $id): RedirectResponse
    {
        AdminRbacService::ensureTables();
        $role = DB::table('admin_roles')->where('id', $id)->first();
        abort_unless((bool) $role, 404);

        $validPerms = array_keys(AdminRbacService::permissionCatalog());

        $validated = $request->validate([
            'name'          => 'required|string|max:100',
            'description'   => 'nullable|string|max:400',
            'badge'         => 'nullable|in:primary,success,info,warning,danger,dark,secondary',
            'permissions'   => $role->slug === 'superadmin' ? 'nullable|array' : 'required|array|min:1',
            'permissions.*' => ['string', Rule::in($validPerms)],
        ]);

        $perms = $role->slug === 'superadmin'
            ? $validPerms
            : array_values(array_intersect($validPerms, (array) ($validated['permissions'] ?? [])));

        DB::table('admin_roles')->where('id', $id)->update([
            'name'        => trim($validated['name']),
            'description' => trim((string) ($validated['description'] ?? '')),
            'badge'       => $validated['badge'] ?? ($role->badge ?: 'primary'),
            'permissions' => json_encode($perms),
            'updated_at'  => now(),
        ]);

        return redirect()->route('admin.roles.index')
            ->with('success', "Permissions updated for '{$validated['name']}'.");
    }

    /**
     * Delete a custom/non-system role cleanly.
     */
    public function destroyRole(int $id): RedirectResponse
    {
        AdminRbacService::ensureTables();
        $role = DB::table('admin_roles')->where('id', $id)->first();
        abort_unless((bool) $role, 404);

        if ($role->is_system || $role->slug === 'superadmin') {
            return back()->with('error', 'The system Super Administrator role cannot be removed.');
        }

        DB::table('admin_role_assignments')
            ->where('role_slug', $role->slug)
            ->update(['role_slug' => 'admin', 'updated_at' => now()]);

        DB::table('admin_roles')->where('id', $id)->delete();

        return redirect()->route('admin.roles.index')
            ->with('success', "Role '{$role->name}' has been removed.");
    }

    /**
     * Save checkbox permissions across all non-system roles from the Quick Matrix form.
     */
    public function saveMatrix(Request $request): RedirectResponse
    {
        AdminRbacService::ensureTables();
        $validPerms = array_keys(AdminRbacService::permissionCatalog());
        $matrix = (array) $request->input('matrix', []);

        $roles = DB::table('admin_roles')->get();
        foreach ($roles as $role) {
            if ($role->slug === 'superadmin') {
                continue;
            }
            $selected = array_values(array_intersect($validPerms, (array) ($matrix[$role->id] ?? [])));
            DB::table('admin_roles')->where('id', $role->id)->update([
                'permissions' => json_encode($selected),
                'updated_at'  => now(),
            ]);
        }

        return redirect()->route('admin.roles.index')
            ->with('success', 'All role permissions saved successfully.');
    }
}
