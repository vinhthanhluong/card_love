<?php
/**
 * Các bước chuyển dữ liệu chạy 1 lần khi admin mở wp-admin (đánh dấu bằng option, chạy rồi thì bỏ qua).
 * Có thể xoá file này sau khi server đã có đủ 3 option:
 * card_theme_album_migrated, card_acf_renamed, card_love_migrated.
 */
if (!defined('ABSPATH')) exit;

// Dọn database 1 lần: xoá hẳn dữ liệu của các taxonomy đã bỏ (term + liên kết với bài)
add_action('admin_init', function () {
  global $wpdb;
  $version = '2026-12-23c';
  if (get_option('card_theme_album_migrated') === $version || !current_user_can('manage_options')) return;

  $taxonomies = ['couple_background_album', 'couple_albums_theme1', 'couple_albums_theme2'];
  $placeholders = implode(',', array_fill(0, count($taxonomies), '%s'));
  $tt_ids = $wpdb->get_col($wpdb->prepare(
    "SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE taxonomy IN ($placeholders)",
    $taxonomies
  ));
  if ($tt_ids) {
    $in = implode(',', array_map('intval', $tt_ids));
    $term_ids = array_map('intval', $wpdb->get_col("SELECT term_id FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id IN ($in)"));
    $wpdb->query("DELETE FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN ($in)");
    $wpdb->query("DELETE FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id IN ($in)");
    foreach ($term_ids as $term_id) {
      // chỉ xoá term nếu không còn thuộc taxonomy nào khác
      if (!$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->term_taxonomy} WHERE term_id = %d", $term_id))) {
        $wpdb->delete($wpdb->termmeta, ['term_id' => $term_id]);
        $wpdb->delete($wpdb->terms, ['term_id' => $term_id]);
      }
    }
    clean_term_cache($term_ids);
    wp_cache_flush();
  }

  update_option('card_theme_album_migrated', $version, false);
});

/** Field key của field ACF theo tên (null nếu chưa tạo field) */
function card_acf_field_key($name)
{
  global $wpdb;
  return $wpdb->get_var($wpdb->prepare(
    "SELECT post_name FROM {$wpdb->posts} WHERE post_type = 'acf-field' AND post_excerpt = %s AND post_status = 'publish' LIMIT 1",
    $name
  ));
}

/**
 * MIGRATION 1 lần: đổi tên / tách field ACF (đã đổi trong ACF → Field Groups).
 * ACF chỉ đổi tên field, dữ liệu cũ vẫn nằm trong postmeta dưới tên cũ → chép sang tên mới rồi xoá tên cũ.
 * - 'to' nhiều tên (tách field): mỗi field mới nhận 1 bản sao dữ liệu.
 * - 'sub' => true (repeater / group): kéo theo các khoá con (memory_rt_0_title → <tên mới>_0_title...).
 * Thiệp nào đã có dữ liệu ở tên mới (nhập lại sau khi đổi) thì giữ nguyên, không ghi đè.
 * Field mới chưa tạo trong ACF → bỏ qua field đó, lần mở wp-admin sau chạy lại.
 * Có cả tên trung gian (đổi 2 lần) phòng khi bản migration trước đã chạy.
 * Đổi thêm field: thêm dòng vào $renames và đổi $version.
 */
