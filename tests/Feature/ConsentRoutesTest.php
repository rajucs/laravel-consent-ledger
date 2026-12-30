<?php

namespace Rajucs\ConsentLedger\Tests\Feature;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Rajucs\ConsentLedger\Models\ConsentRecord;
use Rajucs\ConsentLedger\Tests\TestCase;

class ConsentRoutesTest extends TestCase
{
    public function test_a_choice_is_stored_and_the_cookie_is_not_encrypted(): void
    {
        $response = $this->postJson('/consent', ['categories' => ['analytics' => true]])
            ->assertOk()
            ->assertExactJson([
                'categories' => ['necessary' => true, 'analytics' => true, 'marketing' => false],
                'policy_version' => 1,
            ]);

        $record = ConsentRecord::sole();

        $response->assertPlainCookie('consent', $this->cookieValue($record->visitor_id, ['necessary' => true, 'analytics' => true, 'marketing' => false]));
    }

    public function test_an_empty_choice_rejects_everything_optional(): void
    {
        $this->postJson('/consent', ['categories' => []])
            ->assertOk()
            ->assertJsonPath('categories.analytics', false)
            ->assertJsonPath('categories.necessary', true);
    }

    public function test_the_cookie_keeps_the_same_visitor_across_requests(): void
    {
        $cookie = $this->postJson('/consent', ['categories' => ['analytics' => true]])
            ->getCookie('consent', decrypt: false);

        $this->withCookieFromBrowser((string) $cookie?->getValue())
            ->deleteJson('/consent')
            ->assertOk()
            ->assertJsonPath('categories.analytics', false);

        $this->assertSame(['given', 'withdrawn'], ConsentRecord::orderBy('id')->pluck('action')->all());
        $this->assertSame(1, ConsentRecord::distinct()->count('visitor_id'));
    }

    public function test_withdrawing_without_a_choice_does_nothing(): void
    {
        $this->deleteJson('/consent')->assertNoContent();

        $this->assertSame(0, ConsentRecord::count());
    }

    /** @param  array<string, mixed>  $payload */
    #[DataProvider('invalidPayloads')]
    public function test_invalid_input_is_refused(array $payload): void
    {
        $this->postJson('/consent', $payload)->assertUnprocessable();

        $this->assertSame(0, ConsentRecord::count());
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function invalidPayloads(): array
    {
        return [
            'nothing' => [[]],
            'not a map' => [['categories' => 'all']],
            'unknown category' => [['categories' => ['evil' => true]]],
            'list instead of map' => [['categories' => [true]]],
            'not a boolean' => [['categories' => ['analytics' => 'maybe']]],
        ];
    }

    public function test_requests_are_rate_limited_across_both_routes(): void
    {
        config()->set('consent.rate_limit', 2);

        $this->send()->assertOk();
        $this->deleteJson('/consent')->assertSuccessful();
        $this->send()->assertTooManyRequests();
    }

    public function test_a_request_without_a_csrf_token_is_refused(): void
    {
        // Laravel skips the CSRF check in tests unless the environment differs.
        $this->app['env'] = 'production';

        $this->send()->assertStatus(419);
        $this->deleteJson('/consent')->assertStatus(419);
        $this->assertSame(0, ConsentRecord::count());
    }

    private function send(): TestResponse
    {
        return $this->postJson('/consent', ['categories' => ['analytics' => true]]);
    }

    private function withCookieFromBrowser(string $value): static
    {
        // Each real request gets its own Consent; a test shares one app.
        $this->app->forgetScopedInstances();

        return $this->withCredentials()->withUnencryptedCookie('consent', $value);
    }

    /** @param  array<string, bool>  $categories */
    private function cookieValue(string $visitor, array $categories): string
    {
        return (string) json_encode(['visitor' => $visitor, 'version' => 1, 'categories' => $categories]);
    }
}
