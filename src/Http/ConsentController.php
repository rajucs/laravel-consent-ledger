<?php

namespace Rajucs\ConsentLedger\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Rajucs\ConsentLedger\Consent;
use Rajucs\ConsentLedger\Models\ConsentRecord;

// Consent is injected per method: Laravel may reuse a controller instance, and
// Consent holds state for one request only.
class ConsentController
{
    public function store(StoreConsentRequest $request, Consent $consent): JsonResponse
    {
        return $this->respond($consent->record($request->categories()));
    }

    public function destroy(Consent $consent): JsonResponse|Response
    {
        $record = $consent->withdraw();

        return $record === null ? response()->noContent() : $this->respond($record);
    }

    // The web middleware adds a fresh CSRF cookie to this empty response.
    public function token(): Response
    {
        return response()->noContent();
    }

    private function respond(ConsentRecord $record): JsonResponse
    {
        return new JsonResponse([
            'categories' => $record->categories,
            'policy_version' => $record->policy_version,
        ]);
    }
}
