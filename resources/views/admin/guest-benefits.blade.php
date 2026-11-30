@if(auth()->user()->role === 'owner' && !$guest->anonymized_at && $salon->featureEnabled('passes'))
    <section class="panel">
        <p class="eyebrow">{{ __('workspace.berletek') }}</p>
        <h2>{{ __('workspace.felhasznalhato_alkalmak') }}</h2>
        @forelse($guestPasses as $guestPass)
            <div class="history-row">
                <div>
                    <strong>{{ $guestPass->name }}</strong>
                    <p>{{ $guestPass->service->name }} · {{ $guestPass->visits_remaining }}/{{ $guestPass->visits_total }} {{ __('workspace.alkalom') }} @if($guestPass->expires_at) {{ __('workspace.lejar') }} {{ $guestPass->expires_at->setTimezone($salon->timezone)->format(__('salon.date_format')) }} @endif</p>
                </div>
                <span class="badge {{ $guestPass->isUsable() ? 'completed' : 'cancelled' }}">{{ $guestPass->voided_at ? __('labels.visszavonva') : ($guestPass->isUsable() ? __('workspace.felhasznalhato') : __('workspace.lejart_elfogyott')) }}</span>
            </div>
            @if(auth()->user()->role === 'owner' && !$guestPass->voided_at && $guestPass->visits_remaining > 0)
                <form method="post" action="{{ route('admin.benefits.void', [$guest, $guestPass]) }}">
                    @csrf
                    <label class="check"><input type="checkbox" name="confirm" value="1" required><span>{{ __('workspace.a_berlet_tovabbi_felhasznalasat_megszuntetem') }}</span></label>
                    <button class="button danger small">{{ __('workspace.berlet_visszavonasa') }}</button>
                </form>
            @endif
        @empty
            <p class="muted">{{ __('workspace.ennek_a_vendegnek_meg_nincs_berlete') }}</p>
        @endforelse
        @if(auth()->user()->role === 'owner' && $passPlans->isNotEmpty())
            <hr>
            <form method="post" action="{{ route('admin.benefits.issue', $guest) }}">
                @csrf
                <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
                <label>{{ __('workspace.uj_berlet_kiadasa') }}<select name="pass_plan_id" required>
                    @foreach($passPlans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }} · {{ $plan->service->name }} · {{ $plan->visits_total }} {{ __('workspace.alkalom') }}</option>
                    @endforeach
                </select></label>
                <p class="muted">{{ __('workspace.a_kiadas_alkalmakat_rogzit_penzugyi_muveletet_nem_vegez') }}</p>
                <button class="button secondary">{{ __('workspace.berlet_kiadasa') }}</button>
            </form>
        @endif
    </section>
@endif

@if(auth()->user()->role === 'owner' && !$guest->anonymized_at && $salon->featureEnabled('loyalty'))
    <section class="panel">
        <p class="eyebrow">{{ __('workspace.husegpontok') }}</p>
        <h2>{{ $loyaltyBalance }} {{ __('workspace.pont') }}</h2>
        <p class="muted">{{ $benefitSettings->loyalty_reward_threshold }} {{ __('workspace.pont_a41e7') }} {{ $benefitSettings->loyalty_reward_label }}{{ __('workspace.pont_csak_elvegzett_latogatas_utan_jar') }}</p>
        @if(auth()->user()->role === 'owner' && $loyaltyBalance >= $benefitSettings->loyalty_reward_threshold)
            <form method="post" action="{{ route('admin.benefits.redeem', $guest) }}">
                @csrf
                <input type="hidden" name="request_key" value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
                <button class="button secondary full">{{ __('workspace.jutalom_bevaltasanak_rogzitese') }}</button>
            </form>
        @endif
        @if($loyaltyEntries->isNotEmpty())
            <hr>
            @foreach($loyaltyEntries as $entry)
                <div class="history-row"><div><strong>{{ $entry->description }}</strong><p>{{ $entry->created_at->setTimezone($salon->timezone)->format(__('salon.date_time_format')) }}</p></div><span class="badge {{ $entry->points_delta >= 0 ? 'completed' : 'cancelled' }}">{{ $entry->points_delta > 0 ? '+' : '' }}{{ $entry->points_delta }} {{ __('workspace.pont') }}</span></div>
            @endforeach
        @endif
    </section>
@endif
