<?php

namespace VivaEvents;

/**
 * Class App
 *
 * Bootstraps the plugin: content types, views, admin, import and frontend.
 *
 * @package VivaEvents
 */
class App
{
    private const OPTION_FLUSH_REWRITE = 'viva_events_flush_rewrite';

    /**
     * App constructor.
     */
    public function __construct()
    {
        $postType = new Entity\PostType(
            __('Events', 'viva-events'),
            __('Event', 'viva-events'),
            Config::POST_TYPE,
            array(
                'description'         => __('Events imported from CBIS', 'viva-events'),
                'menu_icon'           => 'dashicons-calendar-alt',
                'public'              => true,
                'publicly_queryable'  => true,
                'show_ui'             => true,
                'show_in_nav_menus'   => true,
                'show_in_rest'        => true,
                'has_archive'         => Config::ARCHIVE_SLUG,
                'hierarchical'        => false,
                'exclude_from_search' => false,
                'rewrite'             => array(
                    'slug'       => Config::ARCHIVE_SLUG,
                    'with_front' => false,
                ),
                'taxonomies'          => array(Config::TAXONOMY),
                'supports'            => array('title', 'editor', 'excerpt', 'thumbnail', 'revisions'),
            )
        );

        $postType->addTableColumn('next_occasion', __('Next date', 'viva-events'), true, function ($column, $postId) {
            $next = (int) get_post_meta($postId, Config::META_NEXT_OCCASION, true);
            echo $next ? esc_html(wp_date('Y-m-d H:i', $next)) : '–';
        });

        new Entity\Taxonomy(
            __('Event categories', 'viva-events'),
            __('Event category', 'viva-events'),
            Config::TAXONOMY,
            Config::POST_TYPE,
            array(
                'public'            => true,
                'hierarchical'      => true,
                'show_ui'           => true,
                'show_admin_column' => true,
                'show_in_nav_menus' => true,
                'show_in_rest'      => true,
                'query_var'         => true,
                'rewrite'           => array(
                    'slug'       => Config::ARCHIVE_SLUG . '/kategori',
                    'with_front' => false,
                ),
            )
        );

        // Add the plugin view path for single events
        add_action('template_redirect', function () {
            if (is_singular(Config::POST_TYPE)) {
                add_filter('Municipio/viewPaths', array($this, 'addViewPaths'), 2, 1);
            }

            // Event archive: override the PostsList card (views/post/card.blade.php).
            // Municipio's Template::renderView() passes the paths to BladeService::makeView(), which prepends
            // them one by one – so the LAST path wins. PostsList appends its views at priority 10, so the
            // plugin path is appended after it.
            if (is_post_type_archive(Config::POST_TYPE) || is_tax(Config::TAXONOMY)) {
                add_filter('Municipio/viewPaths', fn($paths) => array_merge($paths, array(VIVA_EVENTS_VIEW_PATH)), 20, 1);
            }
        }, 10);

        // Async archive rendering (filters/pagination via REST municipio/v1/posts-list/render) uses its own Blade instance
        add_filter('ComponentLibrary/ViewPaths', array($this, 'addAsyncArchiveViewPath'));

        add_action('pre_get_posts', array($this, 'adminOrderByNextOccasion'));
        add_action('init', array($this, 'maybeFlushRewriteRules'), 99);

        new Controller();
        new Helper\JsonLd();
        $import = new Cron\Import();

        if (is_admin()) {
            new Admin\Settings($import);
        }
    }

    /**
     * Activation: schedule the import and flush rewrite rules on the next request
     * (after the post type has been registered).
     *
     * @return void
     */
    public static function activate(): void
    {
        update_option(self::OPTION_FLUSH_REWRITE, 1);
        Cron\Import::activate();
    }

    /**
     * Deactivation: remove the scheduled import.
     *
     * @return void
     */
    public static function deactivate(): void
    {
        Cron\Import::deactivate();
        flush_rewrite_rules();
    }

    /**
     * @return void
     */
    public function maybeFlushRewriteRules(): void
    {
        if (get_option(self::OPTION_FLUSH_REWRITE)) {
            delete_option(self::OPTION_FLUSH_REWRITE);
            flush_rewrite_rules();
        }
    }

    /**
     * Add searchable blade template paths
     *
     * @param array $array Template paths
     * @return array Modified template paths
     */
    public function addViewPaths($array): array
    {
        // If a child theme is active, insert the plugin view path after the child theme views.
        if (is_child_theme()) {
            array_splice($array, 2, 0, array(VIVA_EVENTS_VIEW_PATH));
        } else {
            array_unshift($array, VIVA_EVENTS_VIEW_PATH);
        }

        return $array;
    }

    /**
     * Use the plugin's archive card when Municipio renders the event archive list asynchronously.
     * PostsListRender builds a Blade instance from only the PostsList views; the first path wins there.
     *
     * @param array $paths View paths
     * @return array
     */
    public function addAsyncArchiveViewPath($paths): array
    {
        $paths = (array) $paths;

        if (!defined('REST_REQUEST') || !REST_REQUEST || empty($_GET['attributes'])) {
            return $paths;
        }

        $attributes = json_decode(wp_unslash((string) $_GET['attributes']), true);

        if (!is_array($attributes) || ($attributes['postType'] ?? '') !== Config::POST_TYPE) {
            return $paths;
        }

        array_unshift($paths, VIVA_EVENTS_VIEW_PATH);

        return array_values(array_unique($paths));
    }

    /**
     * Make the "Next date" admin column sortable.
     *
     * @param \WP_Query $query
     * @return void
     */
    public function adminOrderByNextOccasion($query): void
    {
        if (!is_admin() || !$query->is_main_query() || $query->get('orderby') !== 'next_occasion') {
            return;
        }

        $query->set('meta_key', Config::META_NEXT_OCCASION);
        $query->set('orderby', 'meta_value_num');
    }
}
