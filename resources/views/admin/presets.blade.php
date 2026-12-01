<section aria-labelledby="preset-title">
    <p class="eyebrow">{{ __('workspace.harom_mentett_kiindulopont') }}</p><h2 id="preset-title">{{ __('workspace.valassz_hangulatot') }}</h2>
    <p class="settings-note">{{ __('workspace.egy_kattintassal_alkalmazhatod_a_szakagi_szineket_betuket_es_elrendezest') }}</p>
    <div class="preset-grid">@foreach(array_keys(config('branding.presets')) as $key)
        @php($preset = app(\App\Services\Branding::class)->preset($key))
        <form class="preset-card {{ $salon->theme === $key ? 'selected' : '' }}" method="post" action="{{ route('admin.branding.preset') }}">@csrf<input type="hidden" name="preset" value="{{ $key }}">
            <img src="{{ asset('assets/showroom-v171/'.$key.'/hero-480.webp') }}" alt="{{ $preset['label'] }} {{ __('workspace.arculat_hangulatkepe') }}" width="800" height="500" loading="lazy">
            <div class="preset-copy"><h2>{{ ['salon' => 'Maison', 'barber' => 'Brass', 'nails' => __('showroom.nails_name')][$key] }} · {{ $preset['label'] }}</h2><p>{{ $preset['description'] }}</p>@if($salon->theme === $key)<span class="badge completed">{{ __('workspace.jelenlegi_profil') }}</span>@endif<button class="button {{ $salon->theme !== $key ? 'secondary' : '' }}" type="submit" aria-label="{{ $preset['label'] }} {{ __('workspace.arculat_alkalmazasa_44cb4') }}">{{ $salon->theme === $key ? __('workspace.alapbeallitasok_visszaallitasa') : __('workspace.arculat_alkalmazasa') }} <x-icon name="check" /></button></div>
        </form>
    @endforeach</div>
</section>
