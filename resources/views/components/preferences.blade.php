{{-- A native <dialog> traps focus and closes on Escape without extra code. --}}
<dialog class="consent consent-dialog" aria-labelledby="consent-dialog-title" data-consent-dialog>
    <div class="consent-dialog-head">
        <h2 id="consent-dialog-title">{{ __('consent::consent.dialog_title') }}</h2>
        <button type="button" class="consent-close" data-consent-close aria-label="{{ __('consent::consent.close') }}">&times;</button>
    </div>
    <p>{{ __('consent::consent.dialog_message') }}</p>

    <ul class="consent-categories">
        @foreach (config('consent.categories') as $key => $category)
            @php($locked = $key === \Rajucs\ConsentLedger\Consent::ALWAYS_ON)
            <li>
                <label for="consent-{{ $key }}">
                    <span>
                        {{ $category['label'] }}
                        @if ($locked)
                            <small>({{ __('consent::consent.always_on') }})</small>
                        @endif
                    </span>
                    <input type="checkbox" id="consent-{{ $key }}" aria-describedby="consent-{{ $key }}-description"
                        @if ($locked) checked disabled @else data-consent-category="{{ $key }}" @endif>
                </label>
                <p id="consent-{{ $key }}-description">{{ $category['description'] ?? '' }}</p>
            </li>
        @endforeach
    </ul>

    <p class="consent-error" role="alert" data-consent-error data-message="{{ __('consent::consent.error') }}"></p>

    <div class="consent-actions">
        <button type="button" class="consent-button" data-consent-accept>{{ __('consent::consent.accept') }}</button>
        <button type="button" class="consent-button" data-consent-reject>{{ __('consent::consent.reject') }}</button>
        <button type="button" class="consent-button consent-button-outline" data-consent-save>{{ __('consent::consent.save') }}</button>
    </div>
</dialog>
