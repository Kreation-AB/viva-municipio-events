<?php

namespace VivaEvents\Entity;

/**
 * Class PostType
 *
 * Generic wrapper for registering a custom post type with admin list columns.
 *
 * @package VivaEvents\Entity
 */
class PostType
{
    public $namePlural;
    public $nameSingular;
    public $slug;
    public $args;

    public $tableColumns = array();
    public $tableSortableColumns = array();
    public $tableColumnsContentCallback = array();

    /**
     * Registers a custom post type
     *
     * @param string $namePlural   Plural name of the post type
     * @param string $nameSingular Singular name of the post type
     * @param string $slug         The slug (id) of the post type
     * @param array  $args         Array of argument passed to the posttype
     */
    public function __construct($namePlural, $nameSingular, $slug, $args = array())
    {
        $this->namePlural   = $namePlural;
        $this->nameSingular = $nameSingular;
        $this->slug         = $slug;
        $this->args         = $args;

        add_action('init', array($this, 'registerPostType'));

        add_filter('manage_edit-' . $this->slug . '_columns', array($this, 'tableColumns'));
        add_filter('manage_edit-' . $this->slug . '_sortable_columns', array($this, 'tableSortableColumns'));
        add_action('manage_' . $this->slug . '_posts_custom_column', array($this, 'tableColumnsContent'), 10, 2);
    }

    /**
     * Register the actual post type
     *
     * @return string Registered post type slug
     */
    public function registerPostType(): string
    {
        $labels = array(
            'name'               => $this->namePlural,
            'singular_name'      => $this->nameSingular,
            'add_new'            => sprintf(__('Add new %s', 'viva-events'), $this->nameSingular),
            'add_new_item'       => sprintf(__('Add new %s', 'viva-events'), $this->nameSingular),
            'edit_item'          => sprintf(__('Edit %s', 'viva-events'), $this->nameSingular),
            'new_item'           => sprintf(__('New %s', 'viva-events'), $this->nameSingular),
            'view_item'          => sprintf(__('View %s', 'viva-events'), $this->nameSingular),
            'search_items'       => sprintf(__('Search %s', 'viva-events'), $this->namePlural),
            'not_found'          => sprintf(__('No %s found', 'viva-events'), $this->namePlural),
            'not_found_in_trash' => sprintf(__('No %s found in trash', 'viva-events'), $this->namePlural),
            'menu_name'          => $this->namePlural,
        );

        $this->args['labels'] = $labels;

        register_post_type($this->slug, $this->args);

        return $this->slug;
    }

    /**
     * Adds a column to the admin list table
     *
     * @param string         $key             Column key
     * @param string         $title           Column title
     * @param boolean        $sortable        Sortable or not
     * @param callable|false $contentCallback Callback for column content (params: $columnKey, $postId)
     *
     * @return boolean
     */
    public function addTableColumn($key, $title, $sortable = false, $contentCallback = false): bool
    {
        $this->tableColumns[$key] = $title;

        if ($sortable === true) {
            $this->tableSortableColumns[$key] = $key;
        }

        if ($contentCallback !== false) {
            $this->tableColumnsContentCallback[$key] = $contentCallback;
        }

        return true;
    }

    /**
     * Set up table columns
     *
     * @param array $columns Default columns
     * @return array New columns
     */
    public function tableColumns($columns): array
    {
        if (!empty($this->tableColumns)) {
            $columns = array_merge(
                array_splice($columns, 0, 2),
                $this->tableColumns,
                $columns
            );
        }

        return $columns;
    }

    /**
     * Setup sortable columns
     *
     * @param array $columns Default sortable columns
     * @return array New sortable columns
     */
    public function tableSortableColumns($columns): array
    {
        return array_merge($columns, $this->tableSortableColumns);
    }

    /**
     * Set table column content with callback functions
     *
     * @param string  $column Key of the column
     * @param integer $postId Post id of the current row in table
     * @return void
     */
    public function tableColumnsContent($column, $postId)
    {
        if (!isset($this->tableColumnsContentCallback[$column])) {
            return;
        }

        call_user_func_array($this->tableColumnsContentCallback[$column], array($column, $postId));
    }
}
