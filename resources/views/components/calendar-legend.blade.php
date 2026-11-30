<div class="calendar-legend" aria-label="{{ __('workspace.naptar_allapotainak_jelmagyarazata') }}">
    <span class="calendar-legend-label">{{ __('workspace.allapotok') }}</span>
    @foreach(['confirmed' => __('labels.visszaigazolt'), 'completed' => __('workspace.elvegezve'), 'no_show' => __('labels.nem_jelent_meg'), 'cancelled' => __('labels.lemondva')] as $status => $label)
        <span class="calendar-status {{ $status }}">{{ $label }}</span>
    @endforeach
    <span class="calendar-status unavailable">{{ __('workspace.blokkolt_google_foglalt') }}</span>
</div>
