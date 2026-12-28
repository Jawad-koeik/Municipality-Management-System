<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class ArabicMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_register_form_shows_only_arabic_errors_with_arabic_field_names(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->post('/register', [])
            ->assertSessionHasErrors([
                'name' => 'حقل الاسم مطلوب.',
                'email' => 'حقل البريد الإلكتروني مطلوب.',
                'password' => 'حقل كلمة المرور مطلوب.',
                'national_id' => 'حقل رقم الهوية الوطنية مطلوب.',
                'address' => 'حقل العنوان مطلوب.',
                'contact' => 'حقل رقم الهاتف مطلوب.',
                'date_of_birth' => 'حقل تاريخ الميلاد مطلوب.',
            ]);

        $this->assertErrorsHaveNoEnglish();
    }

    public function test_wrong_register_values_show_only_arabic_errors(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->withSession(['locale' => 'ar'])
            ->post('/register', [
                'name' => str_repeat('a', 256),
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'other',
                'national_id' => 'LB-100001', // already used by a seeded citizen
                'address' => str_repeat('a', 501),
                'contact' => str_repeat('1', 51),
                'date_of_birth' => now()->addYear()->format('Y-m-d'),
            ])
            ->assertSessionHasErrors([
                'national_id' => 'قيمة حقل رقم الهوية الوطنية مستخدمة من قبل.',
                'date_of_birth' => 'يجب أن يكون تاريخ الميلاد قبل اليوم.',
            ]);

        $this->assertErrorsHaveNoEnglish();
    }

    public function test_project_form_shows_only_arabic_errors(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->actingAs(User::where('email', 'planner@mms.test')->firstOrFail())
            ->withSession(['locale' => 'ar'])
            ->post(route('projects.store'), [
                'budget' => 'abc',
                'start_date' => '2027-02-01',
                'end_date' => '2027-01-01',
            ])
            ->assertSessionHasErrors([
                'department_id' => 'حقل الدائرة مطلوب.',
                'end_date' => 'لا يمكن أن يكون حقل تاريخ النهاية قبل تاريخ البداية.',
            ]);

        $this->assertErrorsHaveNoEnglish();
    }

    public function test_english_form_still_shows_english_errors(): void
    {
        $this->withSession(['locale' => 'en'])
            ->post('/register', [])
            ->assertSessionHasErrors(['national_id' => 'The national id field is required.']);
    }

    public function test_page_links_follow_the_language(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@mms.test')->firstOrFail();
        User::factory()->count(20)->create(['role_id' => $admin->role_id]);

        $this->actingAs($admin)
            ->withSession(['locale' => 'ar'])
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('التالي')
            ->assertSee('السابق')
            ->assertSee('من أصل')
            ->assertDontSee('Next')
            ->assertDontSee('Previous')
            ->assertDontSee('Showing')
            ->assertDontSee('results')
            ->assertDontSee('Go to page');

        $this->withSession(['locale' => 'en'])
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Next')
            ->assertSee('Showing')
            ->assertDontSee('التالي');
    }

    public function test_arabic_files_have_every_message_laravel_has(): void
    {
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $file) {
            $english = $this->messages(base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php"));
            $arabic = $this->messages(lang_path("ar/{$file}.php"));

            $this->assertSame([], array_keys(array_diff_key($english, $arabic)), "Missing in lang/ar/{$file}.php");
            $this->assertSame([], array_keys(array_diff_key($arabic, $english)), "Unknown key in lang/ar/{$file}.php");

            // A mistyped placeholder such as :atribute would be shown to the user as it is.
            foreach ($arabic as $key => $message) {
                $unknown = array_diff($this->placeholders($message), $this->placeholders($english[$key]));
                $this->assertSame([], array_values($unknown), "Unknown placeholder in {$file}.{$key}");
            }
        }
    }

    private function assertErrorsHaveNoEnglish(): void
    {
        $errors = session('errors')->all();

        $this->assertNotEmpty($errors);

        foreach ($errors as $error) {
            $this->assertDoesNotMatchRegularExpression('/[A-Za-z]/', $error);
        }
    }

    /** @return array<string, string> */
    private function messages(string $path): array
    {
        return Arr::dot(Arr::except(require $path, ['custom', 'attributes']));
    }

    /** @return list<string> */
    private function placeholders(string $message): array
    {
        preg_match_all('/:[a-z]+/i', $message, $matches);

        return $matches[0];
    }
}
