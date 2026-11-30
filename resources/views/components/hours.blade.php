@php
    $days = [1=>__('workspace.hetfo'),2=>__('workspace.kedd'),3=>__('workspace.szerda'),4=>__('workspace.csutortok'),5=>__('workspace.pentek'),6=>__('workspace.szombat'),7=>__('workspace.vasarnap')];
    $restoreHours = old('_hours_context') === ($hoursContext ?? 'salon') && session()->hasOldInput('hours');
@endphp
<div class="hours-table"><div class="hours-head"><span>{{ __('workspace.nap') }}</span><span>{{ __('workspace.kezdes_05d21') }}</span><span>{{ __('workspace.zaras') }}</span><span>{{ __('workspace.szunet_eleje') }}</span><span>{{ __('workspace.szunet_vege') }}</span><span>{{ __('workspace.zarva') }}</span></div>
@foreach($days as $day=>$label)
    @php
        $ranges = $hours[$day] ?? [];
        $row = $restoreHours ? old('hours.'.$day, []) : [
            'start' => $ranges[0][0] ?? '',
            'end' => count($ranges)>1 ? $ranges[1][1] : ($ranges[0][1] ?? ''),
            'break_start' => count($ranges)>1 ? $ranges[0][1] : '',
            'break_end' => count($ranges)>1 ? $ranges[1][0] : '',
            'closed' => !$ranges,
        ];
    @endphp
    <div class="hours-row" data-break-label="{{ __('salon.break') }}"><strong>{{ $label }}</strong><label class="hours-time"><span>{{ __('workspace.kezdes_05d21') }}</span><input aria-label="{{ $label }} {{ __('workspace.kezdes_a7b99') }}" type="time" name="hours[{{ $day }}][start]" value="{{ $row['start'] ?? '' }}"></label><label class="hours-time"><span>{{ __('workspace.zaras') }}</span><input aria-label="{{ $label }} {{ __('workspace.zaras_485cf') }}" type="time" name="hours[{{ $day }}][end]" value="{{ $row['end'] ?? '' }}"></label><label class="hours-time"><span>{{ __('workspace.szunet_eleje') }}</span><input aria-label="{{ $label }} {{ __('workspace.szunet_eleje_27d7a') }}" type="time" name="hours[{{ $day }}][break_start]" value="{{ $row['break_start'] ?? '' }}"></label><label class="hours-time"><span>{{ __('workspace.szunet_vege') }}</span><input aria-label="{{ $label }} {{ __('workspace.szunet_vege_1cf53') }}" type="time" name="hours[{{ $day }}][break_end]" value="{{ $row['break_end'] ?? '' }}"></label><label class="check hours-closed"><input aria-label="{{ $label }} {{ __('workspace.zarva_0f6ce') }}" type="checkbox" name="hours[{{ $day }}][closed]" value="1" @checked(!empty($row['closed']))><span>{{ __('workspace.szabadnap') }}</span></label></div>
@endforeach
</div>
