<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_creates_a_staff_account_that_can_log_in_and_sees_only_its_menu(): void
    {
        $this->actingAs($this->account('admin'))
            ->post(route('staff.store'), $this->newAccount())
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'new.clerk@mms.test')->firstOrFail();
        $this->assertTrue($user->hasRole(Role::CLERK));
        $this->assertSame('active', $user->status);

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['email' => 'new.clerk@mms.test', 'password' => 'first-password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee(route('attendance.index'))
            ->assertDontSee(route('employees.index'))
            ->assertDontSee(route('projects.index'))
            ->assertDontSee(route('staff.index'));
    }

    public function test_new_account_can_be_chosen_on_the_employee_form(): void
    {
        $this->actingAs($this->account('admin'))->post(route('staff.store'), $this->newAccount());

        $this->actingAs($this->account('hr'))
            ->get(route('employees.create'))
            ->assertOk()
            ->assertSee('new.clerk@mms.test');
    }

    public function test_every_other_role_gets_403(): void
    {
        $clerk = $this->account('clerk');

        foreach (['finance', 'planner', 'hr', 'clerk', 'citizen'] as $name) {
            $this->actingAs($this->account($name));

            $this->get(route('staff.index'))->assertForbidden();
            $this->get(route('staff.create'))->assertForbidden();
            $this->post(route('staff.store'), $this->newAccount())->assertForbidden();
            $this->get(route('staff.edit', $clerk))->assertForbidden();
            $this->put(route('staff.update', $clerk), $this->changes($clerk, ['status' => 'inactive']))->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'new.clerk@mms.test']);
        $this->assertSame('active', $clerk->refresh()->status);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('staff.index'))->assertRedirect(route('login'));
    }

    public function test_duplicate_email_is_refused(): void
    {
        $this->actingAs($this->account('admin'));

        $this->post(route('staff.store'), $this->newAccount(['email' => 'citizen@mms.test']))
            ->assertSessionHasErrors('email');

        $clerk = $this->account('clerk');
        $this->put(route('staff.update', $clerk), $this->changes($clerk, ['email' => 'hr@mms.test']))
            ->assertSessionHasErrors('email');

        $this->assertSame('clerk@mms.test', $clerk->refresh()->email);
    }

    public function test_citizen_role_and_weak_or_unconfirmed_passwords_are_refused(): void
    {
        $this->actingAs($this->account('admin'))->withSession(['locale' => 'en']);

        $this->post(route('staff.store'), $this->newAccount(['role_id' => $this->roleId(Role::CITIZEN)]))
            ->assertSessionHasErrors('role_id');

        $this->post(route('staff.store'), $this->newAccount(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors(['password' => 'Password must be at least 8 characters.']);

        $this->post(route('staff.store'), $this->newAccount(['password_confirmation' => 'something-else']))
            ->assertSessionHasErrors(['password' => 'The two passwords do not match.']);

        $this->assertDatabaseMissing('users', ['email' => 'new.clerk@mms.test']);
    }

    public function test_deactivated_and_suspended_users_are_logged_out_and_cannot_log_in(): void
    {
        $admin = $this->account('admin');
        $clerk = $this->account('clerk');

        foreach (['inactive', 'suspended'] as $status) {
            $this->actingAs($admin)
                ->put(route('staff.update', $clerk), $this->changes($clerk, ['status' => $status]))
                ->assertRedirect(route('staff.index'));

            // Their next click while still logged in.
            $this->actingAs($clerk->refresh())->get('/dashboard')->assertRedirect(route('login'));
            $this->assertGuest();

            $this->post('/login', ['email' => 'clerk@mms.test', 'password' => 'password'])
                ->assertSessionHasErrors('email');
            $this->assertGuest();
        }

        $this->actingAs($admin)
            ->put(route('staff.update', $clerk), $this->changes($clerk, ['status' => 'active']))
            ->assertRedirect(route('staff.index'));
        $this->post('/logout');

        $this->post('/login', ['email' => 'clerk@mms.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_admin_cannot_change_their_own_status_or_role(): void
    {
        $admin = $this->account('admin');
        $this->actingAs($admin);

        $own = $this->changes($admin);
        unset($own['status'], $own['role_id']);

        $this->put(route('staff.update', $admin), [...$own, 'status' => 'inactive'])
            ->assertSessionHasErrors('status');
        $this->put(route('staff.update', $admin), [...$own, 'role_id' => $this->roleId(Role::CLERK)])
            ->assertSessionHasErrors('role_id');

        $admin->refresh();
        $this->assertSame('active', $admin->status);
        $this->assertTrue($admin->isAdmin());

        // The rest of their own account can still be edited.
        $this->put(route('staff.update', $admin), [...$own, 'name' => 'New Name'])
            ->assertSessionHasNoErrors();
        $this->assertSame('New Name', $admin->refresh()->name);

        $this->get(route('staff.edit', $admin))
            ->assertOk()
            ->assertDontSee('name="status"', false)
            ->assertDontSee('name="role_id"', false);
    }

    public function test_password_changes_only_when_a_new_one_is_typed(): void
    {
        $clerk = $this->account('clerk');
        $this->actingAs($this->account('admin'));

        $this->put(route('staff.update', $clerk), $this->changes($clerk, ['password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('password', $clerk->refresh()->password));

        $this->put(route('staff.update', $clerk), $this->changes($clerk, [
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('brand-new-password', $clerk->refresh()->password));
    }

    public function test_citizen_accounts_are_not_listed_and_cannot_be_opened(): void
    {
        $citizen = $this->account('citizen');
        $this->actingAs($this->account('admin'));

        $this->get(route('staff.index'))
            ->assertOk()
            ->assertSee('clerk@mms.test')
            ->assertDontSee('citizen@mms.test');

        $this->get(route('staff.edit', $citizen))->assertNotFound();
        $this->put(route('staff.update', $citizen), $this->changes($citizen, ['role_id' => $this->roleId(Role::ADMIN)]))
            ->assertNotFound();

        $this->assertTrue($citizen->refresh()->isCitizen());
    }

    public function test_list_can_be_searched_and_filtered(): void
    {
        $this->account('planner')->update(['status' => 'suspended']);
        $this->actingAs($this->account('admin'));

        $this->get(route('staff.index', ['search' => 'finance@']))
            ->assertSee('finance@mms.test')->assertDontSee('clerk@mms.test');

        // A search must not bring citizens into the list.
        $this->get(route('staff.index', ['search' => 'mms.test']))
            ->assertSee('clerk@mms.test')->assertDontSee('citizen@mms.test');

        $this->get(route('staff.index', ['role_id' => $this->roleId(Role::HR_MANAGER)]))
            ->assertSee('hr@mms.test')->assertDontSee('clerk@mms.test');

        $this->get(route('staff.index', ['status' => 'suspended']))
            ->assertSee('planner@mms.test')->assertDontSee('clerk@mms.test');
    }

    public function test_pages_and_errors_are_in_arabic(): void
    {
        $this->actingAs($this->account('admin'))->withSession(['locale' => 'ar']);

        $this->get(route('staff.index'))->assertOk()->assertSee('حسابات الموظفين')->assertSee('نشط');
        $this->get(route('staff.create'))->assertOk()->assertSee('كلمة المرور الأولى');

        $this->post(route('staff.store'), $this->newAccount(['email' => 'hr@mms.test']))
            ->assertSessionHasErrors(['email' => 'هذا البريد الإلكتروني مستخدم في حساب آخر.']);
    }

    private function account(string $name): User
    {
        return User::where('email', "{$name}@mms.test")->firstOrFail();
    }

    private function roleId(string $slug): int
    {
        return Role::where('slug', $slug)->firstOrFail()->id;
    }

    private function newAccount(array $overrides = []): array
    {
        return [
            'name' => 'New Clerk',
            'email' => 'new.clerk@mms.test',
            'role_id' => $this->roleId(Role::CLERK),
            'department_id' => Department::firstOrFail()->id,
            'password' => 'first-password',
            'password_confirmation' => 'first-password',
            ...$overrides,
        ];
    }

    private function changes(User $user, array $overrides = []): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'department_id' => $user->department_id ?? Department::firstOrFail()->id,
            'status' => $user->status,
            ...$overrides,
        ];
    }
}
