@extends('layouts.public')
@section('title', $isDemoHub ? __('site.vendegfoglalas_es_szalonkezeles') : $brand['content']['home_title'])
@section('content')
@if($isDemoHub)
    @include('public.home-demo')
@elseif($salon->demo)
    @include('public.showroom-guest')
@else
@switch($brand['theme'])
    @case('barber')
        @include('public.home-hero')
        @include('public.home-services')
        @include('public.home-team')
        @include('public.home-studio')
        @if($salon->demo || $ready) @include('public.home-journey') @endif
        @include('public.home-gallery')
        @break
    @case('nails')
        @include('public.home-hero')
        @include('public.home-studio')
        @include('public.home-gallery')
        @include('public.home-services')
        @if($salon->demo || $ready) @include('public.home-journey') @endif
        @include('public.home-team')
        @break
    @default
        @include('public.home-hero')
        @include('public.home-studio')
        @include('public.home-services')
        @include('public.home-team')
        @if($salon->demo || $ready) @include('public.home-journey') @endif
        @include('public.home-gallery')
@endswitch
@include('public.home-system')
@include('public.home-contact')
@endif
@endsection
