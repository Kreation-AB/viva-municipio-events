<?php

namespace VivaEvents\Admin;

use VivaEvents\Api\Client;
use VivaEvents\Config;
use VivaEvents\Cron\Import;
use VivaEvents\Helper\Options;

/**
 * Class Settings
 *
 * ACF options page "Settings" under the Events menu.
 * The fields are defined in source/php/AcfFields – this class only adds dynamic behaviour:
 * - fills the category checkboxes from the CBIS category tree
 * - locks fields that are defined as constants in wp-config.php
 * - never prints the saved API key
 * - adds "Test connection", "Import now" and "Refresh categories" actions and the last import log
 *
 * @package VivaEvents\Admin
 */
class Settings
{
    private const ACTION_IMPORT     = 'viva_events_import_now';
    private const ACTION_TEST       = 'viva_events_test_connection';
    private const ACTION_CATEGORIES = 'viva_events_refresh_categories';
    private const NOTICE_TRANSIENT  = 'viva_events_notice_';

    /**
     * Settings constructor.
     *
     * @param Import $import Importer used by "Import now"
     */
    public function __construct(private Import $import)
    {
        add_action('acf/init', array($this, 'registerSettingsPage'));

        add_filter('acf/load_field/key=' . Config::FIELD_CATEGORIES, array($this, 'loadCategoryChoices'));
        add_filter('acf/load_field/key=' . Config::FIELD_API_URL, array($this, 'lockApiUrlField'));
        add_filter('acf/load_field/key=' . Config::FIELD_API_KEY, array($this, 'lockApiKeyField'));
        add_filter('acf/load_value/key=' . Config::FIELD_API_KEY, array($this, 'hideApiKey'));
        add_filter('acf/update_value/key=' . Config::FIELD_API_KEY, array($this, 'keepApiKeyWhenEmpty'));
        add_filter('acf/load_field/key=' . Config::FIELD_STATUS, array($this, 'loadStatusMessage'));

        add_action('admin_post_' . self::ACTION_IMPORT, array($this, 'handleImport'));
        add_action('admin_post_' . self::ACTION_TEST, array($this, 'handleTestConnection'));
        add_action('admin_post_' . self::ACTION_CATEGORIES, array($this, 'handleRefreshCategories'));
        add_action('admin_notices', array($this, 'renderNotice'));
    }

    /**
     * Register the options page
     *
     * @return void
     */
    public function registerSettingsPage(): void
    {
        if (!function_exists('acf_add_options_sub_page')) {
            return;
        }

        acf_add_options_sub_page(array(
            'page_title'  => __('Event settings', 'viva-events'),
            'menu_title'  => __('Settings', 'viva-events'),
            'menu_slug'   => Config::SETTINGS_PAGE_SLUG,
            'parent_slug' => 'edit.php?post_type=' . Config::POST_TYPE,
            'capability'  => 'manage_options',
        ));
    }

    /**
     * Fill category checkboxes from the CBIS category tree.
     *
     * @param array $field
     * @return array
     */
    public function loadCategoryChoices(array $field): array
    {
        if (!$this->isSettingsScreen()) {
            return $field;
        }

        $tree = $this->getCategoryTree();

        if (is_wp_error($tree)) {
            $field['instructions'] = sprintf(
                __('The category list could not be loaded from CBIS (%s). Enter category ids manually below.', 'viva-events'),
                esc_html($tree->get_error_message())
            );
            $field['choices'] = array();
            return $field;
        }

        $field['choices'] = $this->flattenCategoryTree($tree);

        return $field;
    }

    /**
     * @param array $field
     * @return array
     */
    public function lockApiUrlField(array $field): array
    {
        return Options::isApiUrlFromConstant() ? $this->lockField($field, Config::CONSTANT_API_URL) : $field;
    }

    /**
     * @param array $field
     * @return array
     */
    public function lockApiKeyField(array $field): array
    {
        if (Options::isApiKeyFromConstant()) {
            return $this->lockField($field, Config::CONSTANT_API_KEY);
        }

        if (get_option('options_viva_events_api_key', '') !== '') {
            $field['placeholder']  = __('Saved – leave empty to keep the current key', 'viva-events');
        }

        return $field;
    }

