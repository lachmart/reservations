<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_page_names_the_controller_and_is_linked(): void
    {
        $this->get('/ochrana-osobnich-udaju')->assertOk()
            ->assertSee(config('contact.ico'))
            ->assertSee(config('contact.email'));

        // Footer, connector guide and sitemap.
        foreach (['/', '/ai', '/sitemap.xml'] as $page) {
            $this->get($page)->assertOk()->assertSee(route('privacy'));
        }
    }

    public function test_booking_card_links_to_the_privacy_page(): void
    {
        $uri = $this->postJson('/mcp/reservations', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'resources/list'])
            ->json('result.resources.0.uri');

        $html = $this->postJson('/mcp/reservations', [
            'jsonrpc' => '2.0', 'id' => 2, 'method' => 'resources/read', 'params' => ['uri' => $uri],
        ])->assertOk()->json('result.contents.0.text');

        $this->assertStringContainsString(route('privacy'), $html);
    }
}
