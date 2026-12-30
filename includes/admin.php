<?php
/** Tuỳ chỉnh wp-admin */
if (!defined('ABSPATH')) exit;

/* ---------- Settings → General → Domain Next.js ---------- */
add_action('admin_init', function () {
  register_setting('general', 'card_frontend_url', array(
    'type' => 'string',
    'sanitize_callback' => function ($value) {
      return untrailingslashit(esc_url_raw(trim((string) $value), array('http', 'https')));
    },
    'default' => '',
  ));

  add_settings_field('card_frontend_url', 'Domain Next.js', function () {
    $locked = defined('CARD_FRONTEND_URL');
    printf(
      '<input type="url" class="regular-text" id="card_frontend_url" name="card_frontend_url" value="%s" placeholder="https://..." %s>',
      esc_attr($locked ? CARD_FRONTEND_URL : get_option('card_frontend_url', '')),
      $locked ? 'disabled' : ''
    );
    echo '<p class="description">';
    echo $locked
      ? 'Đang lấy từ <code>CARD_FRONTEND_URL</code> trong wp-config.php.'
      : 'Người xem và link QR vào domain WordPress sẽ được chuyển sang domain này.';
    echo '</p>';
  }, 'general', 'default', array('label_for' => 'card_frontend_url'));
});

add_action('admin_notices', function () {
  if (card_frontend_url() || !current_user_can('manage_options')) return;
  printf(
    '<div class="notice notice-error"><p><strong>Theme Card:</strong> chưa có domain Next.js hợp lệ (phải khác domain WordPress) nên link thiệp và mã QR chưa mở được. <a href="%s">Cài đặt</a></p></div>',
    esc_url(admin_url('options-general.php#card_frontend_url'))
  );
});

/* ---------- CSS / JS màn sửa thiệp ---------- */
add_action('admin_enqueue_scripts', function () {
  $screen = get_current_screen();
  if (!$screen || !card_is_type($screen->post_type)) return;

  $version = wp_get_theme()->get('Version');
  wp_enqueue_style('card-admin', get_stylesheet_directory_uri() . '/adminwp.css', array(), $version);
  wp_enqueue_script('card-theme-toggle', get_stylesheet_directory_uri() . '/adminwp-js.js', array('jquery'), $version, true);
  wp_localize_script('card-theme-toggle', 'cardAdmin', array(
    'themeTaxonomy' => card_theme_taxonomy($screen->post_type),
  ));

  if ($screen->base === 'post') {
    wp_enqueue_script('qr-code-styling', get_stylesheet_directory_uri() . '/js/qr-code-styling.js', array(), $version);
  }
});

/* ---------- Ô "ID Card" ---------- */
add_action('add_meta_boxes', function () {
  add_meta_box('post_id_meta_box', 'ID Card', function ($post) {
    echo '<p><strong>ID:</strong> ' . (int) $post->ID . '</p>';
  }, array_keys(card_types()), 'normal', 'default');
});

/* ---------- Cột "URL Path" trong danh sách bài / trang ---------- */
function card_slug_column($columns)
{
  $columns['wpasc-slug'] = 'URL Path';
  return $columns;
}

function card_slug_column_data($column, $post_id)
{
  if ($column !== 'wpasc-slug') return;

  if (in_array(get_post_status($post_id), array('draft', 'pending', 'future'), true)) {
    // bài chưa đăng: WP chưa có slug chính thức, lấy đường dẫn dự kiến
    list($link, $slug) = get_sample_permalink($post_id);
    $link = str_replace(array('%pagename%', '%postname%', '%' . get_post_type($post_id) . '%'), $slug, $link);
    printf('<span style="color:#999">%s</span>', esc_html(urldecode((string) wp_parse_url($link, PHP_URL_PATH))));
    return;
  }
  echo esc_html(urldecode((string) wp_parse_url(get_permalink($post_id), PHP_URL_PATH)));
}
add_filter('manage_posts_columns', 'card_slug_column');
add_filter('manage_pages_columns', 'card_slug_column');
add_action('manage_posts_custom_column', 'card_slug_column_data', 10, 2);
add_action('manage_pages_custom_column', 'card_slug_column_data', 10, 2);
