<?php

namespace Rajucs\ConsentLedger\Http;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A choice looks like {"categories": {"analytics": true, "marketing": false}}.
 * Anything left out is off, so {"categories": {}} rejects everything.
 */
class StoreConsentRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $keys = implode(',', array_keys((array) config('consent.categories')));

        return [
            // Naming the keys makes an unknown category an error.
            'categories' => ['present', 'array:'.$keys],
            'categories.*' => ['boolean'],
        ];
    }

    /** @return array<string, bool> */
    public function categories(): array
    {
        return array_map(
            fn (mixed $value): bool => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            (array) $this->validated('categories'),
        );
    }
}
