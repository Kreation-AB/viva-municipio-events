{{--
    Overrides Municipio's PostsList card (themes/municipio/library/PostsList/views/post/card.blade.php)
    so the event archive can get its own card. Other post types get an unchanged copy of the original –
    update partials/viva-event/default-card.blade.php if Municipio changes its card.
--}}
@if($post->getPostType() === \VivaEvents\Config::POST_TYPE)
    @include('partials.viva-event.archive-card')
@else
    @include('partials.viva-event.default-card')
@endif
