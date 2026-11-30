<?php

namespace VivaEvents\Helper;

use VivaEvents\Config;

/**
 * Class JsonLd
 *
 * Prints schema.org Event structured data on single events (one Event per upcoming occasion).
 *
 * @package VivaEvents\Helper
 */
class JsonLd
{
    /** Max number of occasions printed as separate events */
    private const MAX_OCCASIONS = 10;

    /**
     * JsonLd constructor.
     */
    public function __construct()
    {
        add_action('wp_head', array($this, 'render'));
    }

    /**
     * @return void
     */
    public function render(): void
    {
        if (!is_singular(Config::POST_TYPE)) {
            return;
        }

        $schema = $this->build(get_queried_object_id());

        if (empty($schema)) {
            return;
        }

        printf(
            '<script type="application/ld+json">%s</script>' . "\n",
            wp_json_encode(count($schema) === 1 ? $schema[0] : $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * @param int $postId
     * @return array List of Event objects
     */
    public function build(int $postId): array
    {
        $event     = EventData::get($postId);
        $upcoming  = array_filter($event['occasions'], fn($occasion) => !$occasion['isPast']);
        $occasions = array_slice($upcoming ?: $event['occasions'], 0, self::MAX_OCCASIONS);

        $base = array(
            '@context'            => 'https://schema.org',
            '@type'               => 'Event',
            'name'                => get_the_title($postId),
            'url'                 => get_permalink($postId),
            'description'         => $event['introduction'] ?: wp_strip_all_tags(get_the_excerpt($postId)),
            'eventStatus'         => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
        );

        if ($image = get_the_post_thumbnail_url($postId, 'full')) {
            $base['image'] = array($image);
        }

        if ($event['place']) {
            $place    = $event['place'];
            $location = array(
                '@type' => 'Place',
                'name'  => $place['name'] ?: get_the_title($postId),
            );

            $address = array_filter(array(
                'streetAddress'   => $place['streetAddress'],
                'postalCode'      => $place['postalCode'],
                'addressLocality' => $place['city'],
            ));
            if ($address) {
                $location['address'] = array('@type' => 'PostalAddress', 'addressCountry' => 'SE') + $address;
            }

            if ($place['lat'] !== null) {
                $location['geo'] = array(
                    '@type'     => 'GeoCoordinates',
                    'latitude'  => $place['lat'],
                    'longitude' => $place['lng'],
                );
            }

            $base['location'] = $location;
        }

        if ($event['organizer'] || $event['contact']['website']) {
            $base['organizer'] = array_filter(array(
                '@type' => 'Organization',
                'name'  => $event['organizer'] ?: $event['contact']['person'],
                'url'   => $event['contact']['website'],
            ));
        }

        if ($event['priceFrom'] !== '' || $event['booking']['link']) {
            $base['offers'] = array_filter(array(
                '@type'         => 'Offer',
                'price'         => $event['priceFrom'],
                'priceCurrency' => $event['priceFrom'] !== '' ? ($event['currency'] ?: 'SEK') : '',
                'url'           => $event['booking']['link'],
            ), fn($value) => $value !== '');
        }

        $schema = array();
        foreach ($occasions as $occasion) {
            $schema[] = $base + array(
                'startDate' => wp_date('c', $occasion['start']),
                'endDate'   => wp_date('c', $occasion['end']),
            );
        }

        /**
         * Filter the JSON-LD events.
         *
         * @param array $schema
         * @param int   $postId
         */
        return apply_filters('VivaEvents/Helper/JsonLd', $schema, $postId);
    }
}
