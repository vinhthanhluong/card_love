<?php
/** Khai báo cơ bản của theme (trước đây do Flatsome làm) */
if (!defined('ABSPATH')) exit;

add_action('after_setup_theme', function () {
  add_theme_support('title-tag');
  add_theme_support('post-thumbnails');
});

/**
 * Theme này từng là child của Flatsome: WP lưu theme cha trong option `template`,
 * sửa style.css không làm option đó đổi theo → tự trỏ về chính theme này.
 */
add_action('init', function () {
  $stylesheet = get_option('stylesheet');
  if ($stylesheet === basename(get_stylesheet_directory()) && get_option('template') !== $stylesheet) {
    update_option('template', $stylesheet);
  }
});

// Nạp lại rewrite rules 1 lần khi đổi version (chạy sau khi post type và link QR đã khai báo)
add_action('init', function () {
  $version = '4.0';
  if (get_option('card_rewrite_version') === $version) return;
  flush_rewrite_rules();
  update_option('card_rewrite_version', $version);
}, 99);

// Cho phép upload SVG, chỉ dành cho admin (file SVG có thể chứa script)
add_filter('upload_mimes', function ($mimes) {
  if (current_user_can('manage_options')) $mimes['svg'] = 'image/svg+xml';
  return $mimes;
});

// Options Page
// add_action('acf/init', function () {
//   if (!function_exists('acf_add_options_page')) return;
//   acf_add_options_page(array(
//     'page_title' => 'Contact Button',
//     'menu_title' => 'Contact Button',
//     'menu_slug' => 'contact-button-settings',
//     'capability' => 'edit_posts',
//     'icon_url' => 'dashicons-phone',
//     'redirect' => false,
//   ));
// });
