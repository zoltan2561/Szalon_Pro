<form method="post" class="panel" action="{{ route('admin.settings.save') }}">
    @csrf
    <input type="hidden" name="settings_section" value="regional">
    <h2>{{ __('regional.settings') }}</h2>
    <fieldset><legend>{{ __('regional.locales') }}</legend>
        @foreach(\App\Models\Salon::SupportedLocales as $language)
            <label class="check"><input name="enabled_locales[]" type="checkbox" value="{{ $language }}" @checked(in_array($language, (array) old('enabled_locales', $salon->languages()), true))><span>{{ __('regional.'.$language) }}</span></label>
        @endforeach
    </fieldset>
    <div class="form-grid">
        <label>{{ __('regional.default') }}<select name="default_locale" required>
            @foreach(\App\Models\Salon::SupportedLocales as $language)<option value="{{ $language }}" @selected(old('default_locale', $salon->default_locale) === $language)>{{ __('regional.'.$language) }}</option>@endforeach
        </select></label>
        <label>{{ __('regional.currency') }}<select name="currency" required>
            @foreach(\App\Services\Money::Currencies as $currency)<option value="{{ $currency }}" @selected(old('currency', $salon->currency) === $currency)>{{ $currency }}</option>@endforeach
        </select></label>
    </div>
    @if(app(\App\Services\SalonRegionalSettings::class)->hasAmounts())
        <label class="check"><input type="checkbox" name="confirm_currency" value="1"><span>{{ __('regional.confirm') }}</span></label>
    @endif
    <button class="button secondary">{{ __('regional.save') }}</button>
</form>
