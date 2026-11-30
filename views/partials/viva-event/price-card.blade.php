@php
    $booking  = $vivaEvent['booking'];
    $currency = strtoupper($vivaEvent['currency']) === 'SEK' || $vivaEvent['currency'] === '' ? 'kr' : $vivaEvent['currency'];
    $hasPrice = !empty($vivaEvent['price']) || $vivaEvent['priceFrom'] !== '';
@endphp

@if($hasPrice || !empty($vivaEvent['ageLimit']) || array_filter($booking))
    @card(['heading' => $vivaEventLang->priceTitle])
        @slot('belowContent')
            @element(['classList' => ['u-margin__top--2']])
                @if(!empty($vivaEvent['price']))
                    @typography(['element' => 'p', 'classList' => ['u-margin__top--0']])
                        {{ $vivaEvent['price'] }}
                    @endtypography
                @endif
                @if($vivaEvent['priceFrom'] !== '')
                    @typography(['element' => 'p', 'classList' => ['u-margin__top--0', 'u-bold']])
                        {{ sprintf($vivaEventLang->priceFrom, $vivaEvent['priceFrom'] . ' ' . $currency) }}
                    @endtypography
                @endif
                @if(!empty($vivaEvent['ageLimit']))
                    @typography(['element' => 'p', 'classList' => ['u-margin__top--0']])
                        {{ sprintf($vivaEventLang->ageLimit, $vivaEvent['ageLimit']) }}
                    @endtypography
                @endif
                @if(!empty($booking['phone']))
                    @typography(['element' => 'p', 'classList' => ['u-margin__top--0']])
                        {{ $vivaEventLang->bookingPhone }}
                        @link(['href' => 'tel:' . preg_replace('/[^0-9+]/', '', $booking['phone'])])
                            {{ $booking['phone'] }}
                        @endlink
                    @endtypography
                @endif
                @if(!empty($booking['link']))
                    @button([
                        'href' => $booking['link'],
                        'color' => 'primary',
                        'style' => 'filled',
                        'size' => 'md',
                        'icon' => 'confirmation_number',
                        'text' => $vivaEventLang->bookTickets,
                        'target' => '_blank',
                        'classList' => ['u-margin__top--2']
                    ])
                    @endbutton
                @endif
            @endelement
        @endslot
    @endcard
@endif
