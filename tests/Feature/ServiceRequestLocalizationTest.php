<?php

namespace Tests\Feature;

use App\Models\ServiceRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceRequestLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_follows_the_chosen_language(): void
    {
        $this->actingAs(ServiceRequest::factory()->create()->citizen->user);

        $this->withSession(['locale' => 'ar'])->get(route('requests.create'))
            ->assertSee('dir="rtl"', false)
            ->assertSee('طلب جديد');

        $this->withSession(['locale' => 'en'])->get(route('requests.create'))
            ->assertSee('dir="ltr"', false)
            ->assertSee('New Request');
    }

    public function test_errors_are_shown_in_arabic(): void
    {
        $this->actingAs(ServiceRequest::factory()->create()->citizen->user);

        $this->withSession(['locale' => 'ar'])
            ->post(route('requests.store'), ['type' => 'birth'])
            ->assertSessionHasErrors(['description' => 'الرجاء إدخال الوصف.']);
    }
}
