<?php

namespace Rajucs\ConsentLedger;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Rajucs\ConsentLedger\Events\ConsentChanged;
use Rajucs\ConsentLedger\Events\ConsentGiven;
use Rajucs\ConsentLedger\Events\ConsentWithdrawn;
use Rajucs\ConsentLedger\Ledger\HashChain;
use Rajucs\ConsentLedger\Models\ConsentRecord;

/**
 * Reads and records the current visitor's choice.
 *
 * The cookie says what to run in this browser. It is not proof: the visitor can
 * edit it. The ledger is the record, so it decides what counts as a change.
 */
class Consent
{
    public const ALWAYS_ON = 'necessary';

    /** The choice made during this request, before its cookie comes back. */
    private ?ConsentRecord $recorded = null;

    public function __construct(private readonly HashChain $chain) {}

    public function allows(string $category): bool
    {
        if ($category === self::ALWAYS_ON) {
            return true;
        }

        return ($this->current()[$category] ?? false) === true;
    }

    /**
     * The visitor's choice, or null if they have not made one under the current
     * policy version.
     *
     * @return array<string, bool>|null
     */
    public function current(): ?array
    {
        if ($this->recorded !== null) {
            return $this->recorded->categories;
        }

        $cookie = $this->cookie();

        if ($cookie === null || $cookie['version'] !== $this->policyVersion()) {
            return null;
        }

        return $this->normalise($cookie['categories']);
    }

    /**
     * Record a choice. Categories that are missing or not exactly true are off.
     * Submitting the same choice again adds no row and fires no event.
     *
     * If you call this inside your own transaction, let that transaction retry:
     * DB::transaction($callback, attempts: 5). MariaDB 11.6 and newer rejects
     * the write when another one landed after your transaction started reading.
     *
     * @param  array<array-key, mixed>  $categories
     */
    public function record(array $categories): ConsentRecord
    {
        $visitorId = $this->visitorId();
        $categories = $this->normalise($categories);
        $last = $this->lastRecord($visitorId);

        if ($last !== null && $this->matches($last, $categories)) {
            return $this->remember($last);
        }

        $first = $last === null || $last->action === 'withdrawn';
        $record = $this->append($visitorId, $first ? 'given' : 'changed', $categories);

        event($first ? new ConsentGiven($record) : new ConsentChanged($record));

        return $record;
    }

    /**
     * Turn off everything optional. Returns null if this visitor never made a
     * choice, because there is nothing to withdraw.
     */
    public function withdraw(): ?ConsentRecord
    {
        $visitorId = $this->visitorId();
        $last = $this->lastRecord($visitorId);

        if ($last === null) {
            return null;
        }

        if ($last->action === 'withdrawn') {
            return $this->remember($last);
        }

        $record = $this->append($visitorId, 'withdrawn', $this->normalise([]));

        event(new ConsentWithdrawn($record));

        return $record;
    }

    /** @param  array<string, bool>  $categories */
    private function append(string $visitorId, string $action, array $categories): ConsentRecord
    {
        return $this->remember($this->chain->append([
            'visitor_id' => $visitorId,
            'action' => $action,
            'categories' => $categories,
            'policy_version' => $this->policyVersion(),
            'ip_hash' => $this->ipHash(),
        ]));
    }

    /** Keep the choice for this request and send it to the browser. */
    private function remember(ConsentRecord $record): ConsentRecord
    {
        // Readable by JavaScript on purpose, so scripts can be released on
        // cached pages.
        Cookie::queue(Cookie::make(
            name: (string) config('consent.cookie.name'),
            value: json_encode([
                'visitor' => $record->visitor_id,
                'version' => $record->policy_version,
                'categories' => $record->categories,
            ], JSON_THROW_ON_ERROR),
            minutes: (int) config('consent.cookie.days') * 24 * 60,
            httpOnly: false,
            sameSite: 'lax',
        ));

        return $this->recorded = $record;
    }

    /** @return array{visitor: string, version: int, categories: array<array-key, mixed>}|null */
    private function cookie(): ?array
    {
        $raw = $this->request()->cookie((string) config('consent.cookie.name'));
        $data = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($data)
            || ! is_string($data['visitor'] ?? null)
            || ! Str::isUuid($data['visitor'])
            || ! is_int($data['version'] ?? null)
            || ! is_array($data['categories'] ?? null)) {
            return null;
        }

        return [
            'visitor' => $data['visitor'],
            'version' => $data['version'],
            'categories' => $data['categories'],
        ];
    }

    private function visitorId(): string
    {
        return $this->recorded->visitor_id ?? $this->cookie()['visitor'] ?? (string) Str::uuid();
    }

    private function lastRecord(string $visitorId): ?ConsentRecord
    {
        return ConsentRecord::query()->where('visitor_id', $visitorId)->latest('id')->first();
    }

    /** @param  array<string, bool>  $categories */
    private function matches(ConsentRecord $record, array $categories): bool
    {
        // == ignores key order, which the database may change.
        return $record->policy_version === $this->policyVersion() && $record->categories == $categories;
    }

    /**
     * Only configured categories, each a real boolean.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<string, bool>
     */
    private function normalise(array $input): array
    {
        $categories = [self::ALWAYS_ON => true];

        foreach (array_keys((array) config('consent.categories')) as $key) {
            $key = (string) $key;

            if ($key !== self::ALWAYS_ON) {
                $categories[$key] = ($input[$key] ?? false) === true;
            }
        }

        return $categories;
    }

    private function ipHash(): ?string
    {
        $ip = $this->request()->ip();

        if (! config('consent.store_ip_hash') || $ip === null) {
            return null;
        }

        return hash_hmac('sha256', $ip, (string) config('app.key'));
    }

    private function policyVersion(): int
    {
        return (int) config('consent.policy_version');
    }

    private function request(): Request
    {
        return app(Request::class);
    }
}
