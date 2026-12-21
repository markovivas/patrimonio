<?php
/**
 * Plugin Name: Patrimônio - Transferências
 * Description: Sistema de solicitação e aprovação de transferências de patrimônio. [patrimonio_form]
 * Version: 2.0.0
 * Author: Marco Antonio Vivas
 * Text Domain: patrimonio
 */

defined('ABSPATH') || exit;

define('PATRIMONIO_VERSION', '1.0.0');
define('PATRIMONIO_FILE', __FILE__);
define('PATRIMONIO_PATH', plugin_dir_path(__FILE__));
define('PATRIMONIO_URL', plugin_dir_url(__FILE__));

require_once PATRIMONIO_PATH . 'includes/locations.php';
require_once PATRIMONIO_PATH . 'includes/class-patrimonio-plugin.php';

register_activation_hook(__FILE__, array('Patrimonio_Plugin', 'activate'));
register_deactivation_hook(__FILE__, array('Patrimonio_Plugin', 'deactivate'));

function patrimonio_plugin() {
    static $instance = null;
    if (null === $instance) {
        $instance = new Patrimonio_Plugin();
    }
    return $instance;
}

patrimonio_plugin()->init();
