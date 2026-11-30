@php
    $setupSalon = $salon ?? \App\Models\Salon::current();
    $setupSteps = app(\App\Services\SalonSetup::class)->steps($setupSalon);
@endphp
<details class="panel setup-guide" @if(collect($setupSteps)->contains('complete', false)) open @endif>
    <summary>{{ collect($setupSteps)->contains('complete', false) ? __('workspace.a_szalonod_indulasi_teendoi') : __('workspace.minden_keszen_all') }}</summary>
    <p>{{ __('workspace.ha_egyedul_dolgozol_magadat_is_vedd_fel_munkatarskent') }}</p>
    <ul style="list-style:none;padding:0;margin:1rem 0;display:grid;gap:.75rem">
        @foreach($setupSteps as $step)
        <li><span aria-label="{{ $step['complete'] ? __('workspace.kesz') : __('workspace.kitoltendo') }}">{{ $step['complete'] ? '✓' : '○' }}</span> <a href="{{ $step['url'] }}" style="text-decoration:underline">{{ $step['label'] }}</a></li>
        @endforeach
    </ul>
    <p><a href="{{ route('admin.settings').'#settings-content' }}">{{ __('workspace.a_vendegoldal_szovegeinek_szerkesztese') }}</a></p>
    <p><a href="{{ route('admin.google.index') }}">{{ __('workspace.google_naptar_osszekotese') }}</a> {{ __('workspace.opcionalis') }}</p>
</details>
