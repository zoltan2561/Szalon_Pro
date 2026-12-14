<section id="megrendeles" class="hub-section hub-trial" aria-labelledby="trial-title">
    <span id="proba" aria-hidden="true"></span>
    <div class="hub-wrap">
        <h2 id="trial-title">{{ __('trial.title') }}</h2>
        <p class="hub-trial-offer" data-order-offer><strong>{{ __('trial.product') }}</strong> · {{ __('trial.price') }}</p>
        <p>{{ __('trial.intro') }}</p>
        <p>{{ __('trial.next') }}</p>
        @if(session('trial_received'))
            <p role="status">{{ __('trial.received') }}</p>
        @else
            <form method="post" action="{{ route('trial.store') }}#megrendeles">
                @csrf
                <div hidden><label>{{ __('trial.website') }}<input name="website" tabindex="-1" autocomplete="off"></label></div>
                @foreach(['name'=>'text','slug'=>'text','email'=>'email','phone'=>'tel'] as $field=>$type)
                    <label>{{ __('trial.'.$field) }}
                        <input type="{{ $type }}" name="{{ $field }}" value="{{ old($field) }}" @required($field !== 'phone')>
                        @error($field)<span role="alert">{{ $message }}</span>@enderror
                    </label>
                @endforeach
                <label>{{ __('trial.theme') }}
                    <select name="theme" required>
                        @foreach(__('trial.themes') as $value=>$label)<option value="{{ $value }}" @selected(old('theme') === $value)>{{ $label }}</option>@endforeach
                    </select>
                    @error('theme')<span role="alert">{{ $message }}</span>@enderror
                </label>
                <div class="trial-consent"><label><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> {{ __('trial.consent') }}</label>
                    <a href="https://szoftlab.hu/adatkezeles">{{ __('trial.privacy') }}</a>
                    @error('consent')<span role="alert">{{ $message }}</span>@enderror
                </div>
                <button class="button" type="submit">{{ __('trial.submit') }}</button>
            </form>
        @endif
    </div>
</section>
