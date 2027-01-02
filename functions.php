<?php
/**
 * Theme Card — theme CMS (headless), không phụ thuộc Flatsome.
 * WordPress chỉ quản lý dữ liệu; giao diện do app Next.js hiển thị.
 */
if (!defined('ABSPATH')) exit;

require_once get_stylesheet_directory() . '/includes/setup.php';
require_once get_stylesheet_directory() . '/includes/create_posttype.php';
require_once get_stylesheet_directory() . '/includes/headless_api.php';
require_once get_stylesheet_directory() . '/includes/frontend.php';
require_once get_stylesheet_directory() . '/includes/media_folders.php';

if (is_admin()) {
  require_once get_stylesheet_directory() . '/includes/admin.php';
  require_once get_stylesheet_directory() . '/includes/qr.php';
  // require_once get_stylesheet_directory() . '/includes/migrations.php';
}
