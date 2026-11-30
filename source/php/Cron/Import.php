<?php

namespace VivaEvents\Cron;

use DateTimeImmutable;
use VivaEvents\Api\Client;
use VivaEvents\Api\Mapper;
use VivaEvents\Config;
use VivaEvents\Helper\Image;
use VivaEvents\Helper\Options;
use WP_Error;

/**
 * Class Import
 *
 * Imports events from CBIS. Runs nightly through WP-cron and can be triggered
 * manually from the settings page.
 *
 * Flow:
 * 1. Lock so two imports never run at the same time.
 * 2. Fetch all pages from CBIS. Abort on any error (nothing is unpublished then).
 * 3. Create/update one post per CBIS product, matched on the CBIS id.
 * 4. Unpublish (draft) events that are no longer in the feed or have passed.
 * 5. Save a log shown on the settings page.
 *
 * @package VivaEvents\Cron
 */
class Import
{
    /** @var array<int, int> CBIS category id => term id, cached during a run */
    private array $termCache = array();

    /**
     * Import constructor.
     */
    public function __construct()
    {
        add_action(Config::CRON_HOOK, array($this, 'run'));
        add_action('admin_init', array(self::class, 'schedule'));
    }

    /**
     * Activation hook: schedule the nightly import.
     *
     * @return void
     */
    public static function activate(): void
    {
        self::schedule();
    }

    /**
     * Deactivation hook: remove the scheduled import.
     *
     * @return void
     */
    public static function deactivate(): void
    {
        wp_clear_scheduled_hook(Config::CRON_HOOK);
    }

    /**
     * Schedule the import daily at Config::CRON_TIME (local time) if not already scheduled.
     *
     * @return void
     */
    public static function schedule(): void
    {
        if (wp_next_scheduled(Config::CRON_HOOK)) {
            return;
        }

        $next = new DateTimeImmutable('today ' . Config::CRON_TIME, wp_timezone());

        if ($next->getTimestamp() <= time()) {
            $next = $next->modify('+1 day');
        }

        wp_schedule_event($next->getTimestamp(), 'daily', Config::CRON_HOOK);
    }

    /**
     * Run the import.
     *
     * @return array Log entry: time, success, created, updated, unchanged, unpublished, errors
     */
    public function run(): array
    {
        $log = array(
            'time'        => time(),
            'success'     => false,
            'total'       => 0,
            'created'     => 0,
            'updated'     => 0,
            'unchanged'   => 0,
            'unpublished' => 0,
            'skipped'     => 0,
            'errors'      => array(),
        );

        if (get_transient(Config::TRANSIENT_LOCK)) {
            $log['errors'][] = __('An import is already running.', 'viva-events');
            return $log; // Do not overwrite the log of the running import
        }

        set_transient(Config::TRANSIENT_LOCK, 1, 30 * MINUTE_IN_SECONDS);

        try {
            $log = $this->import($log);
        } finally {
            delete_transient(Config::TRANSIENT_LOCK);
        }

        update_option(Config::OPTION_LAST_IMPORT, $log, false);

        foreach ($log['errors'] as $error) {
            error_log('[Viva Events] ' . $error);
        }

        return $log;
    }

    /**
     * The import itself.
     *
     * @param array $log
     * @return array
     */
    private function import(array $log): array
    {
        $categoryIds = Options::getCategoryIds();

        if (empty($categoryIds)) {
            $log['errors'][] = __('No CBIS categories are selected.', 'viva-events');
            return $log;
        }

        $products = $this->fetchAll(new Client(), $categoryIds);

        if (is_wp_error($products)) {
            $log['errors'][] = $products->get_error_message();
            return $log;
        }

        $log['total'] = count($products);
        $mapper       = new Mapper($categoryIds);
        $seenIds      = array();

        foreach ($products as $product) {
            $event = $mapper->map($product);

            if ($event === null) {
                continue;
            }

            // Only keep upcoming occasions: the archive sorts, filters and shows its date badge
            // from the first row (occasions_0_start). Done before hashing, so a passed occasion
            // changes the hash and the post is updated at the next import.
            $event['occasions'] = $this->upcomingOccasions($event['occasions']);

            // Skip events without upcoming dates (CBIS also drops passed occasions but keeps the
            // product until ExpiresAt). Not added to $seenIds, so an already imported post is set
            // to draft by unpublishMissing().
            if (empty($event['occasions'])) {
                $log['skipped']++;
                continue;
            }

            $seenIds[] = $event['cbis_id'];
            $result    = $this->saveEvent($event);

            if (is_wp_error($result)) {
                $log['errors'][] = sprintf('%s: %s', $event['title'], $result->get_error_message());
                continue;
            }

            $log[$result]++;
        }

        $log['unpublished'] += $this->unpublishMissing($seenIds);
        $log['unpublished'] += $this->unpublishPassed();
        $log['success']      = true;

        return $log;
    }

