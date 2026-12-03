<?php

namespace VivaEvents\Helper;

use DateTimeImmutable;
use VivaEvents\Config;

/**
 * Class EventData
 *
 * Reads an imported event (ACF fields + meta) and prepares it for views and JSON-LD.
 * Used by the Controller (Blade data) and JsonLd.
 *
 * @package VivaEvents\Helper
 */
class EventData
{
    /**
     * Get all data for an event.
     *
     * @param int $postId
     * @return array{
     *     introduction: string,
     *     occasions: array,
     *     nextOccasion: ?array,
     *     isPast: bool,
     *     price: string,
     *     priceFrom: string,
     *     currency: string,
     *     ageLimit: string,
     *     booking: array{link: string, phone: string},
     *     contact: array{person: string, phone: string, email: string, website: string, eventLink: string},
     *     organizer: string,
     *     coOrganizer: string,
     *     accessibility: string[],
     *     place: ?array{name: string, streetAddress: string, postalCode: string, city: string, lat: ?float, lng: ?float},
     *     youtube: string,
     *     note: string,
     *     categories: string[]
     * }
     */
    public static function get(int $postId): array
    {
        $occasions = self::getOccasions($postId);
        $upcoming  = array_values(array_filter($occasions, fn($occasion) => !$occasion['isPast']));

        $lat   = self::field('latitude', $postId);
        $lng   = self::field('longitude', $postId);
        $place = array(
            'name'          => (string) self::field('place_name', $postId),
            'streetAddress' => (string) self::field('street_address', $postId),
            'postalCode'    => (string) self::field('postal_code', $postId),
            'city'          => (string) self::field('city', $postId),
            'lat'           => is_numeric($lat) && is_numeric($lng) ? (float) $lat : null,
            'lng'           => is_numeric($lat) && is_numeric($lng) ? (float) $lng : null,
        );

        $accessibility = self::field('accessibility', $postId);
        $accessibility = is_array($accessibility) ? array_filter(array_column($accessibility, 'feature')) : array();

        $terms = get_the_terms($postId, Config::TAXONOMY);

        $data = array(
            'introduction'  => (string) self::field('introduction', $postId),
            'occasions'     => $occasions,
            'nextOccasion'  => $upcoming[0] ?? null,
            'isPast'        => !empty($occasions) && empty($upcoming),
            'price'         => (string) self::field('price', $postId),
            'priceFrom'     => (string) self::field('price_from', $postId),
            'currency'      => (string) self::field('currency', $postId),
            'ageLimit'      => (string) self::field('age_limit', $postId),
            'booking'       => array(
                'link'  => (string) self::field('booking_link', $postId),
                'phone' => (string) self::field('booking_phone', $postId),
            ),
            'contact'       => array(
                'person'    => (string) self::field('contact_person', $postId),
                'phone'     => (string) self::field('phone', $postId),
                'email'     => (string) self::field('email', $postId),
                'website'   => (string) self::field('website', $postId),
                'eventLink' => (string) self::field('event_link', $postId),
            ),
            'organizer'     => (string) self::field('organizer', $postId),
            'coOrganizer'   => (string) self::field('co_organizer', $postId),
            'accessibility' => array_values($accessibility),
            'place'         => array_filter($place, fn($value) => $value !== '' && $value !== null) ? $place : null,
            'youtube'       => (string) self::field('youtube', $postId),
            'note'          => (string) self::field('note', $postId),
            'categories'    => is_array($terms) ? wp_list_pluck($terms, 'name') : array(),
        );

        /**
         * Filter event data passed to the view and JSON-LD.
         *
         * @param array $data
         * @param int   $postId
         */
        return apply_filters('VivaEvents/Helper/EventData', $data, $postId);
    }

    /**
     * Whether the event has more than one occasion (only upcoming occasions are stored, see Import).
     * Reads the repeater row count directly – cheap enough for archive cards.
     *
     * @param int $postId
     * @return bool
     */
    public static function hasMoreOccasions(int $postId): bool
    {
        return (int) get_post_meta($postId, 'occasions', true) > 1;
    }

    /**
     * Badge label on archive cards for events with several occasions.
     *
     * @return string
     */
    public static function moreOccasionsLabel(): string
    {
        return __('More dates available', 'viva-events');
    }

    /**
     * Occasions with formatted labels.
     *
     * @param int $postId
     * @return array<int, array{start: int, end: int, date: string, time: string, isPast: bool}>
     */
    public static function getOccasions(int $postId): array
    {
        $rows = self::field('occasions', $postId);

        if (!is_array($rows)) {
            return array();
        }

        $now       = time();
        $occasions = array();

        foreach ($rows as $row) {
            $start = self::toTimestamp($row['start'] ?? '');
            $end   = self::toTimestamp($row['end'] ?? '') ?? $start;

            if ($start === null) {
                continue;
            }

            $occasions[] = array(
                'start'  => $start,
                'end'    => $end,
                'date'   => self::formatDate($start, $end),
                'time'   => self::formatTime($start, $end),
                'isPast' => $end < $now,
            );
        }

        usort($occasions, fn($a, $b) => $a['start'] <=> $b['start']);

        return $occasions;
    }

    /**
     * "lördag 5 december 2026", or "5 december – 7 december 2026" for multi day occasions.
     *
     * @param int $start
     * @param int $end
     * @return string
     */
    private static function formatDate(int $start, int $end): string
    {
        if (wp_date('Y-m-d', $start) === wp_date('Y-m-d', $end)) {
            return wp_date('Y-m-d', $start);
        }

        return wp_date('Y-m-d', $start) . ' – ' . wp_date('Y-m-d', $end);
    }

    /**
     * "10:00–16:00"
     *
     * @param int $start
     * @param int $end
     * @return string
     */
    private static function formatTime(int $start, int $end): string
    {
        $startTime = wp_date('H:i', $start);
        $endTime   = wp_date('H:i', $end);

        return $startTime === $endTime ? $startTime : $startTime . '–' . $endTime;
    }

    /**
     * Convert an ACF date_time_picker value (local time) to a timestamp.
     *
     * @param string $value Y-m-d H:i:s
     * @return int|null
     */
    private static function toTimestamp(string $value): ?int
    {
        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, wp_timezone());

        return $date ? $date->getTimestamp() : null;
    }

    /**
     * Read an ACF field by name (falls back to post meta without ACF).
     *
     * @param string $name
     * @param int    $postId
     * @return mixed
     */
    private static function field(string $name, int $postId)
    {
        return function_exists('get_field') ? get_field($name, $postId) : get_post_meta($postId, $name, true);
    }
}
