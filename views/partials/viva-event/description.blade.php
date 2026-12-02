@element(['componentElement' => 'section'])
    @if(!empty($vivaEvent['introduction']))
        @typography(['element' => 'p', 'variant' => 'lead'])
            {{ $vivaEvent['introduction'] }}
        @endtypography
    @endif

    {!! $post->getContent() !!}

    @if(!empty($vivaEvent['youtube']))
        @button([
            'href' => $vivaEvent['youtube'],
            'style' => 'basic',
            'icon' => 'play_circle',
            'text' => $vivaEventLang->youtube,
            'target' => '_blank',
            'classList' => ['u-margin__top--4']
        ])
        @endbutton
    @endif
@endelement
