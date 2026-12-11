<?php
/**
 * Plugin Name: Restauration Beelong
 * Description: Shortcode to display menus of restaurants, with Beelong's API.
 * Version: 1.0.0
 * Author: Antoine Fabre
 * License: Copyright (c) 2026 Ecole Polytechnique Federale de Lausanne, Switzerland
 */

namespace RestaurationBeelong;

defined('ABSPATH') || exit;

const VERSION      = '1.0.0';
const CACHE_PREFIX = 'restauration_beelong_';
const CACHE_TTL    = 600;
const HTTP_TIMEOUT = 10;

define('RESTAURATION_BEELONG_DIR', plugin_dir_path(__FILE__));
define('RESTAURATION_BEELONG_URL', plugin_dir_url(__FILE__));

require_once __DIR__ . '/includes/Config.php';
require_once __DIR__ . '/includes/I18n.php';
require_once __DIR__ . '/includes/Normalizer.php';
require_once __DIR__ . '/includes/Client.php';
require_once __DIR__ . '/includes/Shortcode.php';

Shortcode::register();

if (is_admin()) {
    require_once __DIR__ . '/includes/Admin.php';
    Admin::register();
}
