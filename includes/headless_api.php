<?php
/*======================/ Headless API cho Next.js - Start /=============================*/
/**
 * Endpoint (type = 1 key trong card_types(): love, sau này school, baby, personal...):
 *   GET /wp-json/card/v1/<type>/<slug>  -> dữ liệu 1 thiệp theo slug
 *   GET /wp-json/card/v1/id/<id>        -> { id, type, slug } theo ID (link QR /c/<id>)
 *
 * Alias cũ (cho bản Next.js trước khi đổi sang love, có thể xoá khi đã deploy bản mới):
 *   GET /wp-json/card/v1/couple/<slug>, /wp-json/card/v1/couple-id/<id>
 */

function card_headless_first_term_slug($post_id, $taxonomy)
{
  $terms = wp_get_post_terms($post_id, $taxonomy);
  if (!empty($terms) && !is_wp_error($terms)) {
    return $terms[0]->slug;
  }
  return '';
}

/** Nhãn hiển thị của lựa chọn zodiac trong group ACF (male / female) */
function card_headless_zodiac_label($post_id, $group_name)
{
  $group = get_field($group_name, $post_id);
  $field = get_field_object($group_name, $post_id);
  $value = is_array($group) ? ($group['zodiac'] ?? '') : '';

  if ($value && !empty($field['sub_fields'])) {
    foreach ($field['sub_fields'] as $sub_field) {
      if ($sub_field['name'] === 'zodiac') {
        return $sub_field['choices'][$value] ?? '';
      }
    }
  }
  return '';
}

function card_headless_build_response(WP_Post $post)
{
  $id = $post->ID;
  $type = $post->post_type;
  $fields = function_exists('get_fields') ? get_fields($id) : array();
  $theme = card_headless_first_term_slug($id, card_theme_taxonomy($type));

  $data = array(
    'id' => $id,
    'type' => $type,
    'slug' => $post->post_name,
    'title' => html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8'),
    'link' => get_permalink($id),
    'site_icon' => get_site_icon_url(32),
    'theme' => $theme,
    'terms' => array('cate' => $theme), // tương thích bản Next.js cũ
    'acf' => $fields ? $fields : new stdClass(),
  );

  // Riêng thiệp love: nhãn cung hoàng đạo của 2 người
  if ($type === 'love') {
    $data['zodiac_labels'] = array(
      'male' => card_headless_zodiac_label($id, 'love_male'),
      'female' => card_headless_zodiac_label($id, 'love_female'),
    );
  }
  return $data;
}

function card_headless_get($type, $slug)
{
  if (!card_is_type($type)) {
    return new WP_Error('not_found', 'Card type not found', array('status' => 404));
  }
  $post = get_page_by_path(sanitize_title(urldecode($slug)), OBJECT, $type);
  if (!$post || $post->post_status !== 'publish') {
    return new WP_Error('not_found', 'Card not found', array('status' => 404));
  }
  return rest_ensure_response(card_headless_build_response($post));
}

function card_headless_get_by_id($id)
{
  $post = get_post((int) $id);
  if (!$post || !card_is_type($post->post_type) || $post->post_status !== 'publish') {
    return new WP_Error('not_found', 'Card not found', array('status' => 404));
  }
  return rest_ensure_response(array('id' => $post->ID, 'type' => $post->post_type, 'slug' => $post->post_name));
}

add_action('rest_api_init', function () {
  register_rest_route('card/v1', '/id/(?P<id>\d+)', array(
    'methods' => 'GET',
    'permission_callback' => '__return_true',
    'callback' => function (WP_REST_Request $request) {
      return card_headless_get_by_id($request['id']);
    },
  ));

  // alias cũ (khai báo TRƯỚC route chung /<type>/<slug> vì WP lấy route khớp đầu tiên)
  register_rest_route('card/v1', '/couple-id/(?P<id>\d+)', array(
    'methods' => 'GET',
    'permission_callback' => '__return_true',
    'callback' => function (WP_REST_Request $request) {
      return card_headless_get_by_id($request['id']);
    },
  ));

  register_rest_route('card/v1', '/(?P<type>[a-z0-9_-]+)/(?P<slug>[^/]+)', array(
    'methods' => 'GET',
    'permission_callback' => '__return_true',
    'callback' => function (WP_REST_Request $request) {
      $type = $request['type'] === 'couple' ? 'love' : $request['type']; // alias cũ
      return card_headless_get($type, $request['slug']);
    },
  ));

});
/*======================/ Headless API cho Next.js - End /=============================*/
