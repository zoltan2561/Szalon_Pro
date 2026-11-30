<section class="panel launch-resume">
    <h2>{{ __('launch.resume') }}</h2>
    <p>{{ __('launch.remaining', ['count' => 6 - $launchCount]) }}</p>
    <a class="button secondary" href="{{ route('admin.launch') }}">{{ __('launch.title') }}</a>
</section>
