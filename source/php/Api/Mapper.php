<?php

namespace VivaEvents\Api;

/**
 * Class Mapper
 *
 * Converts a CBIS product (decoded JSON) into a normalized array used by the importer.
 * All CBIS attribute ids are collected as constants here – add new fields in one place.
 *
 * @package VivaEvents\Api
 */
class Mapper
{
    /* CBIS "Information" attribute ids */
    public const ATTR_NAME           = 99;
    public const ATTR_INTRODUCTION   = 101;
    public const ATTR_DESCRIPTION    = 102;
    public const ATTR_PRICE          = 106;
    public const ATTR_PHONE          = 107;
    public const ATTR_EMAIL          = 109;
    public const ATTR_WEBSITE        = 110;
    public const ATTR_CONTACT_PERSON = 160;
    public const ATTR_EMAIL_FALLBACK = 161; // "E-post", used when 109 "Arrangör e-post" is empty
    public const ATTR_STREET_ADDRESS = 117;
    public const ATTR_POSTAL_CODE    = 120;
    public const ATTR_CITY           = 121;
    public const ATTR_EVENT_LINK     = 125;
    public const ATTR_BOOKING_LINK   = 126;
    public const ATTR_BOOKING_EXTERN = 671; // "Extern bokningslänk", used when 126 is empty
    public const ATTR_BOOKING_PHONE  = 145;
    public const ATTR_AGE_LIMIT      = 127;
    public const ATTR_NOTE           = 162;
    public const ATTR_ORGANIZER      = 261;
    public const ATTR_CO_ORGANIZER   = 262;
    public const ATTR_CURRENCY       = 402;
    public const ATTR_YOUTUBE        = 577;
    public const ATTR_PRICE_FROM     = 1012;

    /* Boolean attributes listed as accessibility features when "True" */
    public const ATTR_ACCESSIBILITY = array(
        100036, // Handikappvänligt
        102806, // Tillgänglighet för rullstolsburen
        102807, // Tillgänglig för synskadade
        102808, // Tillgängligt för hörselskadade
        102809, // Tillgänglighetsanpassad toalett
        102810, // Tillgänglighetsanpassad parkeringsplats
        102811, // Tillgänglig hiss
        102812, // Tillgänglighet för astmatiker
        100093, // Handikapparkering
        100094, // Hörslinga
        100095, // Handikapptoalett
        101014, // Framkomlighet för synskadade
        102030, // Rullstolsanpassat
        100631, // Allergianpassat
    );

    /* Media type used as featured image */
    public const MEDIA_MAIN_IMAGE = 'MainImage';

    /**
     * @param int[] $rootCategoryIds Selected category ids. Only categories below these are mapped to terms.
     */
    public function __construct(private array $rootCategoryIds = array())
    {
        $this->rootCategoryIds = array_map('intval', $rootCategoryIds);
    }