    /**
     * Never print the saved key in the form.
     *
     * @param mixed $value
     * @return string
     */
    public function hideApiKey($value): string
    {
        return is_admin() ? '' : (string) $value;
    }

    /**
     * Keep the saved key when the field is submitted empty.
     *
     * @param mixed $value
     * @return string
     */
    public function keepApiKeyWhenEmpty($value): string
    {
        $value = trim((string) $value);

        return $value === '' ? (string) get_option('options_viva_events_api_key', '') : $value;
    }

    /**
     * Render the action buttons and the last import log in the message field.
     *
     * @param array $field
     * @return array
     */
    public function loadStatusMessage(array $field): array
    {
        if (!$this->isSettingsScreen()) {
            return $field;
        }

        $buttons = sprintf(
            '<p><a class="button button-primary" href="%s">%s</a> <a class="button" href="%s">%s</a> <a class="button" href="%s">%s</a></p>',
            esc_url($this->actionUrl(self::ACTION_IMPORT)),
            esc_html__('Import now', 'viva-events'),
            esc_url($this->actionUrl(self::ACTION_TEST)),
            esc_html__('Test connection', 'viva-events'),
            esc_url($this->actionUrl(self::ACTION_CATEGORIES)),
            esc_html__('Refresh categories', 'viva-events')
        );

        $next = wp_next_scheduled(Config::CRON_HOOK);
        $info = '<p>' . sprintf(
            esc_html__('Next scheduled import: %s', 'viva-events'),
            $next ? esc_html(wp_date('Y-m-d H:i', $next)) : '–'
        ) . '</p>';

        $field['message'] = $buttons . $info . $this->renderLog(get_option(Config::OPTION_LAST_IMPORT));

        return $field;
    }

    /**
     * admin-post: run the import now
     *
     * @return void
     */
    public function handleImport(): void
    {
        $this->verifyRequest(self::ACTION_IMPORT);

        $log = $this->import->run();

        $this->redirectWithNotice(
            $log['success'] ? 'success' : 'error',
            $log['success']
                ? sprintf(
                    __('Import finished: %1$d created, %2$d updated, %3$d unchanged, %4$d unpublished, %5$d skipped (no upcoming dates).', 'viva-events'),
                    $log['created'],
                    $log['updated'],
                    $log['unchanged'],
                    $log['unpublished'],
                    $log['skipped'] ?? 0
                )
                : __('Import failed:', 'viva-events') . ' ' . implode(' ', $log['errors'])
        );
    }

    /**
     * admin-post: test the connection with the current settings
     *
     * @return void
     */
    public function handleTestConnection(): void
    {
        $this->verifyRequest(self::ACTION_TEST);

        $categoryIds = Options::getCategoryIds();
        $result      = (new Client())->searchProducts(0, $categoryIds);

        if (is_wp_error($result)) {
            $this->redirectWithNotice('error', __('Connection failed:', 'viva-events') . ' ' . $result->get_error_message());
        }

        $this->redirectWithNotice('success', sprintf(
            __('Connection OK. CBIS returned %d events for the selected categories.', 'viva-events'),
            (int) ($result['TotalResults'] ?? 0)
        ));
    }

    /**
     * admin-post: clear the cached category tree
     *
     * @return void
     */
    public function handleRefreshCategories(): void
    {
        $this->verifyRequest(self::ACTION_CATEGORIES);

        delete_transient(Config::TRANSIENT_CATEGORY);
        $tree = $this->getCategoryTree();

        if (is_wp_error($tree)) {
            $this->redirectWithNotice('error', __('Could not load categories:', 'viva-events') . ' ' . $tree->get_error_message());
        }

        $this->redirectWithNotice('success', __('The category list has been refreshed.', 'viva-events'));
    }

    /**
     * Show the result of the last action on the settings page.
     *
     * @return void
     */
    public function renderNotice(): void
    {
        if (!$this->isSettingsScreen()) {
            return;
        }

        $key    = self::NOTICE_TRANSIENT . get_current_user_id();
        $notice = get_transient($key);

        if (!is_array($notice)) {
            return;
        }

        delete_transient($key);

        printf(
            '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
            $notice['type'] === 'success' ? 'success' : 'error',
            esc_html($notice['message'])
        );
    }

