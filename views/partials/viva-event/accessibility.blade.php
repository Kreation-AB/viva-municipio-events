@if(!empty($vivaEvent['accessibility']))
    @card(['heading' => $vivaEventLang->accessibilityTitle])
        @slot('aboveContent')
            @element(['componentElement' => 'ul'])
                @foreach($vivaEvent['accessibility'] as $feature)
                    @element(['componentElement' => 'li']){{ $feature }}@endelement
                @endforeach
            @endelement
        @endslot
    @endcard
@endif