    /**
     * Fetch every page from CBIS.
     *
     * @param Client $client
     * @param int[]  $categoryIds
     * @return array|WP_Error All products
     */
    private function fetchAll(Client $client, array $categoryIds): array|WP_Error
    {
        $products = array();
        $page     = 0;

        do {
            $data = $client->searchProducts($page, $categoryIds);

            if (is_wp_error($data)) {
                return $data;
            }

            $products = array_merge($products, $data['Result']);
            $total    = (int) ($data['TotalResults'] ?? 0);
            $page++;
        } while (!empty($data['Result']) && count($products) < $total && $page < 100);

        return $products;
    }

    /**
     * Create or update a post from a mapped event.
     *
     * @param array $event Mapped event (see Mapper::map)
     * @return string|WP_Error "created", "updated" or "unchanged"
     */
    private function saveEvent(array $event): string|WP_Error
    {
        $postId = $this->findPostId($event['cbis_id']);
        $status = $this->isPassed($event) ? 'draft' : 'publish';
        $hash   = md5((string) wp_json_encode($event));

        if (
            $postId
            && get_post_meta($postId, Config::META_HASH, true) === $hash
            && get_post_status($postId) === $status
        ) {
            return 'unchanged';
        }

        $postData = array(
            'post_type'    => Config::POST_TYPE,
            'post_title'   => $event['title'],
            'post_content' => $event['content'],
            'post_excerpt' => $event['introduction'],
            'post_status'  => $status,
        );

        if ($postId) {
            $postData['ID'] = $postId;
        }

        $savedId = wp_insert_post($postData, true);

        if (is_wp_error($savedId)) {
            return $savedId;
        }

        $this->saveMeta($savedId, $event);
        $this->saveFields($savedId, $event);
        $this->saveTerms($savedId, $event['categories']);

        $image = Image::setFeaturedImage($savedId, $event['image_url']);
        if (is_wp_error($image)) {
            // The event is saved anyway – the image is retried on the next run since the hash is not stored.
            return $image;
        }

        update_post_meta($savedId, Config::META_HASH, $hash);

        return $postId ? 'updated' : 'created';
    }

    /**
     * Internal meta used for matching, sorting and unpublishing.
     *
     * @param int   $postId
     * @param array $event
     * @return void
     */
    private function saveMeta(int $postId, array $event): void
    {
        $now       = time();
        $occasions = $event['occasions'];
        $next      = null;

        foreach ($occasions as $occasion) {
            if ($occasion['end'] >= $now) {
                $next = $occasion['start'];
                break;
            }
        }

        $last = !empty($occasions) ? max(array_column($occasions, 'end')) : 0;
        $next = $next ?? (!empty($occasions) ? end($occasions)['start'] : 0);

        update_post_meta($postId, Config::META_CBIS_ID, $event['cbis_id']);
        update_post_meta($postId, Config::META_NEXT_OCCASION, $next);
        update_post_meta($postId, Config::META_LAST_OCCASION, $last);
        update_post_meta($postId, Config::META_EXPIRES_AT, (int) $event['expires_at']);
    }

    /**
     * ACF fields shown in admin and used by the view.
     *
     * @param int   $postId
     * @param array $event
     * @return void
     */
    private function saveFields(int $postId, array $event): void
    {
        if (!function_exists('update_field')) {
            return;
        }

        $fields = Config::EVENT_FIELDS;

        $occasions = array_map(fn($occasion) => array(
            'start' => wp_date('Y-m-d H:i:s', $occasion['start']),
            'end'   => wp_date('Y-m-d H:i:s', $occasion['end']),
        ), $event['occasions']);

        $accessibility = array_map(fn($feature) => array('feature' => $feature), $event['accessibility']);

        $values = array(
            'occasions'     => $occasions,
            'accessibility' => $accessibility,
        );

        foreach ($fields as $name => $key) {
            update_field($key, $values[$name] ?? ($event[$name] ?? ''), $postId);
        }

        /**
         * Runs after an event has been saved – use it to store extra mapped data.
         *
         * @param int   $postId
         * @param array $event
         */
        do_action('VivaEvents/Cron/Import/saved', $postId, $event);
    }

    /**
     * Create terms for the category paths (keeping the CBIS hierarchy) and attach them.
     *
     * @param int   $postId
     * @param array $paths See Mapper::getCategoryPaths
     * @return void
     */
    private function saveTerms(int $postId, array $paths): void
    {
        $termIds = array();

        foreach ($paths as $path) {
            $parent = 0;

            foreach ($path as $node) {
                $termId = $this->getOrCreateTerm($node['id'], $node['name'], $parent);

                if (!$termId) {
                    break;
                }

                $termIds[] = $termId;
                $parent    = $termId;
            }
        }

        wp_set_object_terms($postId, array_values(array_unique($termIds)), Config::TAXONOMY);
    }

