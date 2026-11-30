<?php

namespace VivaEvents;

/**
 * Class Config
 *
 * Central place for slugs, meta keys and ACF field keys used across the plugin.
 * Change values here instead of searching through the code.
 *
 * @package VivaEvents
 */
final class Config
{
    /* Content types */
    public const POST_TYPE    = 'viva_event';
    public const TAXONOMY     = 'viva_event_category';
    public const ARCHIVE_SLUG = 'evenemang';

    /* Cron */
    public const CRON_HOOK = 'viva_events_import';
    public const CRON_TIME = '03:00'; // Local site time for the nightly import

    /* Options */
    public const OPTION_LAST_IMPORT = 'viva_events_last_import';
    public const TRANSIENT_LOCK     = 'viva_events_import_lock';
    public const TRANSIENT_CATEGORY = 'viva_events_category_tree';

    /* Constants that can be defined in wp-config.php to override admin settings */
    public const CONSTANT_API_URL = 'VIVA_EVENTS_API_URL';
    public const CONSTANT_API_KEY = 'VIVA_EVENTS_API_KEY';

    /* Default API endpoints */
    public const DEFAULT_API_URL      = 'https://cbis-rest-api.citybreak.com/v1/api/product/';
    public const DEFAULT_CATEGORY_URL = 'https://cbis-rest-api.citybreak.com/v1/api/category';
    public const API_LANGUAGE         = 'sv-SE';
    public const API_PAGE_SIZE        = 49; // CBIS requires < 50

    /* Post meta (internal, not shown in admin) */
    public const META_CBIS_ID          = '_viva_cbis_id'; // Not "_cbis_id": ACF uses that key for the cbis_id field reference
    public const META_HASH             = '_cbis_hash';
    public const META_EXPIRES_AT       = '_cbis_expires_at';
    public const META_NEXT_OCCASION    = '_viva_next_occasion';
    public const META_LAST_OCCASION    = '_viva_last_occasion_end';
    public const META_IMAGE_SOURCE_URL = '_cbis_image_url';
    public const TERM_META_CBIS_ID     = 'cbis_category_id';

    /* ACF settings fields (options page) */
    public const SETTINGS_PAGE_SLUG        = 'viva-events-settings';
    public const FIELD_API_URL             = 'field_viva_events_api_url';
    public const FIELD_API_KEY             = 'field_viva_events_api_key';
    public const FIELD_CATEGORIES          = 'field_viva_events_categories';
    public const FIELD_CATEGORIES_MANUAL   = 'field_viva_events_categories_manual';
    public const FIELD_STATUS              = 'field_viva_events_status';

    /**
     * ACF event fields: field name => field key.
     * Used by the importer (update_field) and the controller (get_field).
     */
    public const EVENT_FIELDS = array(
        'cbis_id'        => 'field_viva_event_cbis_id',
        'introduction'   => 'field_viva_event_introduction',
        'occasions'      => 'field_viva_event_occasions',
        'price'          => 'field_viva_event_price',
        'website'        => 'field_viva_event_website',
        'contact_person' => 'field_viva_event_contact_person',
        'phone'          => 'field_viva_event_phone',
        'email'          => 'field_viva_event_email',
        'accessibility'  => 'field_viva_event_accessibility',
        'latitude'       => 'field_viva_event_latitude',
        'longitude'      => 'field_viva_event_longitude',
        'price_from'     => 'field_viva_event_price_from',
        'currency'       => 'field_viva_event_currency',
        'age_limit'      => 'field_viva_event_age_limit',
        'event_link'     => 'field_viva_event_event_link',
        'booking_link'   => 'field_viva_event_booking_link',
        'booking_phone'  => 'field_viva_event_booking_phone',
        'youtube'        => 'field_viva_event_youtube',
        'organizer'      => 'field_viva_event_organizer',
        'co_organizer'   => 'field_viva_event_co_organizer',
        'note'           => 'field_viva_event_note',
        'place_name'     => 'field_viva_event_place_name',
        'street_address' => 'field_viva_event_street_address',
        'postal_code'    => 'field_viva_event_postal_code',
        'city'           => 'field_viva_event_city',
    );
}
