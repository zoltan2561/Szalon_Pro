@if(count($salon->languages()) > 1 && !$demoViewer)
<form method="post" action="{{ route('admin.account.locale') }}" class="admin-language-picker">@csrf
<label><span class="sr-only">{{ __('salon.language') }} </span><select name="locale" data-admin-locale>@foreach($salon->languages() as $code)<option value="{{ $code }}" lang="{{ $code }}" @selected(app()->getLocale() === $code)>{{ strtoupper($code) }}</option>@endforeach</select></label>
<button type="submit">{{ __('salon.apply') }}</button></form>
@endif
