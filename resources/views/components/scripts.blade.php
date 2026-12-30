{{-- Put this in <head>. Pass :styles="false" to use your own CSS. --}}
@props(['styles' => true])

@if ($styles)
    <link rel="stylesheet" href="{{ \Rajucs\ConsentLedger\Http\AssetController::url('style') }}">
@endif
<script
    src="{{ \Rajucs\ConsentLedger\Http\AssetController::url('script') }}"
    defer
    data-consent-runtime
    data-cookie="{{ config('consent.cookie.name') }}"
    data-version="{{ config('consent.policy_version') }}"
    data-url="{{ route('consent.store') }}"
    data-token-url="{{ route('consent.token') }}"
></script>
