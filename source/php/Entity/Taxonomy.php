<?php

namespace VivaEvents\Entity;

/**
 * Class Taxonomy
 *
 * Generic wrapper for registering a taxonomy.
 *
 * @package VivaEvents\Entity
 */
class Taxonomy
{
    public $namePlural;
    public $nameSingular;
    public $slug;
    public $args;
    public $postTypes;

    /**
     * Taxonomy constructor.
     *
     * @param string       $namePlural   Plural name
     * @param string       $nameSingular Singular name
     * @param string       $slug         Taxonomy slug (id)
     * @param string|array $postTypes    Post type(s) to attach to
     * @param array        $args         register_taxonomy arguments
     */
    public function __construct($namePlural, $nameSingular, $slug, $postTypes, $args = array())
    {
        $this->namePlural   = $namePlural;
        $this->nameSingular = $nameSingular;
        $this->slug         = $slug;
        $this->args         = $args;
        $this->postTypes    = $postTypes;

        add_action('init', array($this, 'registerTaxonomy'), 10, 0);
    }

    /**
     * Register the taxonomy
     *
     * @return string Registered taxonomy slug
     */
    public function registerTaxonomy(): string
    {
        $labels = array(
            'name'              => $this->namePlural,
            'singular_name'     => $this->nameSingular,
            'search_items'      => sprintf(__('Search %s', 'viva-events'), $this->namePlural),
            'all_items'         => sprintf(__('All %s', 'viva-events'), $this->namePlural),
            'parent_item'       => sprintf(__('Parent %s', 'viva-events'), $this->nameSingular),
            'parent_item_colon' => sprintf(__('Parent %s', 'viva-events'), $this->nameSingular) . ':',
            'edit_item'         => sprintf(__('Edit %s', 'viva-events'), $this->nameSingular),
            'update_item'       => sprintf(__('Update %s', 'viva-events'), $this->nameSingular),
            'add_new_item'      => sprintf(__('Add new %s', 'viva-events'), $this->nameSingular),
            'new_item_name'     => sprintf(__('New %s name', 'viva-events'), $this->nameSingular),
            'menu_name'         => $this->namePlural,
        );

        $this->args['labels'] = $labels;

        register_taxonomy($this->slug, $this->postTypes, $this->args);

        return $this->slug;
    }
}
