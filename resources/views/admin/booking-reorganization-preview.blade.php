@extends('layouts.admin')
@section('title', __('workspace.atszervezes_attekintese'))
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.meg_nem_mentettunk') }}</p><h1>{{ $plan['mode'] === 'swap' ? __('workspace.ket_idopont_csereje') : __('workspace.a_nap_atszervezese') }}</h1><p class="muted">{{ count($plan['rows']) }} {{ __('workspace.foglalast_erint_minden_idopont_a_szalon_helyi_ideje_szerint_lathato') }}</p></div></div>
@unless($plan['available'])<div class="notice error" role="alert">{{ __('workspace.van_olyan_idopont_amely_nem_helyezheto_at_egyik_foglalast_sem_modositott') }}</div>@endunless
<section class="panel reorganization-preview"><h2>{{ __('workspace.ezek_valtoznanak') }}</h2>
@foreach($plan['rows'] as $row)<article class="reorganization-row"><h3>{{ $row['guest'] }}</h3><p class="muted">{{ $row['service'] }}</p><div class="booking-time-change"><div><small>{{ __('workspace.jelenleg') }}</small><strong>{{ \Carbon\CarbonImmutable::parse($row['old_starts_at'])->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }}</strong><span>{{ $row['old_staff'] }}</span></div><div><small>{{ __('workspace.modositas_utan') }}</small><strong>{{ \Carbon\CarbonImmutable::parse($row['starts_at'])->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }} – {{ \Carbon\CarbonImmutable::parse($row['ends_at'])->setTimezone($salon->timezone)->format('H:i') }}</strong><span>{{ $row['staff'] }}</span></div></div>
@foreach($row['conflicts'] as $conflict)<p class="notice error">{{ $conflict }}</p>@endforeach</article>@endforeach
</section>
<div class="panel"><p>{{ __('workspace.a_menteskor_minden_idopontot_ujra_ellenorzunk_utkozes_vagy_kozben_erkeze') }}</p><p class="muted">{{ __('workspace.az_elonezet_10_percig_ervenyes_a_modositasok_bekerulnek_a_foglalasok_elo') }}</p><div class="actions">
@if($planToken)<form method="post" action="{{ route('admin.booking.reorganize.commit', $booking) }}">@csrf<input type="hidden" name="plan_token" value="{{ $planToken }}"><button class="button" data-reorganization-save>{{ count($plan['rows']) }} {{ __('workspace.foglalas_modositasanak_mentese') }}</button></form>@endif
<a class="button secondary" href="{{ route('admin.booking', $booking) }}#booking-reorganize">{{ __('workspace.vissza_maskepp_modositom') }}</a></div></div>
@endsection
