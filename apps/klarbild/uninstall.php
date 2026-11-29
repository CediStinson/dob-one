<?php
/**
 * Removes the plugin options on uninstall. The AI status per image (post meta) is kept on purpose:
 * it documents which images were marked, and deleting the plugin must not erase that.
 * The log table (wp_klarbild_log) is kept for the same reason.
 *
 * @package Klarbild
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('klarbild_settings');
delete_option('klarbild_db_version');
