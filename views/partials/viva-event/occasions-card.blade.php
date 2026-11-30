@php
    // Show upcoming occasions; if all have passed, show all of them.
    $upcoming = array_values(array_filter($vivaEvent['occasions'], fn($occasion) => !$occasion['isPast']));
    $listed   = $upcoming ?: $vivaEvent['occasions'];
    $first    = $listed[0] ?? null;
    $more     = array_slice($listed, 1);
@endphp

@if($first)
    @card(['heading' => $vivaEventLang->occasionsTitle])
        @slot('aboveContent')
            @typography([
                'classList' => ['u-display--flex', 'u-align-items--center', 'o-layout-grid--gap-2']
            ])
                @icon(['icon' => 'calendar_month', 'size' => 'lg'])
                @endicon
                @typography(['element' => 'span', 'classList' => ['u-bold']])
                    {{ ucfirst($first['date']) }}, {{ $first['time'] }}
                @endtypography
            @endtypography

            @if(!empty($more))
                @accordion([])
                    @accordion__item(['heading' => $vivaEventLang->moreOccasions])
                        @collection(['compact' => true])
                            @foreach($more as $occasion)
                                @collection__item([])
                                    @typography(['element' => 'span'])
                                        {{ ucfirst($occasion['date']) }}, {{ $occasion['time'] }}
                                    @endtypography
                                @endcollection__item
                            @endforeach
                        @endcollection
                    @endaccordion__item
                @endaccordion
            @endif
        @endslot
    @endcard
@endif
