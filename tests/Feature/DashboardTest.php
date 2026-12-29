<?php

namespace Tests\Feature;

use App\Dashboard\DashboardCard;
use App\Dashboard\DashboardCards;
use App\Models\Role;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\StatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private const REQUESTS_CARD = 'طلبات الخدمات قيد الانتظار';

    private function userWithRole(string $slug): User
    {
        $role = Role::firstOrCreate(['slug' => $slug], ['name' => $slug]);

        return User::factory()->create(['role_id' => $role->id, 'status' => 'active']);
    }

    /** @return array<string, int> card class => number shown to this user */
    private function numbersFor(User $user): array
    {
        $numbers = [];

        foreach (app(DashboardCards::class)->visibleTo($user) as $card) {
            $numbers[class_basename($card)] = $card->count($user);
        }

        return $numbers;
    }

    public function test_requests_card_is_only_for_citizens_clerks_and_admins(): void
    {
        foreach ([Role::CITIZEN, Role::CLERK, Role::ADMIN] as $slug) {
            $this->actingAs($this->userWithRole($slug))->get(route('dashboard'))
                ->assertOk()
                ->assertSee(self::REQUESTS_CARD)
                ->assertSee(route('requests.index', ['status' => 'pending']));
        }

        foreach ([Role::FINANCE_OFFICER, Role::URBAN_PLANNER, Role::HR_MANAGER] as $slug) {
            $this->actingAs($this->userWithRole($slug))->get(route('dashboard'))
                ->assertOk()
                ->assertDontSee(self::REQUESTS_CARD);
        }
    }

    public function test_citizen_counts_only_their_own_pending_requests(): void
    {
        $mine = ServiceRequest::factory()->create();
        ServiceRequest::factory()->create(['citizen_id' => $mine->citizen_id])
            ->transitionTo('in_review');
        ServiceRequest::factory()->count(2)->create();

        $this->assertSame(1, $this->numbersFor($mine->citizen->user)['PendingRequestsCard']);
        $this->assertSame(3, $this->numbersFor($this->userWithRole(Role::CLERK))['PendingRequestsCard']);
        $this->assertSame(0, $this->numbersFor($this->userWithRole(Role::CITIZEN))['PendingRequestsCard']);
    }

    public function test_page_loads_when_there_are_no_cards(): void
    {
        $this->mock(DashboardCards::class)->shouldReceive('visibleTo')->andReturn([]);

        $this->actingAs($this->userWithRole(Role::CLERK))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('لا توجد أرقام لعرضها هنا بعد.');
    }

    public function test_card_without_a_page_is_shown_without_a_link(): void
    {
        $card = new class extends DashboardCard
        {
            public function isVisibleTo(User $user): bool
            {
                return true;
            }

            public function title(): string
            {
                return 'Card without a page';
            }

            public function count(User $user): int
            {
                return 7;
            }

            public function url(): ?string
            {
                return $this->linkTo('no-such-page.index');
            }
        };

        $this->assertNull($card->url());

        $this->mock(DashboardCards::class)->shouldReceive('visibleTo')->andReturn([$card]);

        $this->actingAs($this->userWithRole(Role::CLERK))->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Card without a page');
    }

    /** Protects the page from a broken file in app/Dashboard/Cards. */
    public function test_every_card_works_for_every_role(): void
    {
        $this->assertNotEmpty(app(DashboardCards::class)->all());

        foreach (array_keys(Role::LABELS) as $slug) {
            $this->actingAs($this->userWithRole($slug))->get(route('dashboard'))->assertOk();
        }
    }

    public function test_notifications_follow_the_readers_language(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();
        $citizen = $serviceRequest->citizen->user;

        // The clerk works in Arabic, so the saved message is Arabic.
        $serviceRequest->transitionTo('rejected', $this->userWithRole(Role::CLERK), 'Missing ID');

        $this->actingAs($citizen);

        $this->withSession(['locale' => 'en'])->get(route('dashboard'))
            ->assertSee("Service Request #{$serviceRequest->id} is now Rejected.")
            ->assertSee('Missing ID');

        $this->withSession(['locale' => 'ar'])->get(route('dashboard'))
            ->assertSee("طلب خدمة #{$serviceRequest->id}")
            ->assertSee('مرفوض');
    }

    public function test_notification_without_a_status_shows_its_saved_message(): void
    {
        $this->assertSame('Office closed on Friday', StatusChanged::textFor(['message' => 'Office closed on Friday']));
        $this->assertSame('', StatusChanged::textFor([]));
    }

    public function test_only_the_five_newest_notifications_are_shown(): void
    {
        $citizen = $this->userWithRole(Role::CITIZEN);

        foreach (range(1, 6) as $number) {
            $citizen->notifications()->create([
                'id' => fake()->uuid(),
                'type' => StatusChanged::class,
                'data' => ['message' => "Notice number $number"],
                'created_at' => now()->addMinutes($number),
            ]);
        }

        $this->actingAs($citizen)->get(route('dashboard'))
            ->assertSeeInOrder(['Notice number 6', 'Notice number 2'])
            ->assertDontSee('Notice number 1');
    }

    public function test_user_marks_one_or_all_notifications_as_read(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();
        $citizen = $serviceRequest->citizen->user;
        $serviceRequest->transitionTo('in_review');
        $serviceRequest->transitionTo('approved');
        $serviceRequest->transitionTo('completed');

        $this->actingAs($citizen)
            ->patch(route('notifications.read', $citizen->notifications()->first()->id))
            ->assertRedirect(route('dashboard'));
        $this->assertSame(2, $citizen->unreadNotifications()->count());

        $this->patch(route('notifications.read-all'))->assertRedirect(route('dashboard'));
        $this->assertSame(0, $citizen->unreadNotifications()->count());

        $this->get(route('dashboard'))->assertDontSee('تحديد كمقروء');
    }

    public function test_user_cannot_mark_another_users_notifications(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();
        $serviceRequest->transitionTo('in_review');
        $owner = $serviceRequest->citizen->user;
        $notification = $owner->notifications()->first();

        $this->patch(route('notifications.read', $notification->id))->assertRedirect(route('login'));

        $this->actingAs($this->userWithRole(Role::CITIZEN));
        $this->patch(route('notifications.read', $notification->id))->assertNotFound();
        $this->patch(route('notifications.read-all'))->assertRedirect(route('dashboard'));

        $this->assertSame(1, $owner->unreadNotifications()->count());
    }
}
