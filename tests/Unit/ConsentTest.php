<?php

namespace Rajucs\ConsentLedger\Tests\Unit;

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Event;
use Rajucs\ConsentLedger\Events\ConsentChanged;
use Rajucs\ConsentLedger\Events\ConsentGiven;
use Rajucs\ConsentLedger\Events\ConsentWithdrawn;
use Rajucs\ConsentLedger\Facades\Consent;
use Rajucs\ConsentLedger\Models\ConsentRecord;
use Rajucs\ConsentLedger\Tests\TestCase;

class ConsentTest extends TestCase
{
    private const VISITOR = '0b0e6c1e-6f0a-4c3e-9a57-1f2f3a4b5c6d';

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([ConsentGiven::class, ConsentChanged::class, ConsentWithdrawn::class]);
    }

    public function test_only_necessary_is_allowed_before_a_choice(): void
    {
        $this->assertNull(Consent::current());
        $this->assertTrue(Consent::allows('necessary'));
        $this->assertFalse(Consent::allows('analytics'));
    }

    public function test_the_first_choice_is_recorded_as_given(): void
    {
        $record = Consent::record(['analytics' => true]);

        $this->assertSame('given', $record->action);
        $this->assertTrue(Consent::allows('analytics'));
        $this->assertFalse(Consent::allows('marketing'));
        Event::assertDispatched(ConsentGiven::class);
    }

    public function test_input_cannot_disable_necessary_or_add_categories(): void
    {
        $record = Consent::record(['necessary' => false, 'evil' => true, 'analytics' => 'yes']);

        $this->assertSame(['necessary' => true, 'analytics' => false, 'marketing' => false], $record->categories);
    }

    public function test_a_different_choice_is_recorded_as_changed(): void
    {
        Consent::record(['analytics' => true]);

        $this->assertSame('changed', Consent::record([])->action);
        Event::assertDispatched(ConsentChanged::class);
    }

    public function test_the_same_choice_again_adds_nothing(): void
    {
        Consent::record(['analytics' => true]);
        Consent::record(['analytics' => true]);

        $this->assertSame(1, ConsentRecord::count());
        Event::assertNotDispatched(ConsentChanged::class);
    }

    public function test_withdrawing_turns_optional_categories_off(): void
    {
        Consent::record(['analytics' => true, 'marketing' => true]);

        $this->assertSame('withdrawn', Consent::withdraw()?->action);
        $this->assertFalse(Consent::allows('analytics'));
        Consent::withdraw();

        $this->assertSame(2, ConsentRecord::count());
        Event::assertDispatchedTimes(ConsentWithdrawn::class, 1);
    }

    public function test_rejecting_again_after_a_withdrawal_adds_nothing(): void
    {
        Consent::record(['analytics' => true]);
        Consent::withdraw();

        $this->assertSame('withdrawn', Consent::record([])->action);
        $this->assertSame(2, ConsentRecord::count());
        $this->assertSame('given', Consent::record(['analytics' => true])->action);
    }

    public function test_there_is_nothing_to_withdraw_without_a_choice(): void
    {
        $this->assertNull(Consent::withdraw());
        $this->assertSame(0, ConsentRecord::count());
    }

    public function test_the_choice_is_read_from_the_cookie(): void
    {
        $this->sendCookie(['visitor' => self::VISITOR, 'version' => 1, 'categories' => ['analytics' => true]]);

        $this->assertTrue(Consent::allows('analytics'));
        $this->assertSame(self::VISITOR, Consent::record([])->visitor_id);
    }

    public function test_a_new_policy_version_asks_again(): void
    {
        $this->sendCookie(['visitor' => self::VISITOR, 'version' => 1, 'categories' => ['analytics' => true]]);
        config()->set('consent.policy_version', 2);

        $this->assertNull(Consent::current());
        $this->assertFalse(Consent::allows('analytics'));
    }

    public function test_a_malformed_cookie_is_ignored(): void
    {
        $this->sendCookie(['visitor' => 'not-a-uuid', 'version' => 1, 'categories' => ['analytics' => true]]);

        $this->assertNull(Consent::current());
        $this->assertNotSame('not-a-uuid', Consent::record([])->visitor_id);
    }

    public function test_the_cookie_is_readable_by_javascript(): void
    {
        Consent::record(['analytics' => true]);

        $cookie = Cookie::queued('consent');

        $this->assertNotNull($cookie);
        $this->assertFalse($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_no_ip_is_stored_by_default(): void
    {
        $this->assertNull(Consent::record([])->ip_hash);
    }

    public function test_the_ip_is_stored_only_as_a_keyed_hash(): void
    {
        config()->set('consent.store_ip_hash', true);
        config()->set('app.key', 'test-key');
        app('request')->server->set('REMOTE_ADDR', '203.0.113.7');

        $record = Consent::record([]);

        $this->assertSame(hash_hmac('sha256', '203.0.113.7', 'test-key'), $record->ip_hash);
        $this->assertStringNotContainsString('203.0.113.7', (string) json_encode($record->getAttributes()));
    }

    /** @param  array<string, mixed>  $value */
    private function sendCookie(array $value): void
    {
        app('request')->cookies->set('consent', (string) json_encode($value));
    }
}
