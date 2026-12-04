@extends('theme::layouts.app')

@section('content')
    @include('theme::sections.hero')
    @include('theme::sections.stats')
    @include('theme::sections.about')
    @include('theme::sections.skills')
    @include('theme::sections.services')
    {{--@include('theme::sections.projects')--}}
    @include('theme::sections.experience')
    @include('theme::sections.testimonials')
    {{--@include('theme::sections.products')
    @include('theme::sections.blog')--}}
    @include('theme::sections.contact')
    @include('theme::sections.cta')
@endsection
