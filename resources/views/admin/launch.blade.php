@extends('layouts.admin')
@section('title', __('launch.title'))
@section('content')
<div class="launch-page">
@if($screen === 'welcome')
    <section class="panel launch-intro">
        <p class="eyebrow">{{ __('launch.title') }}</p>
        <h1>{{ __('launch.welcome', ['name' => auth()->user()->name]) }}</h1>
        <p>{{ __('launch.intro') }}</p>
        <a class="button" href="{{ route('admin.launch') }}">{{ __('launch.start') }}</a>
    </section>
@elseif(in_array($screen, ['finished', 'share'], true))
    <section class="panel launch-intro">
        <p class="eyebrow">{{ $salon->name }}</p>
        <h1>{{ __('launch.'.$screen) }}</h1><p>{{ __('launch.share_hint') }}</p>
        <label>{{ __('workspace.foglalasi_link') }}<input id="launch-link" readonly value="{{ route('booking.form') }}"></label>
        <div class="actions"><button class="button" type="button" data-launch-copy data-success="{{ __('launch.copied') }}" data-manual="{{ __('launch.manual') }}">{{ __('launch.copy') }}</button>
        <a class="button secondary" download href="{{ route('admin.launch.qr') }}">{{ __('workspace.qr_letoltese_svg') }}</a></div>
        <div class="actions">
            @foreach(['instagram' => 'Instagram', 'facebook' => 'Facebook', 'google' => __('launch.google_business')] as $source => $label)
                <button type="button" class="button secondary" data-launch-copy data-url="{{ app(\App\Services\BookingLinks::class)->url($source) }}" data-success="{{ __('launch.copied') }}" data-manual="{{ __('launch.manual') }}">{{ $label }}</button>
            @endforeach
        </div>
        <p role="status" data-copy-status></p>
        @php
            $embedSnippet = '<a href="'.e(route('booking.form')).'" target="_blank" rel="noopener noreferrer">'.e(__('launch.embed_label', ['name' => $salon->name])).'</a>';
        @endphp
        <div class="share-tools" data-share-scope>
            <h2>{{ __('launch.embed_title') }}</h2>
            <p class="share-hint">{{ __('launch.embed_hint') }}</p>
            <label>{{ __('launch.embed_code') }}<textarea id="share-embed-code" readonly rows="3" spellcheck="false">{{ $embedSnippet }}</textarea></label>
            <div class="actions"><button type="button" class="button" hidden data-share-copy="#share-embed-code" data-success="{{ __('launch.code_copied') }}" data-manual="{{ __('launch.code_manual') }}">{{ __('launch.copy_code') }}</button>
            <button type="button" class="button secondary" hidden data-share-print="share-print-sheet" data-opening="{{ __('launch.print_opening') }}" data-failed="{{ __('launch.print_failed') }}">{{ __('launch.print_qr') }}</button></div>
            <p class="share-hint">{{ __('launch.print_hint') }}</p>
            <p role="status" data-share-status></p>
        </div>
        <div id="share-print-sheet" class="share-print-sheet" hidden>
            <img data-src="{{ route('admin.launch.qr') }}" alt="{{ __('launch.qr_alt', ['name' => $salon->name]) }}">
            <p class="share-print-url">{{ app(\App\Services\BookingLinks::class)->url('qr') }}</p>
        </div>
        @if($screen === 'finished')<a href="{{ route($salon->featureEnabled('sharing') ? 'admin.sharing.index' : 'admin.launch.share') }}">{{ __('launch.share') }}</a>@endif
    </section>
    <link rel="stylesheet" href="{{ asset('owner-sharing.css').'?v='.substr(hash_file('sha256', public_path('owner-sharing.css')), 0, 12) }}">
    <script defer src="{{ asset('owner-sharing.js').'?v='.substr(hash_file('sha256', public_path('owner-sharing.js')), 0, 12) }}"></script>
    <script defer src="{{ asset('owner-launch.js').'?v='.substr(hash_file('sha256', public_path('owner-launch.js')), 0, 12) }}"></script>
@else
    @php
        $count = count(array_filter($steps, fn ($status) => $status === 'done'));
        $next = collect($steps)->filter(fn ($status) => $status !== 'done')->keys()->first();
        $times = ['business' => 2, 'hours' => 1, 'services' => 2, 'staff' => 2, 'brand' => 2, 'policy' => 3];
    @endphp
    <header class="launch-heading"><h1>{{ __('launch.title') }}</h1>
        <label for="launch-progress">{{ __('launch.progress', ['count' => $count]) }}</label>
        <progress id="launch-progress" max="6" value="{{ $count }}"></progress>
    </header>
    <ol class="launch-list">
    @foreach($steps as $key => $state)
        <li class="panel launch-card"><div class="launch-meta"><span>{{ __('launch.time', ['n' => $times[$key]]) }}</span><strong>{{ __('launch.'.$state) }}</strong></div>
            <h2>{{ $loop->iteration }}. {{ __('launch.'.$key) }}</h2>
            <p>{{ __('launch.'.$key.'_hint') }}</p>
            <a class="button secondary" href="{{ route('admin.launch.edit', $key).'#launch-'.$key }}">{{ __('launch.edit') }} <span class="sr-only">{{ __('launch.'.$key) }}</span></a>
            @if($key === 'brand' && $state !== 'done')<form class="launch-later" method="post" action="{{ route('admin.launch.save', 'brand') }}">@csrf<input type="hidden" name="later" value="1"><button class="text-button">{{ __('launch.later') }}</button></form>@endif
        </li>
    @endforeach
    </ol>
    <section id="launch-publish" class="panel launch-card">
        <h2>{{ __('launch.publish_title') }}</h2>
        <a class="button secondary" href="{{ route('home') }}" target="_blank" rel="noopener">{{ __('launch.preview') }}</a>
        <form action="{{ route('admin.launch.publish') }}" method="post">@csrf
        @unless($ready)<p>{{ __('launch.incomplete') }}</p>@endunless
        @unless($salon->content_rights_accepted_at)<label class="check"><input type="checkbox" required name="content_rights" value="1"><span>{{ __('workspace.a_megadott_szovegek_es_kepek_felhasznalasara_jogosult_vagyok') }}</span></label>@endunless
        <button class="button" @disabled(!$ready)>{{ __('launch.publish') }}</button></form>
    </section>
    <div class="launch-sticky"><a class="button" href="{{ $next ? route('admin.launch.edit', $next).'#launch-'.$next : '#launch-publish' }}">{{ __('launch.next') }}</a></div>
@endif
</div>
@endsection
