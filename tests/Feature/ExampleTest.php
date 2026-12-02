<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_guest_is_redirected_from_the_dashboard_to_the_login_page(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Coffee Hotel')
            ->assertDontSee('Laravel');
    }

    public function test_redirects_respect_https_host_forwarded_by_local_ngrok_proxy(): void
    {
        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders([
                'X-Forwarded-Host' => 'coffee-hotel.ngrok-free.app',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Port' => '443',
            ])
            ->get('/');

        $response->assertRedirect('https://coffee-hotel.ngrok-free.app/login');
    }
}
