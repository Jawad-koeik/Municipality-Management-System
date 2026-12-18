<?php

namespace Tests\Feature;

use App\Contracts\SmsSender;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Event;
use App\Models\Permit;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\StatusChanged;
use App\Services\DocumentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformGroundworkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function requestFor(User $citizen): ServiceRequest
    {
        return ServiceRequest::create([
            'citizen_id' => $citizen->citizen->id,
            'type' => 'residency',
            'description' => 'Residency certificate for the bank',
            'submission_date' => now(),
        ])->refresh();
    }

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'citizen@mms.test', 'password' => 'wrong-password']);
        }

        // Even the correct password is refused while locked out.
        $this->post('/login', ['email' => 'citizen@mms.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_user_is_logged_out_on_next_request(): void
    {
        $citizen = $this->user('citizen@mms.test');
        $this->actingAs($citizen)->get('/dashboard')->assertOk();

        $citizen->update(['status' => 'suspended']);

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_citizens_only_see_their_own_requests(): void
    {
        $citizenA = $this->user('citizen@mms.test');
        $citizenB = $this->user('citizen2@mms.test');
        $request = $this->requestFor($citizenA);

        $this->assertTrue(Gate::forUser($citizenA)->allows('view', $request));
        $this->assertFalse(Gate::forUser($citizenB)->allows('view', $request));
        $this->assertTrue(Gate::forUser($this->user('clerk@mms.test'))->allows('view', $request));
        $this->assertTrue(Gate::forUser($this->user('admin@mms.test'))->allows('view', $request));
        $this->assertFalse(Gate::forUser($this->user('finance@mms.test'))->allows('view', $request));

        $this->assertSame(1, ServiceRequest::visibleTo($citizenA)->count());
        $this->assertSame(0, ServiceRequest::visibleTo($citizenB)->count());
        $this->assertSame(1, ServiceRequest::visibleTo($this->user('clerk@mms.test'))->count());
    }

    public function test_citizen_cannot_review_a_permit_but_clerk_can(): void
    {
        $citizen = $this->user('citizen@mms.test');
        $permit = Permit::create(['type' => 'business', 'applicant_id' => $citizen->citizen->id])->refresh();

        $this->assertFalse(Gate::forUser($citizen)->allows('review', $permit));
        $this->assertTrue(Gate::forUser($this->user('clerk@mms.test'))->allows('review', $permit));
    }

    public function test_status_change_is_validated_audited_and_notified(): void
    {
        Notification::fake();

        $citizen = $this->user('citizen@mms.test');
        $clerk = $this->user('clerk@mms.test');
        $request = $this->requestFor($citizen);

        $this->assertSame('pending', $request->status);

        $request->transitionTo('in_review', $clerk);
        $request->transitionTo('approved', $clerk, 'Documents verified');
        $request->transitionTo('completed', $clerk);

        $this->assertSame('completed', $request->fresh()->status);
        $this->assertNotNull($request->fresh()->completion_date);
        $this->assertSame($clerk->id, $request->fresh()->reviewed_by);

        // created + 3 changes, each with its actor.
        $this->assertSame(4, $request->statusHistories()->count());
        $this->assertDatabaseHas('status_histories', [
            'subject_type' => 'request',
            'subject_id' => $request->id,
            'from_status' => 'in_review',
            'to_status' => 'approved',
            'changed_by' => $clerk->id,
            'note' => 'Documents verified',
        ]);

        Notification::assertSentToTimes($citizen, StatusChanged::class, 3);

        $this->expectException(InvalidStatusTransition::class);
        $request->transitionTo('pending', $clerk);
    }

    public function test_mock_sms_is_sent_to_the_citizen_phone(): void
    {
        $citizen = $this->user('citizen@mms.test');
        $request = $this->requestFor($citizen);

        $request->transitionTo('in_review', $this->user('clerk@mms.test'));

        $sent = app(SmsSender::class)->sent;
        $this->assertCount(1, $sent);
        $this->assertSame($citizen->citizen->contact, $sent[0]['phone']);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_documents_are_stored_privately_and_downloads_are_authorized(): void
    {
        Storage::fake('local');

        $citizenA = $this->user('citizen@mms.test');
        $request = $this->requestFor($citizenA);

        $service = app(DocumentService::class);
        $first = $service->store(UploadedFile::fake()->create('id-card.pdf', 100, 'application/pdf'), $request, $citizenA, 'ID card');
        $second = $service->store(UploadedFile::fake()->create('id-card-v2.pdf', 100, 'application/pdf'), $request, $citizenA, 'ID card');

        Storage::disk('local')->assertExists($first->path);
        $this->assertSame(1, $first->version);
        $this->assertSame(2, $second->version);
        $this->assertSame(2, $request->documents()->count());

        $this->actingAs($citizenA)->get(route('documents.download', $first))->assertOk();
        $this->actingAs($this->user('clerk@mms.test'))->get(route('documents.download', $first))->assertOk();
        $this->actingAs($this->user('citizen2@mms.test'))->get(route('documents.download', $first))->assertForbidden();
    }

    public function test_home_page_is_arabic_by_default_and_lists_public_events(): void
    {
        Event::create([
            'title' => 'Town hall meeting',
            'description' => 'Open meeting with the municipal council.',
            'date' => now()->addWeek(),
            'target_audience' => 'all',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('Town hall meeting')
            ->assertDontSee('Laracasts');
    }

    public function test_role_and_department_names_follow_the_ui_language(): void
    {
        $finance = $this->user('finance@mms.test');

        $this->get('/locale/en');
        $this->actingAs($finance)->get('/dashboard')
            ->assertSee('Finance Officer')
            ->assertSee('Finance Department');

        $this->get('/locale/ar');
        $this->actingAs($finance)->get('/dashboard')
            ->assertSee('المسؤول المالي')
            ->assertSee('الدائرة المالية');
    }
}
