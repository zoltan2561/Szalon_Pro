<section class="panel launch-resume">
    <h2>{{ __('launch.resume') }}</h2>
    @unless($salon->published)<p>{{ __('workspace.a_nyilvanos_oldal_meg_nincs_kozzeteve') }}</p>@endunless
    <p>{{ __('launch.remaining', ['count' => 6 - $launchCount]) }}</p>
    <a class="button secondary" href="{{ route('admin.launch') }}">{{ __('launch.title') }}</a>
</section>
