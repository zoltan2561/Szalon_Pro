@extends('layouts.admin')
@section('title',__('labels.modulok'))
@section('content')
<div class="page-heading"><div><p class="eyebrow">{{ __('workspace.a_szalonodhoz_igazitva') }}</p><h1>{{ __('workspace.modulok') }}</h1><p class="muted">{{ __('workspace.csak_azokat_a_kiegeszitoket_hasznald_amelyek_segitik_a_napi_munkat_kikap') }}</p></div></div>

<form method="post" action="{{ route('admin.modules.update') }}">
@csrf
@foreach($moduleGroups as $group => $keys)
<section class="panel" aria-labelledby="module-group-{{ $loop->index }}">
<h2 id="module-group-{{ $loop->index }}">{{ $group }}</h2>
<div class="module-grid">
@foreach($keys as $key)
@php($module = $modules[$key])
<label class="check"><input type="checkbox" role="switch" name="features[{{ $key }}]" value="1" @checked($salon->featureEnabled($key)) @disabled($key === 'billing' && $salon->currency !== 'HUF')><span><x-icon name="sparkle" /><strong>{{ $module['title'] }}</strong><br>{{ $key === 'billing' && $salon->currency !== 'HUF' ? __('regional.billing') : $module['description'] }}</span></label>
@if($key === 'sms' && !$smsConfigured)<p class="notice">{{ __('workspace.az_sms_kuldes_meg_nincs_szolgaltatohoz_kapcsolva_a_kapcsolo_onmagaban_ne') }}</p>@endif
@endforeach
</div></section>
@endforeach
<div class="module-save"><button class="button">{{ __('workspace.modulok_mentese') }}</button></div>
</form>
@if($salon->featureEnabled('no_show_protection'))<form method="post" action="{{ route('admin.policy.no-show') }}" class="panel">@csrf<h2>{{ __('workspace.meg_nem_jelenes_szabalya') }}</h2><p>{{ __('workspace.az_egyezo_e_mail_vagy_telefonszam_alapjan_szamolunk_a_vendegkartonokat_n') }}</p><label>{{ __('workspace.korlatozas_ennyi_meg_nem_jelenes_utan_0_nincs_korlatozas') }}<input name="no_show_limit" type="number" min="0" max="100" value="{{ $salon->no_show_limit }}" required></label><label>{{ __('workspace.online_lemondasi_hatarido_ora') }}<input type="number" name="cancel_notice_hours" min="0" max="168" value="{{ $salon->cancel_notice_hours }}" required></label><label>{{ __('workspace.foglalasi_feltetelek') }}<textarea name="terms" required maxlength="5000">{{ $salon->terms }}</textarea></label><button class="button">{{ __('workspace.szabalyok_mentese') }}</button></form>@endif
@if($salon->featureEnabled('phone_booking'))<form method="post" action="{{ route('admin.policy.contact') }}" class="panel">@csrf<h2>{{ __('workspace.kotelezo_vendegadat') }}</h2><label>{{ __('workspace.elerhetoseg') }}<select name="contact_mode">@foreach(['email'=>'E-mail','phone'=>__('workspace.telefon'),'both'=>__('workspace.mindketto')] as $key=>$label)<option value="{{ $key }}" @selected($salon->contact_mode === $key)>{{ $label }}</option>@endforeach</select></label><p>{{ __('workspace.e_mail_nelkuli_foglalasnal_a_kezelesi_link_sms_kuldesehez_az_sms_modul_e') }}</p><button class="button">{{ __('workspace.elerhetoseg_mentese') }}</button></form>@endif
@if($salon->featureEnabled('reviews'))<form method="post" action="{{ route('admin.policy.reviews') }}" class="panel">@csrf<h2>{{ __('workspace.ertekeleskeres') }}</h2><label>{{ __('workspace.google_ertekelesi_link_https') }}<input type="url" name="review_url" value="{{ $salon->review_url }}" required></label><label>{{ __('workspace.keres_az_elvegzes_rogzitese_utan_ora') }}<input type="number" name="review_delay_hours" min="0" max="168" value="{{ $salon->review_delay_hours }}" required></label><p>{{ __('workspace.csak_kulon_hozzajarulassal_azonos_elerhetoseghez_legfeljebb_90_naponta_n') }}</p><button class="button">{{ __('workspace.ertekeleskeres_mentese') }}</button></form>@endif
@endsection