    /**
     * Map a CBIS product to a normalized event array.
     *
     * @param array $product A single item from the CBIS "Result" list
     * @return array|null Null if the product lacks an id or name
     */
    public function map(array $product): ?array
    {
        $id   = (string) ($product['Id'] ?? '');
        $name = trim((string) ($product['Name'] ?? ''));

        if ($id === '' || $name === '') {
            return null;
        }

        $info      = $this->getInformation($product);
        $occasions = $this->getOccasions($product);
        $arena     = $this->getArena($product);
        $latitude  = $this->coordinate($product['Position']['Latitude'] ?? null);
        $longitude = $this->coordinate($product['Position']['Longitude'] ?? null);

        // Most products lack Position – fall back to the arena of the occasions
        if ($latitude === '' || $longitude === '') {
            $latitude  = $this->coordinate($arena['Position']['Latitude'] ?? null);
            $longitude = $this->coordinate($arena['Position']['Longitude'] ?? null);
        }

        $event = array(
            'cbis_id'        => $id,
            'title'          => $name,
            'introduction'   => $this->text($info[self::ATTR_INTRODUCTION]['Value'] ?? ''),
            'content'        => wp_kses_post((string) ($info[self::ATTR_DESCRIPTION]['Value'] ?? '')),
            'price'          => $this->text($info[self::ATTR_PRICE]['Value'] ?? ''),
            'phone'          => $this->text($info[self::ATTR_PHONE]['Value'] ?? ''),
            'price_from'     => $this->number($info[self::ATTR_PRICE_FROM]['Value'] ?? ''),
            'currency'       => strtoupper($this->text($info[self::ATTR_CURRENCY]['Value'] ?? '')),
            'age_limit'      => $this->number($info[self::ATTR_AGE_LIMIT]['Value'] ?? ''),
            'note'           => $this->text($info[self::ATTR_NOTE]['Value'] ?? ''),
            'phone'          => $this->text($info[self::ATTR_PHONE]['Value'] ?? ''),
            'email'          => sanitize_email((string) ($info[self::ATTR_EMAIL]['Value'] ?? ''))
                ?: sanitize_email((string) ($info[self::ATTR_EMAIL_FALLBACK]['Value'] ?? '')),
            'website'        => $this->url($info[self::ATTR_WEBSITE]['Value'] ?? ''),
            'event_link'     => $this->url($info[self::ATTR_EVENT_LINK]['Value'] ?? ''),
            'booking_link'   => $this->url($info[self::ATTR_BOOKING_LINK]['Value'] ?? '')
                ?: $this->url($info[self::ATTR_BOOKING_EXTERN]['Value'] ?? ''),
            'booking_phone'  => $this->text($info[self::ATTR_BOOKING_PHONE]['Value'] ?? ''),
            'youtube'        => $this->url($info[self::ATTR_YOUTUBE]['Value'] ?? ''),
            'contact_person' => $this->text($info[self::ATTR_CONTACT_PERSON]['Value'] ?? ''),
            'organizer'      => $this->text($info[self::ATTR_ORGANIZER]['Value'] ?? ''),
            'co_organizer'   => $this->text($info[self::ATTR_CO_ORGANIZER]['Value'] ?? ''),
            'accessibility'  => $this->getAccessibility($info),
            'image_url'      => $this->getMainImageUrl($product),
            'occasions'      => $occasions,
            'expires_at'     => $this->timestamp($product['ExpiresAt'] ?? null),
            'place_name'     => $this->text($arena['Name'] ?? ''),
            'street_address' => $this->text($info[self::ATTR_STREET_ADDRESS]['Value'] ?? ''),
            'postal_code'    => $this->text($info[self::ATTR_POSTAL_CODE]['Value'] ?? ''),
            'city'           => $this->text($info[self::ATTR_CITY]['Value'] ?? ''),
            'latitude'       => $latitude,
            'longitude'      => $longitude,
            'categories'     => $this->getCategoryPaths($product),
        );

        /**
         * Filter the mapped event, e.g. to add more CBIS attributes.
         *
         * @param array $event   Normalized event
         * @param array $product Raw CBIS product
         */
        return apply_filters('VivaEvents/Api/Mapper/event', $event, $product);
    }

    /**
     * Index the "Information" list by attribute id.
     *
     * @param array $product
     * @return array<int, array> Attribute id => attribute (Id, Name, Value, Type)
     */
    private function getInformation(array $product): array
    {
        $info = array();

        foreach ((array) ($product['Information'] ?? array()) as $attribute) {
            if (isset($attribute['Id'])) {
                $info[(int) $attribute['Id']] = $attribute;
            }
        }

        return $info;
    }

    /**
     * Names of accessibility attributes whose value is "True".
     *
     * @param array $info Indexed information
     * @return string[]
     */
    private function getAccessibility(array $info): array
    {
        $features = array();

        foreach (self::ATTR_ACCESSIBILITY as $attributeId) {
            $attribute = $info[$attributeId] ?? null;

            if ($attribute && strtolower((string) ($attribute['Value'] ?? '')) === 'true') {
                $features[] = $this->text($attribute['Name'] ?? '');
            }
        }

        return array_values(array_filter($features));
    }