    /**
     * Find a term by CBIS category id, or create it.
     *
     * @param int    $cbisId
     * @param string $name
     * @param int    $parent
     * @return int Term id, 0 on failure
     */
    private function getOrCreateTerm(int $cbisId, string $name, int $parent): int
    {
        if (isset($this->termCache[$cbisId])) {
            return $this->termCache[$cbisId];
        }

        $terms = get_terms(array(
            'taxonomy'   => Config::TAXONOMY,
            'hide_empty' => false,
            'number'     => 1,
            'fields'     => 'ids',
            'meta_key'   => Config::TERM_META_CBIS_ID,
            'meta_value' => $cbisId,
        ));

        if (!is_wp_error($terms) && !empty($terms)) {
            $termId = (int) $terms[0];
            $term   = get_term($termId, Config::TAXONOMY);

            if ($term && ($term->name !== $name || (int) $term->parent !== $parent)) {
                wp_update_term($termId, Config::TAXONOMY, array('name' => $name, 'parent' => $parent));
            }
        } else {
            $created = wp_insert_term($name, Config::TAXONOMY, array('parent' => $parent));

            if (is_wp_error($created)) {
                $existing = $created->get_error_data('term_exists');
                if (!$existing) {
                    return 0;
                }
                $termId = (int) $existing;
            } else {
                $termId = (int) $created['term_id'];
            }

            update_term_meta($termId, Config::TERM_META_CBIS_ID, $cbisId);
        }

        return $this->termCache[$cbisId] = $termId;
    }

    /**
     * Find an imported post by CBIS id (any status).
     *
     * @param string $cbisId
     * @return int Post id or 0
     */
    private function findPostId(string $cbisId): int
    {
        $ids = get_posts(array(
            'post_type'      => Config::POST_TYPE,
            'post_status'    => 'any',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => Config::META_CBIS_ID,
            'meta_value'     => $cbisId,
        ));

        return (int) ($ids[0] ?? 0);
    }

    /**
     * Occasions that have not ended yet (an ongoing occasion is kept).
     *
     * @param array $occasions See Mapper::getOccasions, sorted by start
     * @return array
     */
    private function upcomingOccasions(array $occasions): array
    {
        $now = time();

        return array_values(array_filter($occasions, fn($occasion) => $occasion['end'] >= $now));
    }

    /**
     * Whether all occasions have ended or the product has expired.
     *
     * @param array $event
     * @return bool
     */
    private function isPassed(array $event): bool
    {
        $now = time();

        if (!empty($event['expires_at']) && $event['expires_at'] < $now) {
            return true;
        }

        if (empty($event['occasions'])) {
            return false;
        }

        return max(array_column($event['occasions'], 'end')) < $now;
    }

    /**
     * Set imported events that are no longer in the CBIS feed to draft.
     *
     * @param string[] $seenIds CBIS ids present in this import
     * @return int Number of unpublished posts
     */
    private function unpublishMissing(array $seenIds): int
    {
        $count = 0;
        $ids   = get_posts(array(
            'post_type'      => Config::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => Config::META_CBIS_ID,
        ));

        foreach ($ids as $postId) {
            if (!in_array(get_post_meta($postId, Config::META_CBIS_ID, true), $seenIds, true)) {
                $count += $this->setDraft($postId);
            }
        }

        return $count;
    }

    /**
     * Set published imported events whose last occasion or expiry date has passed to draft.
     *
     * @return int Number of unpublished posts
     */
    private function unpublishPassed(): int
    {
        $count = 0;
        $now   = time();
        $ids   = get_posts(array(
            'post_type'      => Config::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => array(
                'relation' => 'OR',
                array(
                    'key'     => Config::META_LAST_OCCASION,
                    'value'   => array(1, $now),
                    'compare' => 'BETWEEN',
                    'type'    => 'NUMERIC',
                ),
                array(
                    'key'     => Config::META_EXPIRES_AT,
                    'value'   => array(1, $now),
                    'compare' => 'BETWEEN',
                    'type'    => 'NUMERIC',
                ),
            ),
        ));

        foreach ($ids as $postId) {
            $count += $this->setDraft($postId);
        }

        return $count;
    }

    /**
     * @param int $postId
     * @return int 1 if updated
     */
    private function setDraft(int $postId): int
    {
        $result = wp_update_post(array('ID' => $postId, 'post_status' => 'draft'), true);

        return is_wp_error($result) ? 0 : 1;
    }
}
