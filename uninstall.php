<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('restauration_beelong_api_url');
delete_option('restauration_beelong_restaurants');