    /**
     * Url of the main image (falls back to the first image).
     *
     * @param array $product
     * @return string
     */
    private function getMainImageUrl(array $product): string
    {
        $media = (array) ($product['Media'] ?? array());

        foreach ($media as $item) {
            if (($item['Type'] ?? '') === self::MEDIA_MAIN_IMAGE && !empty($item['Url'])) {
                return $this->url($item['Url']);
            }
        }

        return !empty($media[0]['Url']) ? $this->url($media[0]['Url']) : '';
    }

    /**
     * Occasions as unix timestamps, sorted by start.
     *
     * @param array $product
     * @return array<int, array{start:int, end:int}>
     */
    private function getOccasions(array $product): array
    {
        $occasions = array();

        foreach ((array) ($product['Occasions'] ?? array()) as $occasion) {
            $start = $this->timestamp($occasion['Start'] ?? null);

            if ($start === null) {
                continue;
            }

            $end = $this->timestamp($occasion['End'] ?? null);

            $occasions[] = array(
                'start' => $start,
                'end'   => ($end !== null && $end >= $start) ? $end : $start,
            );
        }

        usort($occasions, fn($a, $b) => $a['start'] <=> $b['start']);

        return $occasions;
    }

    /**
     * Arena (venue) of the first occasion that has one: Name, Id, Position.
     *
     * @param array $product
     * @return array
     */
    private function getArena(array $product): array
    {
        foreach ((array) ($product['Occasions'] ?? array()) as $occasion) {
            if (!empty($occasion['Arena']) && is_array($occasion['Arena'])) {
                return $occasion['Arena'];
            }
        }

        return array();
    }

    /**
     * Category paths below the selected root categories.
     *
     * Example: selected 20491 (Evenemang) and path
     * Tingsryd kommun > Se & Göra > Evenemang > Jul gives [[{id: 29157, name: Jul}]].
     *
     * @param array $product
     * @return array<int, array<int, array{id:int, name:string}>>
     */
    private function getCategoryPaths(array $product): array
    {
        $paths = array();

        foreach ((array) ($product['Categories'] ?? array()) as $category) {
            $path  = (array) ($category['Path'] ?? array());
            $start = null;

            foreach ($path as $index => $node) {
                if (in_array((int) ($node['Id'] ?? 0), $this->rootCategoryIds, true)) {
                    $start = $index + 1;
                }
            }

            if ($start === null) {
                continue;
            }

            $below = array();
            foreach (array_slice($path, $start) as $node) {
                if (!empty($node['Id']) && !empty($node['Section'])) {
                    $below[] = array('id' => (int) $node['Id'], 'name' => $this->text($node['Section']));
                }
            }

            if (!empty($below)) {
                $paths[implode('/', array_column($below, 'id'))] = $below;
            }
        }

        return array_values($paths);
    }

    /**
     * @param mixed $value
     * @return string
     */
    private function text($value): string
    {
        return trim(sanitize_text_field((string) $value));
    }

    /**
     * Numeric value as string without trailing decimals ("470.0" => "470"), empty if not numeric.
     *
     * @param mixed $value
     * @return string
     */
    private function number($value): string
    {
        $value = str_replace(',', '.', trim((string) $value));

        return is_numeric($value) ? (string) ($value + 0) : '';
    }

    /**
     * Normalize urls, including protocol relative ones (//images.citybreak.com/...).
     *
     * @param mixed $value
     * @return string
     */
    private function url($value): string
    {
        $url = trim((string) $value);

        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        } elseif (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        return esc_url_raw($url);
    }

    /**
     * Parse an ISO 8601 date (CBIS uses UTC with trailing Z).
     *
     * @param mixed $value
     * @return int|null
     */
    private function timestamp($value): ?int
    {
        if (empty($value)) {
            return null;
        }

        $time = strtotime((string) $value);

        return $time === false ? null : $time;
    }

    /**
     * @param mixed $value
     * @return string
     */
    private function coordinate($value): string
    {
        return is_numeric($value) ? (string) (float) $value : '';
    }
}
