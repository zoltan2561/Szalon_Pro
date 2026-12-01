@extends('layouts.admin')
@section('title', __('launch.'.$step))
@section('content')
<section id="launch-{{ $step }}" class="panel launch-page launch-editor">
    <p class="eyebrow">{{ __('launch.title') }} · {{ array_search($step, array_keys($steps), true) + 1 }}/6</p>
    <h1>{{ __('launch.'.$step) }}</h1><p>{{ __('launch.'.$step.'_hint') }}</p>
    @if($step === 'services')
        <form method="post" action="{{ route('admin.launch.save', $step) }}">@csrf
            <h2>{{ __('launch.custom_service') }}</h2>
            <input type="hidden" name="entry" value="custom">
            <label>{{ __('workspace.megnevezes') }}<input required maxlength="120" name="name" value="{{ old('name') }}"></label>
            <label>{{ __('workspace.kategoria') }}<input required maxlength="80" name="category" value="{{ old('category') }}"></label>
            <div class="form-grid">
                <label>{{ __('workspace.idotartam_perc') }}<input required type="number" min="5" max="720" name="duration_minutes" value="{{ old('duration_minutes', 30) }}"></label>
                <label>{{ __('workspace.ar') }}{{ $salon->currency }})<input required type="number" min="0" max="10000000" name="price" value="{{ old('price') }}"></label>
            </div>
            <div class="actions"><button class="button">{{ __('launch.save_next') }}</button><button class="button secondary" name="another" value="1">{{ __('launch.save_another') }}</button></div>
        </form>
        @unless($steps['services'] === 'done')
        <details><summary>{{ __('launch.optional_templates') }}</summary>
        @foreach(['salon','barber','nails'] as $theme)
            <details class="launch-template"><summary>{{ __('launch.'.$theme) }}</summary>
            <ul>@foreach($setup->template($theme, $salon->currency) as $row)
                <li>{{ $row['name'] }} · {{ $row['duration_minutes'] }} {{ __('workspace.perc') }} · {{ \App\Services\Money::format($row['price']) }}</li>
            @endforeach</ul>
            <form method="post" action="{{ route('admin.launch.save', $step) }}">@csrf<input type="hidden" name="theme" value="{{ $theme }}"><button class="button">{{ __('launch.add') }}</button></form>
            </details>
        @endforeach
        </details>
        @endunless
        <a class="button secondary" href="{{ route('admin.services') }}">{{ __('launch.catalog') }}</a>
    @elseif($step === 'staff' && $steps['staff'] !== 'empty')
        <a class="button secondary" href="{{ route('admin.staff') }}">{{ __('launch.team') }}</a>
        @if($steps['staff'] === 'partial')<a class="button secondary" href="{{ route('admin.services') }}">{{ __('launch.catalog') }}</a>@endif
    @else
        <form method="post" action="{{ route('admin.launch.save', $step) }}" enctype="multipart/form-data">@csrf
        @switch($step)
        @case('business')
            <label>{{ __('workspace.fo_uzenet') }}<input name="tagline" maxlength="150" value="{{ old('tagline', $salon->tagline) }}"></label>
            <label>{{ __('workspace.bemutatkozas') }}<textarea name="about" maxlength="5000">{{ old('about', $salon->about) }}</textarea></label>
            @foreach(['name' => 'szalon_neve','address' => 'cim','phone' => 'telefon','email' => 'e_mail'] as $field => $label)
                <label>{{ __('workspace.'.$label) }}<input type="{{ ['email' => 'email', 'phone' => 'tel'][$field] ?? 'text' }}" name="{{ $field }}" required value="{{ old($field, $salon->$field) }}"></label>
            @endforeach
        @break
        @case('hours')
            <fieldset><legend>{{ __('launch.schedule') }}</legend>
            @foreach(['hetfo','kedd','szerda','csutortok','pentek','szombat','vasarnap'] as $day)
                <label class="launch-day"><input type="checkbox" name="days[]" value="{{ $loop->iteration }}" @checked(in_array($loop->iteration, old('days', $salon->opening_hours ? array_keys(array_filter($salon->opening_hours)) : [1,2,3,4,5])))>{{ __('workspace.'.$day) }}</label>
            @endforeach</fieldset>
            @php($range = collect($salon->opening_hours)->filter()->first()[0] ?? ['09:00', '17:00'])
            <div class="form-grid"><label>{{ __('workspace.kezdes_05d21') }}<input type="time" name="start" required value="{{ old('start', $range[0]) }}"></label>
            <label>{{ __('workspace.zaras') }}<input type="time" name="end" required value="{{ old('end', $range[1]) }}"></label></div>
            <a href="{{ route('admin.settings').'#settings-hours' }}">{{ __('launch.advanced_hours') }}</a>
        @break
        @case('staff')
            <label>{{ __('workspace.nev') }}<input name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="120"></label><p>{{ __('launch.solo') }}</p>
            <a href="{{ route('admin.staff') }}">{{ __('launch.team') }}</a>
        @break
        @case('brand')
            <label>{{ __('launch.brand_colour') }}<input type="color" name="accent" value="{{ old('accent', $salon->accent) }}"></label>
            @foreach(['logo'=>'logo','hero_image'=>'hero'] as $name=>$key)<label>{{ __('launch.'.$key) }}<input name="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp"></label>@endforeach
            <label class="check"><input type="checkbox" name="content_rights" value="1"><span>{{ __('workspace.a_megadott_szovegek_es_kepek_felhasznalasara_jogosult_vagyok') }}</span></label>
        @break
        @case('policy')
            <p>{{ __('launch.review_policy') }}</p>
            <label>{{ __('workspace.foglalasi_feltetelek') }}<textarea rows="5" name="terms" required maxlength="5000">{{ old('terms', $salon->terms ?: __('launch.terms_draft')) }}</textarea></label>
            <label>{{ __('workspace.adatkezelesi_tajekoztato') }}<textarea rows="7" name="privacy" required maxlength="10000">{{ old('privacy', $setup->usablePrivacy($salon->privacy) ? $salon->privacy : __('launch.privacy_draft', ['name'=>$salon->name,'address'=>$salon->address,'email'=>$salon->email])) }}</textarea></label>
        @break
        @endswitch
        <button class="button">{{ __('launch.save') }}</button>
        </form>
    @endif
</section>
@endsection