add_action('admin_init', function () {
  global $wpdb;
  $version = 'acf-rename-2026-12-29e';
  if (get_option('card_acf_renamed') === $version || !current_user_can('manage_options')) return;

  $renames = array(
    // tên trung gian (mới hơn) đứng trước tên gốc: thiệp có cả 2 thì giữ dữ liệu mới hơn
    'love_alb_theme1' => array('to' => array('love_theme1_img')),
    'alb2_loop' => array('to' => array('love_theme1_img')),
    'love_alb_theme1_slider' => array('to' => array('love_theme1_slide')),
    'gallery_img_alb2' => array('to' => array('love_theme1_slide')),
    'love_alb_theme1_background' => array('to' => array('love_theme1_background')),
    'alb_bg_loop' => array('to' => array('love_theme1_background')),
    'love_alb_theme1_main' => array('to' => array('love_theme1_main')),
    'love_alb_theme2_main' => array('to' => array('love_theme2_main')),
    'gallery_images' => array('to' => array('love_theme1_main', 'love_theme2_main')),
    'alb4_loop' => array('to' => array('love_theme2_alb'), 'sub' => true),
    'alb3_loop' => array('to' => array('love_theme3_alb')),
    'date-love' => array('to' => array('love_date')),
    'male' => array('to' => array('love_male'), 'sub' => true),
    'female' => array('to' => array('love_female'), 'sub' => true),
    'love_is_memory_theme1' => array('to' => array('love_theme1_is_memory')),
    'is_memory' => array('to' => array('love_theme1_is_memory')),
    'love_memory_timeline_theme1' => array('to' => array('love_theme1_memory_timeline'), 'sub' => true),
    'memory_rt' => array('to' => array('love_theme1_memory_timeline'), 'sub' => true),
    'love_memory_gr_theme1' => array('to' => array('love_theme1_memory_info'), 'sub' => true),
    'memory_r' => array('to' => array('love_theme1_memory_info'), 'sub' => true),
    'mess_thumb' => array('to' => array('love_theme_mess_thumb')),
    'mess_img_end' => array('to' => array('love_theme_mess_img_end')),
    'mess_loop' => array('to' => array('love_theme_mess_loop')),
    'mess_img1' => array('to' => array('love_theme_mess_img1')),
    'mess_date1' => array('to' => array('love_theme_mess_date1')),
    'mess_ttl1' => array('to' => array('love_theme_mess_ttl1')),
    'mess_desc1' => array('to' => array('love_theme_mess_desc1')),
    'mess_img2' => array('to' => array('love_theme_mess_img2')),
    'mess_img3' => array('to' => array('love_theme_mess_img3')),
    'mess_date2' => array('to' => array('love_theme_mess_date2')),
    'mess_desc2' => array('to' => array('love_theme_mess_desc2')),
  );
  $complete = true;

  foreach ($renames as $old => $cfg) {
    $keys = array();
    foreach ($cfg['to'] as $target) $keys[$target] = card_acf_field_key($target);
    if (in_array(null, $keys, true)) {
      $complete = false; // chưa tạo / đổi tên field trong ACF
      continue;
    }
    $sub = !empty($cfg['sub']) && count($keys) === 1;

    $rows = $wpdb->get_results($wpdb->prepare(
      "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s",
      $old
    ));
    foreach ($rows as $row) {
      $post_id = (int) $row->post_id;
      foreach ($keys as $target => $key) {
        $exists = $wpdb->get_var($wpdb->prepare(
          "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s LIMIT 1",
          $post_id,
          $target
        ));
        if ($exists) continue;
        // giá trị (đã serialize sẵn) + tham chiếu field key của ACF (_tên)
        $wpdb->insert($wpdb->postmeta, array('post_id' => $post_id, 'meta_key' => $target, 'meta_value' => $row->meta_value));
        $wpdb->delete($wpdb->postmeta, array('post_id' => $post_id, 'meta_key' => '_' . $target));
        $wpdb->insert($wpdb->postmeta, array('post_id' => $post_id, 'meta_key' => '_' . $target, 'meta_value' => $key));

        if ($sub) {
          // khoá con: <old>_... và _<old>_... (field key của field con không đổi)
          foreach (array('', '_') as $pre) {
            $from = $pre . $old . '_';
            $wpdb->query($wpdb->prepare(
              "UPDATE {$wpdb->postmeta} SET meta_key = CONCAT(%s, SUBSTRING(meta_key, %d))
               WHERE post_id = %d AND meta_key LIKE %s",
              $pre . $target . '_',
              strlen($from) + 1,
              $post_id,
              $wpdb->esc_like($from) . '%'
            ));
          }
        }
      }
      $wpdb->delete($wpdb->postmeta, array('post_id' => $post_id, 'meta_key' => $old));
      $wpdb->delete($wpdb->postmeta, array('post_id' => $post_id, 'meta_key' => '_' . $old));
      clean_post_cache($post_id);
    }
  }

  wp_cache_flush();
  if ($complete) update_option('card_acf_renamed', $version, false);
});

/**
 * MIGRATION 1 lần: couple_card → love, couple_cate → love_theme.
 * Tự chạy khi admin mở wp-admin lần đầu sau khi upload theme. Chạy lại an toàn (không làm gì nếu đã đổi).
 * - bài viết + revision gắn với bài (post_parent giữ nguyên, revision có post_type 'revision' nên không cần đổi)
 * - taxonomy của các term theme
 * - Location rule của ACF field group (Post Type is couple_card → love; Post Taxonomy couple_cate:x → love_theme:x)
 * - field ACF kiểu taxonomy đang trỏ tới couple_cate
 */
add_action('admin_init', function () {
  global $wpdb;
  $version = 'love-2026-12-25';
  if (get_option('card_love_migrated') === $version || !current_user_can('manage_options')) return;

  $wpdb->query("UPDATE {$wpdb->posts} SET post_type = 'love' WHERE post_type = 'couple_card'");
  $wpdb->query("UPDATE {$wpdb->term_taxonomy} SET taxonomy = 'love_theme' WHERE taxonomy = 'couple_cate'");

  // ACF lưu cấu hình field group / field dạng mảng serialize trong post_content
  $swap = function ($value) use (&$swap) {
    if (is_array($value)) {
      foreach ($value as $k => $v) $value[$k] = $swap($v);
      return $value;
    }
    if ($value === 'couple_card') return 'love';
    if ($value === 'couple_cate') return 'love_theme';
    if (is_string($value) && strpos($value, 'couple_cate:') === 0) return 'love_theme:' . substr($value, 12);
    return $value;
  };
  $rows = $wpdb->get_results(
    "SELECT ID, post_content FROM {$wpdb->posts}
     WHERE post_type IN ('acf-field-group', 'acf-field')
       AND (post_content LIKE '%couple\\_card%' OR post_content LIKE '%couple\\_cate%')"
  );
  foreach ($rows as $row) {
    $data = maybe_unserialize($row->post_content);
    if (!is_array($data)) continue;
    $new = $swap($data);
    if ($new !== $data) {
      $wpdb->update($wpdb->posts, ['post_content' => maybe_serialize($new)], ['ID' => $row->ID]);
      clean_post_cache($row->ID);
    }
  }

  wp_cache_flush();
  flush_rewrite_rules();
  update_option('card_love_migrated', $version, false);
});
