<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use App\Notifications\EventPublished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private const OTHER_ROLES = [Role::CITIZEN, Role::CLERK, Role::FINANCE_OFFICER, Role::URBAN_PLANNER, Role::HR_MANAGER];

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug]);

        return User::factory()->create(['role_id' => $role->id, 'status' => 'active', ...$attributes]);
    }

    /** @return array<string, mixed> */
    private function form(array $changes = []): array
    {
        return [
            'title' => 'Town meeting',
            'description' => 'Everybody is welcome.',
            'date' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'target_audience' => Event::FOR_ALL,
            'department_id' => '',
            ...$changes,
        ];
    }

    private function noticesOf(User $user): int
    {
        return $user->notifications()->where('type', EventPublished::class)->count();
    }

    public function test_admin_publishes_edits_and_deletes_an_event(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);

        $this->actingAs($admin)->get(route('events.create'))->assertOk();
        $this->actingAs($admin)->post(route('events.store'), $this->form())->assertSessionHasNoErrors();

        $event = Event::sole();
        $this->assertSame('Town meeting', $event->title);
        $this->assertSame($admin->id, $event->created_by);

        $this->actingAs($admin)->get(route('events.edit', $event))->assertOk()->assertSee('Town meeting');
        $this->actingAs($admin)->put(route('events.update', $event), $this->form(['title' => 'New title']))
            ->assertRedirect(route('events.show', $event));
        $this->assertSame('New title', $event->fresh()->title);

        $this->actingAs($admin)->delete(route('events.destroy', $event))->assertRedirect();
        $this->assertSoftDeleted($event);
    }

    public function test_other_roles_cannot_write_events_but_can_open_the_page(): void
    {
        $event = Event::factory()->create();

        foreach (self::OTHER_ROLES as $slug) {
            $this->actingAs($this->userWithRole($slug));

            $this->get(route('events.create'))->assertForbidden();
            $this->post(route('events.store'), $this->form())->assertForbidden();
            $this->get(route('events.edit', $event))->assertForbidden();
            $this->put(route('events.update', $event), $this->form())->assertForbidden();
            $this->delete(route('events.destroy', $event))->assertForbidden();

            $this->get(route('events.index'))->assertOk()->assertDontSee(route('events.create'));
            $this->get(route('events.show', $event))->assertOk()->assertDontSee(route('events.edit', $event));
        }

        $this->assertSame(1, Event::count());
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('events.index'))->assertRedirect(route('login'));
    }

    public function test_staff_notice_is_hidden_from_citizens_and_the_home_page(): void
    {
        $notice = Event::factory()->create(['title' => 'Staff only meeting', 'target_audience' => Event::FOR_STAFF]);
        $month = ['month' => $notice->date->format('Y-m')];

        $this->get(route('home'))->assertOk()->assertDontSee('Staff only meeting');

        $this->actingAs($this->userWithRole(Role::CITIZEN));
        $this->get(route('events.index', $month))->assertOk()->assertDontSee('Staff only meeting');
        $this->get(route('events.show', $notice))->assertForbidden();

        $this->actingAs($this->userWithRole(Role::CLERK));
        $this->get(route('events.index', $month))->assertSee('Staff only meeting');
        $this->get(route('events.show', $notice))->assertOk();
    }

    /** The rule is written twice (who sees an event, who is told about it), so both are checked together. */
    public function test_each_event_is_seen_by_exactly_its_audience(): void
    {
        [$finance, $works] = [Department::create(['name' => 'المالية']), Department::create(['name' => 'الأشغال'])];
        $users = [
            'citizen' => $this->userWithRole(Role::CITIZEN),
            'finance' => $this->userWithRole(Role::FINANCE_OFFICER, ['department_id' => $finance->id]),
            'works' => $this->userWithRole(Role::URBAN_PLANNER, ['department_id' => $works->id]),
            'none' => $this->userWithRole(Role::CLERK),
        ];

        foreach ([
            [Event::FOR_ALL, null, ['citizen', 'finance', 'works', 'none']],
            [Event::FOR_CITIZENS, null, ['citizen']],
            [Event::FOR_STAFF, null, ['finance', 'works', 'none']],
            [Event::FOR_STAFF, $finance->id, ['finance']],
        ] as [$audience, $departmentId, $expected]) {
            $event = Event::factory()->create(['target_audience' => $audience, 'department_id' => $departmentId]);

            $this->assertSame($expected, array_keys(array_filter($users, fn ($user) => $user->can('view', $event))));
            $this->assertEqualsCanonicalizing(
                array_map(fn ($name) => $users[$name]->id, $expected),
                $event->audience()->pluck('id')->all(),
            );
            $this->assertTrue($this->userWithRole(Role::ADMIN)->can('view', $event));
            User::whereRelation('role', 'slug', Role::ADMIN)->delete();
        }
    }

    public function test_only_the_active_audience_is_notified(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $clerk = $this->userWithRole(Role::CLERK);
        $inactive = $this->userWithRole(Role::CLERK, ['status' => 'inactive']);
        $citizen = $this->userWithRole(Role::CITIZEN);

        $this->actingAs($admin)->post(route('events.store'), $this->form(['target_audience' => Event::FOR_STAFF]));

        $this->assertSame([1, 0, 0, 0], array_map($this->noticesOf(...), [$clerk, $inactive, $citizen, $admin]));

        $this->actingAs($clerk)->get(route('dashboard'))
            ->assertSee('فعالية جديدة: Town meeting')
            ->assertSee(route('events.show', Event::sole()));
        $this->actingAs($clerk)->withSession(['locale' => 'en'])->get(route('dashboard'))->assertSee('New event: Town meeting');
    }

    public function test_notifications_follow_a_changed_or_deleted_event(): void
    {
        $admin = $this->userWithRole(Role::ADMIN);
        $clerk = $this->userWithRole(Role::CLERK);
        $citizen = $this->userWithRole(Role::CITIZEN);
        $other = Event::factory()->create();
        $citizen->notify(new EventPublished($other));

        $this->actingAs($admin)->post(route('events.store'), $this->form(['target_audience' => Event::FOR_CITIZENS]));
        $event = Event::latest('id')->first();
        $this->assertSame([2, 0], [$this->noticesOf($citizen), $this->noticesOf($clerk)]);

        // Published for citizens by mistake.
        $this->put(route('events.update', $event), $this->form(['title' => 'Fixed', 'target_audience' => Event::FOR_STAFF]));
        $this->assertSame([1, 1], [$this->noticesOf($citizen), $this->noticesOf($clerk)]);

        // A small correction changes the text, does not send again and stays read.
        $clerk->unreadNotifications()->update(['read_at' => now()]);
        $this->put(route('events.update', $event), $this->form(['title' => 'Fixed again', 'target_audience' => Event::FOR_STAFF]));
        $this->assertSame('Fixed again', $clerk->notifications()->sole()->data['title']);
        $this->assertSame(0, $clerk->unreadNotifications()->count());

        $this->delete(route('events.destroy', $event));
        $this->assertSame([1, 0], [$this->noticesOf($citizen), $this->noticesOf($clerk)]);
    }

    public function test_wrong_input_is_refused(): void
    {
        $department = Department::create(['name' => 'المالية']);
        $this->actingAs($this->userWithRole(Role::ADMIN));

        foreach ([
            'title' => ['title' => ''],
            'description' => ['description' => ''],
            'date' => ['date' => now()->subDay()->format('Y-m-d\TH:i')],
            'target_audience' => ['target_audience' => 'mayors'],
            'department_id' => ['target_audience' => Event::FOR_CITIZENS, 'department_id' => $department->id],
        ] as $field => $changes) {
            $this->post(route('events.store'), $this->form($changes))->assertSessionHasErrors($field);
        }

        $this->assertSame(0, Event::count());
    }

    public function test_old_event_can_be_corrected_without_notifying_anyone(): void
    {
        $clerk = $this->userWithRole(Role::CLERK);
        $event = Event::factory()->create(['date' => now()->subMonth()]);

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->put(route('events.update', $event), $this->form(['title' => 'Corrected', 'date' => now()->subMonth()->format('Y-m-d\TH:i')]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Corrected', $event->fresh()->title);
        $this->assertSame(0, $this->noticesOf($clerk));
    }

    public function test_changing_a_department_notice_to_citizens_clears_the_department(): void
    {
        $department = Department::create(['name' => 'المالية']);
        $event = Event::factory()->create(['target_audience' => Event::FOR_STAFF, 'department_id' => $department->id]);

        $this->actingAs($this->userWithRole(Role::ADMIN))
            ->put(route('events.update', $event), $this->form(['target_audience' => Event::FOR_CITIZENS]));

        $this->assertNull($event->fresh()->department_id);
    }

    public function test_calendar_shows_one_month_and_starts_on_monday(): void
    {
        Event::factory()->create(['title' => 'First minute', 'date' => '2027-01-01 00:00:00']);
        Event::factory()->create(['title' => 'Last minute', 'date' => '2027-01-31 23:59:00']);
        Event::factory()->create(['title' => 'Next month event', 'date' => '2027-02-01 00:00:00']);
        $this->actingAs($this->userWithRole(Role::CITIZEN));

        $page = $this->get(route('events.index', ['month' => '2027-01']))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('يناير 2027')
            ->assertSeeInOrder(['الاثنين', 'الثلاثاء', 'الأحد'])
            ->assertSeeInOrder(['First minute', 'Last minute'])
            ->assertDontSee('Next month event');

        // 1 January 2027 is a Friday, so 4 empty cells come first.
        $firstWeek = explode('</tr>', explode('<tbody>', $page->getContent())[1])[0];
        $this->assertSame(4, substr_count($firstWeek, 'bg-slate-50"></td>'));
    }

    public function test_wrong_month_opens_the_current_month(): void
    {
        $this->actingAs($this->userWithRole(Role::CITIZEN));

        foreach (['2027-13', 'abc'] as $month) {
            $this->get(route('events.index', ['month' => $month]))->assertRedirect(route('events.index'));
        }
    }
}
