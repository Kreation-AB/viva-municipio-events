@extends('templates.single')

@section('sidebar-left')
@stop

@section('above')
    @include('partials.viva-event.expired-notice')
@stop

@section('content')
    @include('partials.viva-event.image')
    @include('partials.viva-event.title-area')
    @include('partials.viva-event.description')
    @include('partials.viva-event.accessibility')
@stop

@section('sidebar-right')
    <div class="o-grid single-event-sidebar-right">
        @include('partials.viva-event.place-card')
        @include('partials.viva-event.occasions-card')
        @include('partials.viva-event.price-card')
        @include('partials.viva-event.contact-card')
    </div>
@stop
