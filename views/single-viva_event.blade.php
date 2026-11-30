{{--
    Single event (post type viva_event).
    Based on themes/municipio/views/v3/single-schema-event.blade.php.

    Available data (see source/php/Controller.php and Helper/EventData.php):
    $post           Municipio post object
    $vivaEvent      Event data, see Helper/EventData::get()
    $vivaEventLang  Translated labels
--}}
@extends('templates.grid', ['layoutData' => [
    'addToDefaultClassList' => ['u-margin__y--4']
]])

@section('hero-top-sidebar')
    @include('partials.navigation.helper', [
        'classList' => ['o-container', 'o-container--helper-nav'],
    ])
    @parent
@stop

{{-- Main content area --}}
@section('layout')

    @include('partials.viva-event.expired-notice')

    @section('above-content')
        @parent
    @stop

    @section('content')
        @include('partials.viva-event.image')
        @include('partials.viva-event.title-area')
        @include('partials.viva-event.description')
        @include('partials.viva-event.accessibility')
    @stop

    @section('sidebar-right-content')
        @include('partials.viva-event.place-card')
        @include('partials.viva-event.occasions-card')
        @include('partials.viva-event.price-card')
        @include('partials.viva-event.contact-card')
    @stop

    @include('templates.sections.grid.content')
@stop
