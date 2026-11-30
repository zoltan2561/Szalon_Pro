@extends('layouts.public')
@section('title',__('site.ertekeleskero_uzenetek'))
@section('content')<div class="narrow wrap"><section class="panel"><h1>{{ __('site.ertekeleskero_uzenetek') }}</h1>@if($unsubscribed)<p>{{ __('site.leiratkoztal_a_szalon_nem_kuld_tobb_ertekeleskero_uzenetet_erre_az_elerh') }}</p>@else<p>{{ __('site.egy_kattintassal_leiratkozhatsz_az_ertekeleskero_uzenetekrol') }}</p><form method="post" action="{{ request()->fullUrl() }}">@csrf<button class="button">{{ __('site.leiratkozom') }}</button></form>@endif</section></div>@endsection
