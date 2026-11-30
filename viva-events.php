<?php

/**
 * Plugin Name:       Viva Events
 * Description:       Imports events from CBIS (Citybreak) into the post type viva_event and renders them with Municipio Blade views.
 * Version:           1.0.0
 * Author:            Magnus Andersson
 * Author URI:        https://vivamedia.se
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       viva-events
 * Domain Path:       /languages
 * Requires PHP:      8.1
 */

// Protect against direct file access
if (!defined('WPINC')) {
    die;
}

define('VIVA_EVENTS_FILE', __FILE__);
define('VIVA_EVENTS_PATH', plugin_dir_path(__FILE__));
define('VIVA_EVENTS_URL', plugins_url('', __FILE__));
define('VIVA_EVENTS_VIEW_PATH', VIVA_EVENTS_PATH . 'views');

load_plugin_textdomain('viva-events', false, plugin_basename(dirname(__FILE__)) . '/languages');

// Composer autoload if available, otherwise a minimal PSR-4 fallback (VivaEvents\ => source/php/)
if (file_exists(VIVA_EVENTS_PATH . 'vendor/autoload.php')) {
    require_once VIVA_EVENTS_PATH . 'vendor/autoload.php';
} else {
    spl_autoload_register(function (string $class) {
        $prefix = 'VivaEvents\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }
        $file = VIVA_EVENTS_PATH . 'source/php/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    });
}

require_once VIVA_EVENTS_PATH . 'Public.php';

// Activation / deactivation: schedule/clear the nightly import and flush rewrite rules
register_activation_hook(__FILE__, array(\VivaEvents\App::class, 'activate'));
register_deactivation_hook(__FILE__, array(\VivaEvents\App::class, 'deactivate'));

// Start application
new VivaEvents\App();

// ACF field groups (php files are loaded, json files are kept in sync on save in wp-admin)
add_action('plugins_loaded', function () {
    if (class_exists('\AcfExportManager\AcfExportManager')) {
        $acfExportManager = new \AcfExportManager\AcfExportManager();
        $acfExportManager->setTextdomain('viva-events');
        $acfExportManager->setExportFolder(VIVA_EVENTS_PATH . 'source/php/AcfFields/');
        $acfExportManager->autoExport(array(
            'event'    => 'group_viva_event',
            'settings' => 'group_viva_events_settings',
        ));
        $acfExportManager->import();
        return;
    }

    foreach (glob(VIVA_EVENTS_PATH . 'source/php/AcfFields/php/*.php') as $file) {
        require_once $file;
    }
});
