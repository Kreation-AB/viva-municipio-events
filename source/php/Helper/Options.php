<?php

namespace VivaEvents\Helper;

use VivaEvents\Config;

/**
 * Class Options
 *
 * Reads plugin settings. Constants in wp-config.php take precedence over the admin settings.
 * Values are read with get_option() (ACF stores options page values as "options_{name}"),
 * so this also works in cron and CLI context.
 *
 * @package VivaEvents\Helper
 */
class Options
{
    /**
     * API url for product search
     *
     * @return string
     */
    public static function getApiUrl(): string
    {
        if (self::isApiUrlFromConstant()) {
            return (string) constant(Config::CONSTANT_API_URL);
        }

        $url = (string) get_option('options_viva_events_api_url', '');

        return $url !== '' ? $url : Config::DEFAULT_API_URL;
    }

    /**
     * API key
     *
     * @return string
     */
    public static function getApiKey(): string
    {
        if (self::isApiKeyFromConstant()) {
            return (string) constant(Config::CONSTANT_API_KEY);
        }

        return (string) get_option('options_viva_events_api_key', '');
    }

    /**
     * Selected CBIS category ids (checkboxes + manually entered ids)
     *
     * @return int[]
     */
    public static function getCategoryIds(): array
    {
        $selected = get_option('options_viva_events_categories', array());
        $selected = is_array($selected) ? $selected : array();

        $manual = (string) get_option('options_viva_events_categories_manual', '');
        $manual = preg_split('/[\s,;]+/', $manual, -1, PREG_SPLIT_NO_EMPTY) ?: array();

        $ids = array_map('intval', array_merge($selected, $manual));

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * Whether the API url is defined in wp-config.php
     *
     * @return bool
     */
    public static function isApiUrlFromConstant(): bool
    {
        return defined(Config::CONSTANT_API_URL) && constant(Config::CONSTANT_API_URL) !== '';
    }

    /**
     * Whether the API key is defined in wp-config.php
     *
     * @return bool
     */
    public static function isApiKeyFromConstant(): bool
    {
        return defined(Config::CONSTANT_API_KEY) && constant(Config::CONSTANT_API_KEY) !== '';
    }
}
