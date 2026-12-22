<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleRoutesTest extends TestCase
{
    use RefreshDatabase;

    private string $moduleFile;

    protected function setUp(): void
    {
        // Routes load when the app boots, so the temporary module file must exist first.
        $this->moduleFile = dirname(__DIR__, 2).'/routes/modules/_test_'.getmypid().'.php';

        file_put_contents($this->moduleFile, <<<'PHP'
            <?php

            use Illuminate\Support\Facades\Route;

            Route::get('/_test-module', fn () => 'module page')->name('_test-module.index');
            PHP);

        parent::setUp();
    }

    protected function tearDown(): void
    {
        @unlink($this->moduleFile);

        parent::tearDown();
    }

    public function test_guest_opening_a_module_route_is_redirected_to_login(): void
    {
        $this->get('/_test-module')->assertRedirect(route('login'));
    }

    public function test_logged_in_user_can_open_a_module_route(): void
    {
        $this->seed(DatabaseSeeder::class);

        $citizen = User::where('email', 'citizen@mms.test')->firstOrFail();

        $this->actingAs($citizen)
            ->get(route('_test-module.index'))
            ->assertOk()
            ->assertSee('module page');
    }
}
