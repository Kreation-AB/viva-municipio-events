<?php

namespace VivaEvents\Helper;

use VivaEvents\Config;
use WP_Error;

/**
 * Class Image
 *
 * Downloads CBIS images into the media library and sets them as featured image.
 * CBIS image urls (image.aspx?ImageId=…) lack a file extension, so the file type
 * is detected from the downloaded file instead of the url.
 *
 * @package VivaEvents\Helper
 */
class Image
{
    private const EXTENSIONS = array(
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    );

    /**
     * Set featured image from url. Does nothing if the same url is already the featured image.
     *
     * @param int    $postId   Post id
     * @param string $imageUrl Image url, empty removes an imported featured image
     * @return true|WP_Error
     */
    public static function setFeaturedImage(int $postId, string $imageUrl): bool|WP_Error
    {
        $currentId = (int) get_post_thumbnail_id($postId);
        $currentUrl = $currentId ? (string) get_post_meta($currentId, Config::META_IMAGE_SOURCE_URL, true) : '';

        if ($imageUrl === '') {
            if ($currentUrl !== '') {
                delete_post_thumbnail($postId);
                self::deleteImportedAttachment($currentId, $postId);
            }
            return true;
        }

        if ($currentUrl === $imageUrl) {
            return true;
        }

        $attachmentId = self::findAttachmentBySourceUrl($imageUrl) ?: self::download($postId, $imageUrl);

        if (is_wp_error($attachmentId)) {
            return $attachmentId;
        }

        set_post_thumbnail($postId, $attachmentId);

        if ($currentUrl !== '') {
            self::deleteImportedAttachment($currentId, $postId);
        }

        return true;
    }

    /**
     * Download an image and attach it to the post.
     *
     * @param int    $postId
     * @param string $imageUrl
     * @return int|WP_Error Attachment id
     */
    private static function download(int $postId, string $imageUrl): int|WP_Error
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $tmpFile = download_url($imageUrl, 30);

        if (is_wp_error($tmpFile)) {
            return $tmpFile;
        }

        $mime = wp_get_image_mime($tmpFile);

        if (!$mime || !isset(self::EXTENSIONS[$mime])) {
            wp_delete_file($tmpFile);
            return new WP_Error('viva_events_invalid_image', sprintf(__('Unsupported image type: %s', 'viva-events'), $imageUrl));
        }

        parse_str((string) wp_parse_url($imageUrl, PHP_URL_QUERY), $query);
        $name = !empty($query['ImageId']) ? 'cbis-' . sanitize_file_name($query['ImageId']) : 'cbis-' . md5($imageUrl);

        $file = array(
            'name'     => $name . '.' . self::EXTENSIONS[$mime],
            'tmp_name' => $tmpFile,
        );

        $attachmentId = media_handle_sideload($file, $postId, get_the_title($postId));

        if (is_wp_error($attachmentId)) {
            wp_delete_file($tmpFile);
            return $attachmentId;
        }

        update_post_meta($attachmentId, Config::META_IMAGE_SOURCE_URL, $imageUrl);
        update_post_meta($attachmentId, '_wp_attachment_image_alt', get_the_title($postId));

        return (int) $attachmentId;
    }

    /**
     * Find an already imported attachment with the same source url.
     *
     * @param string $imageUrl
     * @return int Attachment id or 0
     */
    private static function findAttachmentBySourceUrl(string $imageUrl): int
    {
        $ids = get_posts(array(
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => Config::META_IMAGE_SOURCE_URL,
            'meta_value'     => $imageUrl,
        ));

        return (int) ($ids[0] ?? 0);
    }

    /**
     * Delete an attachment created by the import, unless another post still uses it.
     *
     * @param int $attachmentId
     * @param int $postId Post the image was removed from
     * @return void
     */
    private static function deleteImportedAttachment(int $attachmentId, int $postId): void
    {
        if (!$attachmentId || !get_post_meta($attachmentId, Config::META_IMAGE_SOURCE_URL, true)) {
            return;
        }

        $usedBy = get_posts(array(
            'post_type'      => 'any',
            'post_status'    => 'any',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'post__not_in'   => array($postId),
            'meta_key'       => '_thumbnail_id',
            'meta_value'     => $attachmentId,
        ));

        if (empty($usedBy)) {
            wp_delete_attachment($attachmentId, true);
        }
    }
}
