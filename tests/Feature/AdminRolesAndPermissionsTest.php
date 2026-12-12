<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AdminRbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminRolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function createSuperAdmin(): User
    {
        return User::factory()->create([
            'name'     => 'Main Super Admin',
            'email'    => 'main.superadmin@example.com',
            'role'     => 'superadmin',
            'password' => Hash::make('Admin@123'),
        ]);
    }

    public function test_admin_can_create_edit_matrix_and_remove_roles(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin, 'admin')->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Quick Module Permissions Matrix')
            ->assertSee('+ Add Role')
            ->assertSee('+ Add Staff Member');

        // 1. Create custom role
        $this->actingAs($admin, 'admin')->post(route('admin.roles.role.store'), [
            'name'        => 'Course Moderator',
            'description' => 'Handles courses and reviews only.',
            'badge'       => 'info',
            'permissions' => ['dashboard', 'catalog', 'reviews'],
        ])->assertRedirect(route('admin.roles.index'));

        $role = DB::table('admin_roles')->where('name', 'Course Moderator')->first();
        $this->assertNotNull($role);
        $this->assertEquals(['dashboard', 'catalog', 'reviews'], json_decode($role->permissions, true));

        // 2. Edit role permissions
        $this->actingAs($admin, 'admin')->put(route('admin.roles.role.update', $role->id), [
            'name'        => 'Course & Order Moderator',
            'description' => 'Updated role scope.',
            'badge'       => 'primary',
            'permissions' => ['dashboard', 'catalog', 'orders'],
        ])->assertRedirect(route('admin.roles.index'));

        $updated = DB::table('admin_roles')->where('id', $role->id)->first();
        $this->assertEquals('Course & Order Moderator', $updated->name);
        $this->assertEquals(['dashboard', 'catalog', 'orders'], json_decode($updated->permissions, true));

        // 3. Save quick matrix
        $this->actingAs($admin, 'admin')->post(route('admin.roles.matrix.save'), [
            'matrix' => [
                $role->id => ['dashboard', 'catalog', 'sellers'],
            ],
        ])->assertRedirect(route('admin.roles.index'));

        $afterMatrix = DB::table('admin_roles')->where('id', $role->id)->first();
        $this->assertEqualsCanonicalizing(['dashboard', 'catalog', 'sellers'], json_decode($afterMatrix->permissions, true));

        // 4. Protected superadmin role cannot be deleted
        $superRole = DB::table('admin_roles')->where('slug', 'superadmin')->first();
        $this->actingAs($admin, 'admin')->delete(route('admin.roles.role.destroy', $superRole->id))
            ->assertRedirect();
        $this->assertDatabaseHas('admin_roles', ['id' => $superRole->id]);

        // 5. Remove custom role
        $this->actingAs($admin, 'admin')->delete(route('admin.roles.role.destroy', $role->id))
            ->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseMissing('admin_roles', ['id' => $role->id]);
    }

    public function test_admin_can_add_edit_block_enforce_and_remove_staff_with_permissions(): void
    {
        $admin = $this->createSuperAdmin();
        AdminRbacService::ensureTables();

        // 1. Add staff member with Catalog Manager role & specific permissions
        $this->actingAs($admin, 'admin')->post(route('admin.roles.store'), [
            'name'        => 'Riya Staff',
            'email'       => 'riya.staff@example.com',
            'role'        => 'catalog_manager',
            'password'    => 'Staff@123',
            'permissions' => ['dashboard', 'catalog'],
        ])->assertRedirect(route('admin.roles.index'));

        $staff = User::where('email', 'riya.staff@example.com')->firstOrFail();
        $this->assertEquals('admin', $staff->role);

        // 2. Staff can log in and access permitted module (catalog), blocked from restricted module (settings)
        $this->actingAs($staff, 'admin')->get(route('admin.catalog.courses'))->assertOk();
        $this->actingAs($staff, 'admin')->get(route('admin.settings.index'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        // 3. Update staff custom permissions to include settings
        $this->actingAs($admin, 'admin')->put(route('admin.roles.staff.update', $staff->id), [
            'name'            => 'Riya Senior Staff',
            'email'           => 'riya.staff@example.com',
            'role'            => 'catalog_manager',
            'permission_mode' => 'custom',
            'permissions'     => ['dashboard', 'catalog', 'settings'],
        ])->assertRedirect(route('admin.roles.index'));

        $this->actingAs($staff->fresh(), 'admin')->get(route('admin.settings.index'))->assertOk();

        // 4. Block & activate staff
        $this->actingAs($admin, 'admin')->post(route('admin.roles.staff.toggle-block', $staff->id))
            ->assertRedirect(route('admin.roles.index'));
        $this->assertTrue((bool) $staff->fresh()->is_blocked);

        $this->actingAs($staff->fresh(), 'admin')->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($admin, 'admin')->post(route('admin.roles.staff.toggle-block', $staff->id))
            ->assertRedirect(route('admin.roles.index'));
        $this->assertFalse((bool) $staff->fresh()->is_blocked);

        // 5. Remove staff member
        $this->actingAs($admin, 'admin')->delete(route('admin.roles.staff.destroy', $staff->id))
            ->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseMissing('users', ['id' => $staff->id]);
    }
}
