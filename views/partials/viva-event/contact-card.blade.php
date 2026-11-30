@php($contact = $vivaEvent['contact'])

@if(array_filter($contact) || !empty($vivaEvent['organizer']) || !empty($vivaEvent['coOrganizer']))
    @card(['heading' => $vivaEventLang->contactTitle])
        @slot('belowContent')
            @element(['classList' => ['u-margin__top--2']])
                @if(!empty($vivaEvent['organizer']))
                    @typography(['element' => 'p', 'classList' => ['u-margin__top--0']])
                        {{ $vivaEventLang->organizer }}: {{ $vivaEvent['organizer'] }}
                    @endtypography
                @endif
                @if(!empty($vivaEvent['coOrganizer']))
                    @typography(['element' => 'p', 'classList' => ['u-margin__top--0']])
                        {{ $vivaEventLang->coOrganizer }}: {{ $vivaEvent['coOrganizer'] }}
                    @endtypography
                @endif
                @if(!empty($contact['person']))
                    @typography(['element' => 'p', 'classList' => ['u-margin__top--0', 'u-bold']])
                        {{ $contact['person'] }}
                    @endtypography
                @endif
                @if(!empty($contact['phone']))
                    @link(['href' => 'tel:' . preg_replace('/[^0-9+]/', '', $contact['phone']), 'classList' => ['u-display--block']])
                        {{ $contact['phone'] }}
                    @endlink
                @endif
                @if(!empty($contact['email']))
                    @link(['href' => 'mailto:' . antispambot($contact['email']), 'classList' => ['u-display--block']])
                        {!! antispambot($contact['email']) !!}
                    @endlink
                @endif
                @if(!empty($contact['website']))
                    @button([
                        'href' => $contact['website'],
                        'color' => 'primary',
                        'style' => 'filled',
                        'size' => 'md',
                        'icon' => 'open_in_new',
                        'text' => $vivaEventLang->website,
                        'target' => '_blank',
                        'classList' => ['u-margin__top--2']
                    ])
                    @endbutton
                @endif
                @if(!empty($contact['eventLink']) && $contact['eventLink'] !== $contact['website'])
                    @link(['href' => $contact['eventLink'], 'target' => '_blank', 'classList' => ['u-display--block', 'u-margin__top--2']])
                        {{ $vivaEventLang->eventLink }}
                    @endlink
                @endif
            @endelement
        @endslot
    @endcard
@endif
