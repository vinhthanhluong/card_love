<?php
/**
 * Nối WordPress với app Next.js: người xem vào domain WP được chuyển sang domain Next.js.
 * Domain Next.js khai báo ở Settings → General → "Domain Next.js",
 * hoặc trong wp-config.php: define('CARD_FRONTEND_URL', 'https://...');
 */
if (!defined('ABSPATH')) exit;

/** Domain Next.js, không có "/" cuối. '' nếu chưa cài đặt hoặc trùng domain WP (tránh chuyển hướng lặp) */
function card_frontend_url()
{
  $url = defined('CARD_FRONTEND_URL') ? CARD_FRONTEND_URL : get_option('card_frontend_url', '');
  $url = untrailingslashit(trim((string) $url));
  $host = wp_parse_url($url, PHP_URL_HOST);
  if (!$host) return '';

  $origin = function ($value) {
    $port = wp_parse_url($value, PHP_URL_PORT);
    return strtolower((string) wp_parse_url($value, PHP_URL_HOST)) . ($port ? ':' . $port : '');
  };
  return $origin($url) === $origin(home_url()) ? '' : $url;
}

/** URL thiệp trên Next.js: <domain>/<type>/<slug> ('' nếu chưa cài đặt domain) */
function card_frontend_card_url(WP_Post $post)
{
  $base = card_frontend_url();
  return $base ? $base . '/' . $post->post_type . '/' . $post->post_name : '';
}

// Link "Xem" trong admin và `link` trong API trỏ thẳng sang Next.js (bài nháp giữ link WP)
add_filter('post_type_link', function ($link, $post, $leavename) {
  $base = card_frontend_url();
  if (!$base || !card_is_type($post->post_type) || $post->post_status !== 'publish') return $link;
  $slug = $leavename ? '%' . $post->post_type . '%' : $post->post_name;
  return $base . '/' . $post->post_type . '/' . $slug;
}, 10, 3);

// Link QR đã in: <domain WP>/c/<id>
add_action('init', function () {
  add_rewrite_rule('^c/([0-9]+)/?$', 'index.php?card_qr=$matches[1]', 'top');
});
add_filter('query_vars', function ($vars) {
  $vars[] = 'card_qr';
  return $vars;
});

// Dùng 302 để trình duyệt không nhớ vĩnh viễn khi đổi domain. Priority 0: chạy trước redirect_canonical của WP.
add_action('template_redirect', function () {
  $base = card_frontend_url();
  if (!$base || is_robots() || is_favicon() || is_preview()) return;

  $target = $base . '/';
  $path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
  $qr_id = (int) get_query_var('card_qr');

  if ($qr_id) {
    $post = get_post($qr_id);
    $is_card = $post && card_is_type($post->post_type) && $post->post_status === 'publish';
    $target = $is_card ? card_frontend_card_url($post) : $base . '/c/' . $qr_id;
  } elseif (is_singular(array_keys(card_types()))) {
    $post = get_queried_object();
    if ($post->post_status !== 'publish') return;
    $target = card_frontend_card_url($post);
  } elseif (preg_match('#(?:^|/)couple_card/([^/]+)$#', $path, $m)) {
    $target = $base . '/love/' . $m[1]; // link cũ
  }

  nocache_headers();
  wp_redirect($target, 302, 'Theme Card');
  exit;
}, 0);

// Domain WP chỉ là CMS: không cho Google index
add_filter('wp_robots', 'wp_robots_no_robots');
