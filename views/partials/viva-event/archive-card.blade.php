{{--
    Event card in the archive (PostsList). Based on Municipio's post/card.blade.php.
    The view callables ($getExcerpt, $getTags, ...) come from Municipio's PostsList.
--}}
@php($vivaMoreOccasions = \VivaEvents\Helper\EventData::hasMoreOccasions($post->getId()))

@card([
    'link' => $post->getPermalink(),
    'image' => $post->getImage(),
    'heading' => $post->getTitle(),
    'content' => $getExcerpt($post, 20),
    'tags' => $getTags($post),
    'meta' => $getReadingTime($post),
    'date' => $getDateFormat() ? [
        'timestamp' => $getDateTimestamp($post),
        'format'    => $getDateFormat(),
    ] : null,
    'dateBadge' => $showDateBadge(),
    'classList' => ['u-height--100', 'viva-event-card'],
    'context' => ['archive', 'archive.list', 'archive.list.card', 'archive.list.card.viva_event'],
    'containerAware' => true,
    'hasPlaceholder' => $shouldDisplayPlaceholderImage($post),
    'attributeList' => ['data-js-posts-list-item' => true],
])
    @if($vivaMoreOccasions)
        @slot('belowContent')
            {{-- Same look as the "more occasions" badge in Municipio's schema event card --}}
            @element([
                'classList' => ['u-margin__top--2'],
            ])
                @typography(['element' => 'span', 'variant' => 'meta', 'classList' => ['more-occasions', 'u-color--primary', 'u-padding__x--1', 'u-padding__y--05', 'u-border--1', 'u-border-color--primary']])
                    {{ \VivaEvents\Helper\EventData::moreOccasionsLabel() }}
                @endtypography
            @endelement
        @endslot
    @endif
@endcard
