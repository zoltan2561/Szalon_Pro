@extends('layouts.admin')
@section('title','Foglalás részletei')
@section('calendar-actions')
    @include('components.calendar-actions', ['calendarUrl' => route('admin.booking.calendar', $booking)])
@endsection
@php
    $automaticCompletion = $booking->isAutomaticallyCompleted();
    $canManageBookings = auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings;
    $canViewWorkNotes = auth()->user()->canViewGuestNotes() && ! $booking->guest->anonymized_at;
    $visitIsToday = $booking->starts_at->setTimezone($salon->timezone)->isSameDay(now($salon->timezone));
    $visitAction = $booking->arrived_at ? 'start' : 'arrive';
    $visitActionLabel = $booking->arrived_at ? 'Munka indítása' : 'A vendég megérkezett';
    $guestPhone = preg_replace('/[^+0-9]/', '', (string) $booking->guest->phone);
@endphp
@section('content')<div class="page-heading"><div><a class="eyebrow" href="{{ route('admin.calendar',['date'=>$booking->starts_at->setTimezone($salon->timezone)->toDateString()]) }}">← VISSZA A NAPTÁRHOZ</a><h1>{{ $booking->guest->name }}</h1><p class="muted">Foglalás #{{ $booking->id }} · {{ $booking->source==='online' ? 'Online':'Telefonos vagy személyes foglalás' }}@if($booking->referral_source) · {{ ['google'=>'Google','facebook'=>'Facebook','instagram'=>'Instagram','qr'=>'QR','sms'=>'SMS'][$booking->referral_source] ?? 'Egyéb forrás' }}@endif</p></div><span class="badge {{ $booking->status }}">{{ $booking->visitLabel() }}</span></div><nav class="booking-focus-actions" aria-label="Vendég és látogatás műveletei">
@if(!$demoViewer && $guestPhone)<a class="button secondary" href="tel:{{ $guestPhone }}">Vendég hívása</a>@endif
@if($canViewWorkNotes)<a class="button secondary" href="#work-notes" data-open-work-notes>Szakmai munkalap</a>@endif
@if($canManageBookings && ! $booking->guest->anonymized_at)<a class="button secondary" href="{{ route('admin.create', $booking->rebookingParameters()) }}">Újrafoglalás</a>@endif
@if($canManageBookings && $booking->status === 'confirmed' && $visitIsToday && ! $booking->started_at)
<form id="booking-stage-action" class="booking-stage-primary" method="post" action="{{ route('admin.booking.update', $booking) }}">@csrf<input type="hidden" name="revision" value="{{ $booking->revision }}"><button class="button" name="action" value="{{ $visitAction }}">{{ $visitActionLabel }}</button></form>
@elseif($canManageBookings && $booking->status === 'confirmed' && $booking->started_at && ! $booking->starts_at->isFuture())<a class="button" href="#booking-complete-form">Látogatás lezárása</a>@endif
</nav><div class="booking-grid"><div><section class="panel"><h2>{{ $booking->service_name }}</h2><div class="detail-grid"><div><small>Időpont</small><strong>{{ $booking->starts_at->setTimezone($salon->timezone)->format('Y. m. d. H:i') }}</strong></div><div><small>Szakember</small><strong>{{ $booking->staff->name }}</strong></div><div><small>Időtartam</small><strong>{{ $booking->duration_minutes }} perc + {{ $booking->buffer_before + $booking->buffer_after }} perc előkészület és utómunka</strong></div>@if($salon->featureEnabled('financials'))<div><small>Foglaláskori ár</small><strong>{{ \App\Services\Money::price($booking->price, $booking->price_kind === 'from' ? 'from' : null, $salon, false) }}{{ $booking->price_kind==='indicative' ? ' · tájékoztató':'' }}</strong></div>@endif</div></section>
@include('admin.booking-visit-stage')
@include('admin.booking-work-notes')
@if($booking->status==='confirmed' && (auth()->user()->role==='owner' || auth()->user()->can_manage_bookings))<section class="panel"><h2>Látogatás lezárása</h2><form id="booking-complete-form" method="post" action="{{ route('admin.booking.update',$booking) }}">@csrf<input type="hidden" name="revision" value="{{ $booking->revision }}">@if($salon->featureEnabled('financials'))<label>Tényleges szolgáltatási összeg ({{ \App\Services\Money::symbol($salon) }})<input name="actual_amount" type="number" min="0" max="10000000" value="{{ old('actual_amount',$booking->price) }}"></label>@endif
@if($salon->featureEnabled('passes') && $usablePasses->isNotEmpty())<label>Felhasznált bérlet <span class="muted">(opcionális)</span><select name="guest_pass_id"><option value="">Nincs bérlet</option>@foreach($usablePasses as $pass)<option value="{{ $pass->id }}" @selected(old('guest_pass_id')==$pass->id)>{{ $pass->name }} · {{ $pass->visits_remaining }} alkalom maradt</option>@endforeach</select></label>@endif
@if($booking->starts_at->isFuture())<p class="muted">A látogatás a kezdésétől zárható le. Addig áthelyezheted vagy lemondhatod.</p>@endif
<div class="actions"><button class="button" name="action" value="complete" @disabled($booking->starts_at->isFuture())>Elvégezve</button><button class="button secondary" name="action" value="no_show" @disabled($booking->starts_at->isFuture())>Nem jelent meg</button><button class="button danger" name="action" value="cancel" data-confirm-cancel>Foglalás lemondása</button></div></form></section><section class="panel" id="booking-move" data-admin-reschedule><h2>Időpont áthelyezése</h2><p><a class="reorganization-link" href="#booking-reorganize">Több vendég eltolása vagy időpontcsere</a></p><form method="get" data-reschedule-filter><div class="inline-form"><label>Új nap<input type="date" name="date" value="{{ $date }}" required></label><button class="button secondary">Szabad időpontok</button></div></form><p data-reschedule-status aria-live="polite"></p><form method="post" action="{{ route('admin.booking.update',$booking) }}">@csrf<input type="hidden" name="revision" value="{{ $booking->revision }}"><input type="hidden" name="action" value="move">@include('components.slots')@include('components.series-scope')<button class="button" @disabled(!$slots)>Áthelyezés megerősítése</button></form></section>
<nav class="booking-mobile-actions" aria-label="Foglalás gyorsműveletei">@if($visitIsToday && ! $booking->started_at)<button class="button" form="booking-stage-action" name="action" value="{{ $visitAction }}">{{ $visitActionLabel }}</button>@else<button class="button" form="booking-complete-form" name="action" value="complete" @disabled($booking->starts_at->isFuture())>Elvégezve</button>@endif<a class="button secondary" href="#booking-move">Áthelyez</a><button class="button danger" form="booking-complete-form" name="action" value="cancel" data-confirm-cancel>Lemondás</button></nav>
@endif

