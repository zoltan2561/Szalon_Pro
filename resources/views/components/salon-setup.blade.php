@php
    $setupSalon = $salon ?? \App\Models\Salon::current();
    $setupSteps = app(\App\Services\SalonSetup::class)->steps($setupSalon);
@endphp
<details class="panel setup-guide" @if(collect($setupSteps)->contains('complete', false)) open @endif>
    <summary>{{ collect($setupSteps)->contains('complete', false) ? 'A szalonod indulási teendői' : 'Minden készen áll' }}</summary>
    <p>Ha egyedül dolgozol, magadat is vedd fel munkatársként.</p>
    <ul style="list-style:none;padding:0;margin:1rem 0;display:grid;gap:.75rem">
        @foreach($setupSteps as $step)
        <li><span aria-label="{{ $step['complete'] ? 'Kész' : 'Kitöltendő' }}">{{ $step['complete'] ? '✓' : '○' }}</span> <a href="{{ $step['url'] }}" style="text-decoration:underline">{{ $step['label'] }}</a></li>
        @endforeach
    </ul>
    <p><a href="{{ route('admin.settings').'#settings-content' }}">A vendégoldal szövegeinek szerkesztése</a></p>
    <p><a href="{{ route('admin.google.index') }}">Google Naptár összekötése</a> (opcionális)</p>
</details>
