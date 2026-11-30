@if($isTodayPage && ($reviewBookings ?? collect())->isNotEmpty())
<section class="panel day-review"><p class="eyebrow">{{ __('workspace.a_nap_vegen') }}</p><h2>{{ __('workspace.napi_ellenorzes') }} {{ $reviewBookings->count() }}</h2><p class="muted">{{ __('workspace.ezek_az_alkalmak_ido_alapjan_automatikusan_lezarultak_ellenorizd_hogy_a') }}</p>
@foreach($reviewBookings as $visit)<div class="history-row"><div><strong>{{ $visit->starts_at->setTimezone($salon->timezone)->format('H:i') }} · {{ $visit->guest->name }}</strong><p>{{ $visit->service_name }} · {{ $visit->staff->name }}</p></div><a class="button secondary" href="{{ route('admin.booking', $visit) }}">{{ __('workspace.ellenorzom') }}</a></div>@endforeach
</section>
@endif
