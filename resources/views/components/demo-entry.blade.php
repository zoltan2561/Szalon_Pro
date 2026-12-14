@if($demoAccessAvailable)
@if($demoViewer)
<a class="button{{ ($secondary ?? false) ? ' secondary' : '' }}" href="{{ route($destination ?? 'admin.today', isset($destinationDate) ? ['date' => $destinationDate] : []) }}">{{ $label ?? __('site.admin_bemutato').$demoStyleLabel.')' }} <x-icon name="arrow-right" /></a>
@else
<form method="post" action="{{ route('demo.login') }}" class="demo-entry">
    @csrf
    <input type="hidden" name="destination" value="{{ $destination ?? 'admin.today' }}">
    @isset($destinationDate)<input type="hidden" name="date" value="{{ $destinationDate }}">@endisset
    <button class="button{{ ($secondary ?? false) ? ' secondary' : '' }}">{{ $label ?? __('site.admin_bemutato').$demoStyleLabel.')' }} <x-icon name="arrow-right" /></button>
    @if($showHint ?? true)<small>{{ __('site.jelszo_nelkul_csak_megtekintes_vedett_mintaadatok') }}</small>@endif
</form>
@endif
@endif
