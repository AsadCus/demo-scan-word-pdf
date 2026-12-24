<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_the_demo_opens_without_an_account(): void
    {
        $this->get('/')->assertOk()->assertSee('Try the demo');
        $this->post('/try')->assertRedirect('/biodata');
        $this->get('/biodata')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/demo')->assertRedirect('/');
    }

    public function test_signing_in_needs_the_right_password_and_is_limited(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['username' => $user->username, 'password' => 'correct-horse-battery'])->assertRedirect('/biodata');
        $this->assertAuthenticatedAs($user);
        $this->post('/leave');
        $this->assertGuest();

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['username' => $user->username, 'password' => 'wrong'])->assertSessionHasErrors('username');
        }
        $this->post('/login', ['username' => $user->username, 'password' => 'correct-horse-battery'])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_the_invitation_link_sets_a_password_once(): void
    {
        Artisan::call('admin:invite', ['username' => 'asad']);
        $path = parse_url(trim(Artisan::output()), PHP_URL_PATH);

        $this->get($path)->assertOk();
        $this->post($path, ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post($path, ['password' => 'a-long-password', 'password_confirmation' => 'a-long-password'])->assertRedirect('/biodata');
        $this->assertAuthenticated();
        $this->post('/leave');
        $this->get($path)->assertNotFound();
        $this->post('/login', ['username' => 'asad', 'password' => 'a-long-password'])->assertRedirect('/biodata');
    }

    public function test_the_invitation_link_expires(): void
    {
        Artisan::call('admin:invite', ['username' => 'asad']);
        $this->travel(3)->days();
        $this->get(parse_url(trim(Artisan::output()), PHP_URL_PATH))->assertNotFound();
    }

    public function test_scripts_from_elsewhere_are_blocked(): void
    {
        config(['app.debug' => false]);
        $this->assertStringContainsString("script-src 'self' 'wasm-unsafe-eval'", $this->get('/')->headers->get('Content-Security-Policy'));
    }
}