@if($automaticCompletion)
<section class="panel"><h2>Automatikusan lezárt látogatás</h2><p>A foglalást a rendszer az időpont vége után egy órával lezárta. A tényleges összeget és az esetleges bérletet még nem rögzítettük.</p>
@if(auth()->user()->role === 'owner' || auth()->user()->can_manage_bookings)
<form method="post" action="{{ route('admin.booking.update', $booking) }}">@csrf<input type="hidden" name="revision" value="{{ $booking->revision }}">
@if($salon->featureEnabled('financials'))<label>Tényleges szolgáltatási összeg ({{ \App\Services\Money::symbol($salon) }})<input name="actual_amount" type="number" min="0" max="10000000" value="{{ old('actual_amount', $booking->price) }}"></label>@endif
@if($salon->featureEnabled('passes') && $usablePasses->isNotEmpty())<label>Felhasznált bérlet <span class="muted">(opcionális)</span><select name="guest_pass_id"><option value="">Nincs bérlet</option>@foreach($usablePasses as $pass)<option value="{{ $pass->id }}" @selected(old('guest_pass_id') == $pass->id)>{{ $pass->name }} · {{ $pass->visits_remaining }} alkalom maradt</option>@endforeach</select></label>@endif
<div class="actions"><button class="button" name="action" value="complete">Látogatás pontosítása</button><button class="button secondary" name="action" value="no_show">Nem jelent meg</button><button class="button danger" name="action" value="cancel" data-confirm-cancel>Foglalás lemondása</button></div></form>
<hr><div data-admin-reschedule><h3>Időpont áthelyezése</h3><form method="get" data-reschedule-filter><div class="inline-form"><label>Új nap<input type="date" name="date" value="{{ $date }}" required></label><button class="button secondary">Szabad időpontok</button></div></form><p data-reschedule-status aria-live="polite"></p><form method="post" action="{{ route('admin.booking.update', $booking) }}">@csrf<input type="hidden" name="revision" value="{{ $booking->revision }}"><input type="hidden" name="action" value="move">@include('components.slots')@include('components.series-scope')<button class="button" @disabled(! $slots)>Áthelyezés megerősítése</button></form></div>
@endif
@if(!$demoViewer && auth()->user()->role === 'owner' && ($salon->featureEnabled('vouchers') || $salon->featureEnabled('billing')))<p class="muted">Bizonylat kiállításához vagy utalvány beváltásához előbb pontosítsd a látogatást.</p>@endif
</section>
@endif

@include('admin.booking-reorganization')
@include('components.series-summary')
@unless($demoViewer)@yield('calendar-actions')@endunless
@unless($demoViewer)@include('admin.booking-history')@endunless</div><aside class="panel booking-summary"><p class="eyebrow">VENDÉG ADATLAPJA</p><h2>{{ $booking->guest->name }}</h2><p>{{ $booking->guest->email ?: 'Nincs e-mail' }}<br>{{ $booking->guest->phone }}</p><a href="{{ route('admin.guest',$booking->guest) }}">Látogatási előzmények ↗</a><hr>@if($canManageBookings && ! $booking->guest->anonymized_at)<a class="button secondary full" href="{{ route('admin.create',$booking->rebookingParameters()) }}">Újrafoglalás</a>@endif
@if($booking->status==='completed' && $salon->featureEnabled('financials') && $booking->actual_amount !== null)<hr><small>Rögzített szolgáltatási összeg</small><h2>{{ \App\Services\Money::format($booking->actual_amount, $salon) }}</h2>
@endif
</aside></div>
@if(!$demoViewer && ! $automaticCompletion && auth()->user()->role === 'owner' && $booking->status === 'completed' && $salon->featureEnabled('vouchers'))@include('admin.booking-vouchers')@endif
@if(!$demoViewer && ! $automaticCompletion && auth()->user()->role === 'owner' && $booking->status === 'completed' && $salon->featureEnabled('billing'))@include('admin.booking-billing')@endif
@endsection
