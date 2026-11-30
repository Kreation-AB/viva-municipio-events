@php
    $place   = $vivaEvent['place'];
    $hasMap  = !empty($place) && $place['lat'] !== null;
    $address = !empty($place) ? array_filter([
        $place['streetAddress'],
        trim($place['postalCode'] . ' ' . $place['city']),
    ]) : [];
@endphp

@if(!empty($place))
    @card(['heading' => $vivaEventLang->placeTitle])
        @if($hasMap)
            @slot('beforeContent')
                @map([
                    'height' => '250px',
                    'markers' => [
                        [
                            'lat' => $place['lat'],
                            'lng' => $place['lng'],
                            'content' => esc_html($place['name'] ?: $post->getTitle())
                        ]
                    ],
                    'lat' => $place['lat'],
                    'lng' => $place['lng'],
                    'zoom' => 15,
                    // "default", "pale" and "dark" use CARTO tiles, which now require an API key
                    // (hardcoded in Municipio, cannot be configured). "color" uses Esri without a key.
                    'mapStyle' => 'color'
                ])
                @endmap
            @endslot
        @endif
        @slot('aboveContent')
            @if(!empty($place['name']))
                @typography(['element' => 'p', 'classList' => ['u-margin__top--0', 'u-bold']])
                    {{ $place['name'] }}
                @endtypography
            @endif
            @if(!empty($address))
                @typography(['element' => 'p', 'classList' => ['u-margin__top--0']])
                    {!! implode('<br>', array_map('esc_html', $address)) !!}
                @endtypography
            @endif
        @endslot
    @endcard
@endif
