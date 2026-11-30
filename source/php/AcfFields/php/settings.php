<?php

if (function_exists('acf_add_local_field_group')) {
    acf_add_local_field_group(array(
    'key' => 'group_viva_events_settings',
    'title' => __('CBIS import', 'viva-events'),
    'fields' => array(
        0 => array(
            'key' => 'field_viva_events_api_url',
            'label' => __('API url', 'viva-events'),
            'name' => 'viva_events_api_url',
            'type' => 'url',
            'instructions' => __('Url for the CBIS product search. Leave empty to use the default.', 'viva-events'),
            'placeholder' => 'https://cbis-rest-api.citybreak.com/v1/api/product/',
        ),
        1 => array(
            'key' => 'field_viva_events_api_key',
            'label' => __('API key', 'viva-events'),
            'name' => 'viva_events_api_key',
            'type' => 'password',
            'instructions' => __('Sent as the ApiKey header. Can also be set with the constant VIVA_EVENTS_API_KEY in wp-config.php.', 'viva-events'),
        ),
        2 => array(
            'key' => 'field_viva_events_categories',
            'label' => __('Categories', 'viva-events'),
            'name' => 'viva_events_categories',
            'type' => 'checkbox',
            'instructions' => __('Events in the selected CBIS categories are imported. Sub categories below a selected category become event categories in WordPress.', 'viva-events'),
            'choices' => array(),
            'layout' => 'vertical',
            'return_format' => 'value',
            'allow_custom' => 0,
            'toggle' => 0,
        ),
        3 => array(
            'key' => 'field_viva_events_categories_manual',
            'label' => __('Additional category ids', 'viva-events'),
            'name' => 'viva_events_categories_manual',
            'type' => 'text',
            'instructions' => __('Optional. Comma separated CBIS category ids, e.g. 20491.', 'viva-events'),
        ),
        4 => array(
            'key' => 'field_viva_events_status',
            'label' => __('Import', 'viva-events'),
            'name' => '',
            'type' => 'message',
            'message' => '',
            'new_lines' => '',
            'esc_html' => 0,
        ),
    ),
    'location' => array(
        0 => array(
            0 => array(
                'param' => 'options_page',
                'operator' => '==',
                'value' => 'viva-events-settings',
            ),
        ),
    ),
    'menu_order' => 0,
    'position' => 'normal',
    'style' => 'default',
    'label_placement' => 'top',
    'instruction_placement' => 'label',
    'hide_on_screen' => '',
    'active' => true,
    'description' => '',
));
}
