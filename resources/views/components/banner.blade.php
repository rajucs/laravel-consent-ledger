{{--
    Put this right after <body>, so keyboard users reach it first.
    It is the same for every visitor, so the page can be cached. JavaScript
    decides whether to show it.
--}}
@props(['launcher' => true])

<section class="consent consent-banner" aria-labelledby="consent-title" data-consent-banner hidden>
    <div class="consent-text">
        <h2 id="consent-title">{{ __('consent::consent.title') }}</h2>
        <p>
            {{ __('consent::consent.message') }}
            @if (config('consent.policy_url'))
                <a href="{{ config('consent.policy_url') }}">{{ __('consent::consent.policy') }}</a>
            @endif
        </p>
        <p class="consent-error" role="alert" data-consent-error data-message="{{ __('consent::consent.error') }}"></p>
    </div>
    <div class="consent-actions">
        <button type="button" class="consent-button" data-consent-accept>{{ __('consent::consent.accept') }}</button>
        <button type="button" class="consent-button" data-consent-reject>{{ __('consent::consent.reject') }}</button>
        <button type="button" class="consent-link" data-consent-open aria-haspopup="dialog">{{ __('consent::consent.choose') }}</button>
    </div>
</section>

@if ($launcher)
    <button type="button" class="consent consent-launcher" data-consent-open data-consent-launcher aria-haspopup="dialog" hidden>
        {{ __('consent::consent.settings') }}
    </button>
@endif

<p class="consent-sr-only" role="status" data-consent-status data-message="{{ __('consent::consent.saved') }}"></p>
