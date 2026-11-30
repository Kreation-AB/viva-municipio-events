@if($vivaEvent['isPast'])
    @notice([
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