    /**
     * Category tree from CBIS, cached for 12 hours.
     *
     * @return array|\WP_Error
     */
    private function getCategoryTree(): array|\WP_Error
    {
        $tree = get_transient(Config::TRANSIENT_CATEGORY);

        if (is_array($tree)) {
            return $tree;
        }

        $tree = (new Client())->getCategories();

        if (!is_wp_error($tree)) {
            set_transient(Config::TRANSIENT_CATEGORY, $tree, 12 * HOUR_IN_SECONDS);
        }

        return $tree;
    }

    /**
     * Flatten the tree to ACF checkbox choices with indentation.
     *
     * @param array $node  Node with Id, Name, Children
     * @param int   $depth
     * @return array<int, string> Category id => label
     */
    private function flattenCategoryTree(array $node, int $depth = 0): array
    {
        $choices = array();

        if (isset($node['Id'], $node['Name'])) {
            $choices[(int) $node['Id']] = str_repeat('— ', $depth) . $node['Name'] . ' (' . (int) $node['Id'] . ')';
        }

        foreach ((array) ($node['Children'] ?? array()) as $child) {
            $choices += $this->flattenCategoryTree($child, $depth + 1);
        }

        return $choices;
    }

    /**
     * Render the last import log as HTML.
     *
     * @param mixed $log
     * @return string
     */
    private function renderLog($log): string
    {
        if (!is_array($log) || empty($log['time'])) {
            return '<p>' . esc_html__('No import has run yet.', 'viva-events') . '</p>';
        }

        $html  = '<h4>' . esc_html__('Last import', 'viva-events') . '</h4><ul>';
        $html .= '<li>' . esc_html__('Time:', 'viva-events') . ' ' . esc_html(wp_date('Y-m-d H:i', $log['time'])) . '</li>';
        $html .= '<li>' . esc_html__('Status:', 'viva-events') . ' ' . ($log['success'] ? esc_html__('OK', 'viva-events') : esc_html__('Failed', 'viva-events')) . '</li>';
        $html .= '<li>' . sprintf(
            esc_html__('%1$d events in CBIS – %2$d created, %3$d updated, %4$d unchanged, %5$d unpublished, %6$d skipped (no upcoming dates)', 'viva-events'),
            (int) $log['total'],
            (int) $log['created'],
            (int) $log['updated'],
            (int) $log['unchanged'],
            (int) $log['unpublished'],
            (int) ($log['skipped'] ?? 0)
        ) . '</li></ul>';

        if (!empty($log['errors'])) {
            $html .= '<p><strong>' . esc_html__('Errors:', 'viva-events') . '</strong></p><ul>';
            foreach ($log['errors'] as $error) {
                $html .= '<li>' . esc_html($error) . '</li>';
            }
            $html .= '</ul>';
        }

        return $html;
    }

    /**
     * Disable a field and explain that it is set in wp-config.php.
     *
     * @param array  $field
     * @param string $constant
     * @return array
     */
    private function lockField(array $field, string $constant): array
    {
        $field['disabled']     = 1;
        $field['readonly']     = 1;
        $field['instructions'] = sprintf(__('Set by the constant %s in wp-config.php.', 'viva-events'), $constant);

        return $field;
    }

    /**
     * @param string $action
     * @return string
     */
    private function actionUrl(string $action): string
    {
        return wp_nonce_url(admin_url('admin-post.php?action=' . $action), $action);
    }

    /**
     * Check capability and nonce, die otherwise.
     *
     * @param string $action
     * @return void
     */
    private function verifyRequest(string $action): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to do this.', 'viva-events'), 403);
        }

        check_admin_referer($action);
    }

    /**
     * Store a notice and go back to the settings page.
     *
     * @param string $type    success|error
     * @param string $message
     * @return never
     */
    private function redirectWithNotice(string $type, string $message): never
    {
        set_transient(self::NOTICE_TRANSIENT . get_current_user_id(), array('type' => $type, 'message' => $message), MINUTE_IN_SECONDS);

        wp_safe_redirect(admin_url('edit.php?post_type=' . Config::POST_TYPE . '&page=' . Config::SETTINGS_PAGE_SLUG));
        exit;
    }

    /**
     * @return bool
     */
    private function isSettingsScreen(): bool
    {
        return is_admin() && (($_GET['page'] ?? '') === Config::SETTINGS_PAGE_SLUG);
    }
}
