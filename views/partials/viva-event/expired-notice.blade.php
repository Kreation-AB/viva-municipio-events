@if($vivaEvent['isPast'])
    @notice([
        'classList' => ['u-margin__bottom--6'],
        'type' => 'warning',
        'message' => [
            'text' => $vivaEventLang->expiredNotice,
        ],
        'icon' => [
            'icon' => 'schedule'
        ]
    ])
    @endnotice
@endif
