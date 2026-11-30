<?php

namespace VivaEvents\Api;

use VivaEvents\Config;
use VivaEvents\Helper\Options;
use WP_Error;

/**
 * Class Client
 *
 * HTTP client for the CBIS REST API.
 * Documentation: https://visit.github.io/api-doc/
 *
 * @package VivaEvents\Api
 */
class Client
{
    private string $apiUrl;
    private string $apiKey;

    /**
     * @param string|null $apiUrl Product search url (defaults to settings)
     * @param string|null $apiKey Api key (defaults to settings)
     */
    public function __construct(?string $apiUrl = null, ?string $apiKey = null)
    {
        $this->apiUrl = $apiUrl ?? Options::getApiUrl();
        $this->apiKey = $apiKey ?? Options::getApiKey();
    }

    /**
     * Search products (events) with occasions in the given categories.
     *
     * @param int   $page        Page index, starting at 0
     * @param int[] $categoryIds CBIS category ids
     * @return array|WP_Error Decoded response: Page, PageSize, TotalResults, Result[]
     */
    public function searchProducts(int $page, array $categoryIds): array|WP_Error
    {
        $body = array(
            'PageSize'   => Config::API_PAGE_SIZE,
            'Page'       => $page,
            'Categories' => array_values(array_map('intval', $categoryIds)),
            'Occasions'  => array('Has' => true),
            'Sorts'      => array(
                array('Field' => 'Occasions', 'Order' => 'Asc'),
            ),
        );

        /**
         * Filter the request body sent to CBIS product search.
         *
         * @param array $body
         * @param int   $page
         */
        $body = apply_filters('VivaEvents/Api/searchProducts/body', $body, $page);

        $data = $this->request('POST', $this->apiUrl, $body);

        if (is_wp_error($data)) {
            return $data;
        }

        if (!isset($data['Result']) || !is_array($data['Result'])) {
            return new WP_Error('viva_events_invalid_response', __('The CBIS response did not contain any result list.', 'viva-events'));
        }

        return $data;
    }

    /**
     * Get the CBIS category tree.
     *
     * @return array|WP_Error Root node: Id, Name, Children[]
     */
    public function getCategories(): array|WP_Error
    {
        $url = apply_filters('VivaEvents/Api/categoryUrl', Config::DEFAULT_CATEGORY_URL);

        return $this->request('GET', $url);
    }

    /**
     * Perform a request and decode the JSON body.
     *
     * @param string     $method HTTP method
     * @param string     $url    Url
     * @param array|null $body   Body, json encoded when set
     * @return array|WP_Error
     */
    private function request(string $method, string $url, ?array $body = null): array|WP_Error
    {
        if ($this->apiKey === '') {
            return new WP_Error('viva_events_missing_key', __('No CBIS API key has been configured.', 'viva-events'));
        }

        if ($url === '' || !wp_http_validate_url($url)) {
            return new WP_Error('viva_events_invalid_url', __('The CBIS API url is not valid.', 'viva-events'));
        }

        $args = array(
            'method'  => $method,
            'timeout' => 30,
            'headers' => array(
                'ApiKey'          => $this->apiKey,
                'Accept-Language' => Config::API_LANGUAGE,
                'Accept'          => 'text/plain',
                'Content-Type'    => 'application/json',
            ),
        );

        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code($response);

        if ($code < 200 || $code >= 300) {
            return new WP_Error(
                'viva_events_http_error',
                sprintf(__('CBIS responded with HTTP status %d.', 'viva-events'), $code)
            );
        }

        $data = json_decode(wp_remote_retrieve_body($response), true);

        if (!is_array($data)) {
            return new WP_Error('viva_events_invalid_json', __('The CBIS response could not be decoded.', 'viva-events'));
        }

        return $data;
    }
}
