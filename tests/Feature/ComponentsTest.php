<?php

namespace Rajucs\ConsentLedger\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Rajucs\ConsentLedger\Tests\TestCase;

class ComponentsTest extends TestCase
{
    public function test_the_banner_starts_hidden_with_equal_accept_and_reject_buttons(): void
    {
        $html = Blade::render('<x-consent::banner />');

        $this->assertStringContainsString('data-consent-banner hidden', $html);
        $this->assertStringContainsString('class="consent-button" data-consent-accept', $html);
        $this->assertStringContainsString('class="consent-button" data-consent-reject', $html);
    }

    public function test_the_policy_link_and_launcher_are_optional(): void
    {
        $this->assertStringNotContainsString('<a href', Blade::render('<x-consent::banner />'));
        $this->assertStringNotContainsString('data-consent-launcher', Blade::render('<x-consent::banner :launcher="false" />'));

        config()->set('consent.policy_url', '/privacy');

        $this->assertStringContainsString('<a href="/privacy">', Blade::render('<x-consent::banner />'));
    }

    public function test_necessary_cannot_be_unticked_in_the_dialog(): void
    {
        $html = Blade::render('<x-consent::preferences />');

        $this->assertStringContainsString('checked disabled', $html);
        $this->assertStringNotContainsString('data-consent-category="necessary"', $html);
        $this->assertStringContainsString('data-consent-category="analytics"', $html);
    }

    public function test_the_script_tag_carries_its_settings(): void
    {
        config()->set('consent.policy_version', 3);

        $html = Blade::render('<x-consent::scripts />');

        $this->assertStringContainsString('data-version="3"', $html);
        $this->assertStringContainsString('data-url="http://localhost/consent"', $html);
        $this->assertStringContainsString('rel="stylesheet"', $html);
        $this->assertStringNotContainsString('rel="stylesheet"', Blade::render('<x-consent::scripts :styles="false" />'));
    }

    public function test_the_assets_are_served_without_cookies(): void
    {
        foreach (['script' => 'text/javascript', 'style' => 'text/css'] as $asset => $type) {
            $response = $this->get("/consent/{$asset}")
                ->assertOk()
                ->assertHeader('Content-Type', "{$type}; charset=UTF-8");

            $this->assertSame([], $response->headers->getCookies());
        }
    }

    public function test_the_token_route_sends_a_csrf_cookie(): void
    {
        $this->get('/consent/token')->assertNoContent()->assertCookie('XSRF-TOKEN');
    }
}
