<?php

namespace VivaEvents;

use VivaEvents\Helper\EventData;
use WP_Query;

/**
 * Class Controller
 *
 * Frontend data: view data for the single event template and archive ordering.
 *
 * @package VivaEvents
 */
class Controller
{
    /**
     * Controller constructor.
     */
    public function __construct()
    {
        add_filter('Municipio/Template/' . Config::POST_TYPE . '/single/viewData', array($this, 'singleViewData'));
        add_action('pre_get_posts', array($this, 'orderArchiveByNextOccasion'), 999);
    }

    /**
     * Data available in views/single-viva_event.blade.php:
     * - $vivaEvent      See Helper\EventData::get()
     * - $vivaEventLang  Translated labels
     *
     * @param array $data Municipio view data
     * @return array
     */
    public function singleViewData($data): array
    {
        $postId = get_queried_object_id();

        $data['vivaEvent']     = EventData::get($postId);
        $data['vivaEventLang'] = (object) array(
            'occasionsTitle'     => __('Date and time', 'viva-events'),
            'moreOccasions'      => __('More dates', 'viva-events'),
            'priceTitle'         => __('Price and tickets', 'viva-events'),
            /* translators: %s: lowest price, e.g. "470 kr" */
            'priceFrom'          => __('From %s', 'viva-events'),
            /* translators: %s: minimum age */
            'ageLimit'           => __('Age limit: %s years', 'viva-events'),
            'bookTickets'        => __('Book tickets', 'viva-events'),
            'bookingPhone'       => __('Booking:', 'viva-events'),
            'organizer'          => __('Organizer', 'viva-events'),
            'coOrganizer'        => __('Co-organizer', 'viva-events'),
            'eventLink'          => __('More about the event', 'viva-events'),
            'youtube'            => __('Watch video', 'viva-events'),
            'contactTitle'       => __('Contact', 'viva-events'),
            'placeTitle'         => __('Location', 'viva-events'),
            'accessibilityTitle' => __('Accessibility', 'viva-events'),
            'website'            => __('Visit website', 'viva-events'),
            'expiredNotice'      => __('This event has already taken place.', 'viva-events'),
        );

        return $data;
    }

    /**
     * Sort the event archive by the next occasion, soonest first.
     *
     * @param WP_Query $query
     * @return void
     */
    public function orderArchiveByNextOccasion($query): void
    {
        if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive(Config::POST_TYPE)) {
            return;
        }

        $query->set('meta_key', Config::META_NEXT_OCCASION);
        $query->set('orderby', 'meta_value_num');
        $query->set('order', 'ASC');
    }
}
