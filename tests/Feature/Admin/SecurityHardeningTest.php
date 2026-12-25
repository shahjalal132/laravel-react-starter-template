<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(): User
    {
        return User::factory()->create()->assignRole('admin');
    }

    private function userWith(array $permissions): User
    {
        return User::factory()->create()->givePermissionTo($permissions);
    }

    public function test_user_editor_cannot_give_themselves_the_admin_role(): void
    {
        $editor = $this->userWith(['edit-users']);
        $adminRole = Role::findByName('admin');

        $this->actingAs($editor)
            ->put(route('admin.administration.users.update', $editor), [
                'name' => $editor->name,
                'email' => $editor->email,
                'roles' => [$adminRole->id],
            ])
            ->assertForbidden();

        $this->assertFalse($editor->fresh()->hasRole('admin'));
    }

    public function test_user_editor_cannot_edit_an_admin(): void
    {
        $editor = $this->userWith(['edit-users']);
        $admin = $this->admin();

        $this->actingAs($editor)
            ->put(route('admin.administration.users.update', $admin), [
                'name' => $admin->name,
                'email' => 'taken-over@example.com',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertForbidden();

        $this->assertNotSame('taken-over@example.com', $admin->fresh()->email);
    }

    public function test_role_editor_cannot_grant_permissions_they_do_not_hold(): void
    {
        $roleEditor = $this->userWith(['create-roles', 'edit-roles']);
        $settings = Permission::findByName('edit-settings');

        $this->actingAs($roleEditor)
            ->post(route('admin.administration.roles.store'), [
                'name' => 'sneaky',
                'permissions' => [$settings->id],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('roles', ['name' => 'sneaky']);
    }

    public function test_role_editor_cannot_change_a_role_they_hold(): void
    {
        $role = Role::create(['name' => 'helpers'])->givePermissionTo(['edit-roles']);
        $member = User::factory()->create()->assignRole($role);

        $this->actingAs($member)
            ->put(route('admin.administration.roles.update', $role), [
                'name' => 'helpers',
                'permissions' => [Permission::findByName('edit-roles')->id],
            ])
            ->assertForbidden();
    }

    public function test_last_admin_cannot_be_deleted_or_suspended(): void
    {
        $admin = $this->admin();
        $other = $this->userWith(['delete-users', 'suspend-users', 'edit-users']);

        // Non-admins cannot touch an admin at all.
        $this->actingAs($other)
            ->delete(route('admin.administration.users.destroy', $admin))
            ->assertForbidden();

        // The admin cannot delete or suspend themselves.
        $this->actingAs($admin)
            ->delete(route('admin.administration.users.destroy', $admin))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->post(route('admin.administration.users.suspend', $admin), [
                'suspended_until' => now()->addDay()->toDateTimeString(),
            ])
            ->assertSessionHas('error');

        $this->assertModelExists($admin);
        $this->assertFalse($admin->fresh()->isSuspended());
    }

    public function test_last_admin_cannot_delete_own_account_from_profile(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete('/profile', ['password' => 'password'])
            ->assertRedirect('/profile');

        $this->assertModelExists($admin);
    }

    public function test_admin_role_cannot_be_renamed_or_deleted(): void
    {
        $admin = $this->admin();
        $adminRole = Role::findByName('admin');

        $this->actingAs($admin)
            ->put(route('admin.administration.roles.update', $adminRole), ['name' => 'boss'])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $adminRole->id, 'name' => 'admin']);
    }

    public function test_secret_settings_are_encrypted_and_not_sent_to_the_browser(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'group' => 'payment',
            'stripe_secret_key' => 'sk_live_secret',
        ])->assertSessionHasNoErrors();

        $stored = DB::table('settings')->where('key', 'stripe_secret_key')->first();
        $this->assertSame('encrypted', $stored->type);
        $this->assertNotSame('sk_live_secret', $stored->value);
        $this->assertSame('sk_live_secret', Setting::getValue('stripe_secret_key'));

        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertDontSee('sk_live_secret')
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.payment.stripe_secret_key', '')
                ->where('settings.payment.stripe_secret_key_is_set', true));
    }

    public function test_blank_secret_keeps_the_saved_value(): void
    {
        $admin = $this->admin();
        Setting::setValue('smtp_password', 'mail-pass', 'smtp', 'encrypted');

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'group' => 'smtp',
            'smtp_host' => 'smtp.example.com',
            'smtp_password' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame('mail-pass', Setting::getValue('smtp_password'));
    }

    public function test_user_without_permissions_cannot_open_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_suspended_user_is_logged_out_on_profile_routes(): void
    {
        $user = User::factory()->create();
        $user->suspend(now()->addDay(), 'Spam');

        $this->actingAs($user)
            ->get('/profile')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
