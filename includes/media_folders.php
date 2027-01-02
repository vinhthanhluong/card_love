<?php
/**
 * Thư mục ảnh cho Media Library: hiện ở cả trang Media và khung chọn ảnh (ACF, ảnh đại diện...).
 * Thư mục là taxonomy `card_media_folder` gắn với ảnh: file và URL ảnh không thay đổi.
 * Giao diện: media-folders.js + media-folders.css
 */
if (!defined('ABSPATH')) exit;

const CARD_MEDIA_TAX = 'card_media_folder';

add_action('init', function () {
  register_taxonomy(CARD_MEDIA_TAX, 'attachment', array(
    'labels' => array('name' => 'Thư mục ảnh', 'singular_name' => 'Thư mục ảnh'),
    'hierarchical' => true,
    'public' => false,
    'show_ui' => false, // quản lý ngay trong cột thư mục
    'rewrite' => false,
    'query_var' => false,
    'update_count_callback' => '_update_generic_term_count',
  ));
});

/** Danh sách thư mục: [{ id, parent, name, count }] (count: số ảnh nằm trực tiếp trong thư mục) */
function card_media_folders()
{
  $terms = get_terms(array('taxonomy' => CARD_MEDIA_TAX, 'hide_empty' => false));
  if (is_wp_error($terms)) return array();
  $folders = array_map(function ($term) {
    return array(
      'id' => $term->term_id,
      'parent' => $term->parent,
      'name' => html_entity_decode($term->name, ENT_QUOTES, 'UTF-8'),
      'count' => (int) $term->count,
    );
  }, array_values($terms));
  usort($folders, function ($a, $b) {
    return strnatcasecmp($a['name'], $b['name']); // theme 2 đứng trước theme 10
  });
  return $folders;
}

/** Có thư mục của plugin FileBird chưa nhập sang không */
function card_media_has_filebird()
{
  global $wpdb;
  if (get_option('card_media_filebird_imported')) return false;
  $table = $wpdb->prefix . 'fbv';
  if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) return false;
  return (bool) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE type = 0");
}

/** Thư mục đang mở ở trang Media dạng danh sách: upload.php?mode=list&card_folder=<id> */
function card_media_list_folder()
{
  $folder = isset($_GET['card_folder']) ? (int) $_GET['card_folder'] : 0;
  return $folder === -1 || ($folder > 0 && term_exists($folder, CARD_MEDIA_TAX)) ? $folder : 0;
}

/** Đang ở trang Media dạng danh sách ($mode do wp-admin/upload.php đặt) */
function card_media_is_list_mode()
{
  global $pagenow, $mode;
  return $pagenow === 'upload.php' && $mode === 'list';
}

/** Nạp cột thư mục. $with_modal = false: trang không có khung chọn ảnh */
function card_media_enqueue($with_modal)
{
  // plugin (vd ACF) có thể gọi wp_enqueue_media() thêm lần nữa: chỉ nạp 1 lần
  if (!is_admin() || !current_user_can('upload_files') || wp_script_is('card-media-folders', 'enqueued')) return;
  $list_mode = card_media_is_list_mode();
  $dir = get_stylesheet_directory();
  $uri = get_stylesheet_directory_uri();
  wp_enqueue_style('card-media-folders', $uri . '/media-folders.css', $with_modal ? array('media-views') : array('dashicons'), filemtime($dir . '/media-folders.css'));
  wp_enqueue_script('card-media-folders', $uri . '/media-folders.js', $with_modal ? array('jquery', 'media-views') : array('jquery'), filemtime($dir . '/media-folders.js'), true);
  wp_add_inline_script('card-media-folders', 'var cardMediaFolders = ' . wp_json_encode(array(
    'nonce' => wp_create_nonce('card_media_folders'),
    'folders' => card_media_folders(),
    'listMode' => $list_mode,
    'current' => $list_mode ? card_media_list_folder() : 0,
    'canManage' => current_user_can('manage_categories'),
    'filebird' => current_user_can('manage_categories') && card_media_has_filebird(),
  )) . ';', 'before');
}

// Nạp ở mọi nơi có khung chọn ảnh, gồm cả trang Media dạng lưới
add_action('wp_enqueue_media', function () {
  card_media_enqueue(true);
});

// Trang Media dạng danh sách (WP không nạp khung chọn ảnh ở đây)
add_action('admin_enqueue_scripts', function ($hook) {
  if ($hook === 'upload.php') card_media_enqueue(false);
});

/** Điều kiện lọc theo thư mục: id > 0 (gồm cả thư mục con), -1 = chưa phân loại */
function card_media_tax_query($folder)
{
  return $folder > 0
    ? array('taxonomy' => CARD_MEDIA_TAX, 'field' => 'term_id', 'terms' => $folder)
    : array('taxonomy' => CARD_MEDIA_TAX, 'operator' => 'NOT EXISTS');
}

// Lọc ảnh ở dạng danh sách
add_action('pre_get_posts', function ($query) {
  global $pagenow;
  if (!is_admin() || $pagenow !== 'upload.php' || !$query->is_main_query()) return;
  $folder = card_media_list_folder();
  if (!$folder) return;
  $tax_query = (array) $query->get('tax_query', array());
  $tax_query[] = card_media_tax_query($folder);
  $query->set('tax_query', $tax_query);
});

// Lọc ảnh ở dạng lưới và khung chọn ảnh
add_filter('ajax_query_attachments_args', function ($query) {
  $folder = isset($_REQUEST['query']['card_folder']) ? (int) $_REQUEST['query']['card_folder'] : 0;
  if (!$folder) return $query;
  $query['tax_query'] = isset($query['tax_query']) ? $query['tax_query'] : array();
  $query['tax_query'][] = card_media_tax_query($folder);
  return $query;
});

// Ảnh upload khi đang mở 1 thư mục → vào luôn thư mục đó (nonce đã được async-upload.php kiểm tra)
add_action('add_attachment', function ($post_id) {
  $folder = isset($_POST['card_folder']) ? (int) $_POST['card_folder'] : 0;
  if ($folder > 0 && current_user_can('upload_files') && term_exists($folder, CARD_MEDIA_TAX)) {
    wp_set_object_terms($post_id, $folder, CARD_MEDIA_TAX);
  }
});

/** Chép thư mục của FileBird sang (không xoá dữ liệu FileBird) */
function card_media_import_filebird()
{
  global $wpdb;
  $rows = $wpdb->get_results("SELECT id, name, parent FROM {$wpdb->prefix}fbv WHERE type = 0 ORDER BY id");
  $ids = array_map('intval', wp_list_pluck($rows, 'id'));
  $map = array(); // id FileBird => term_id

  // tạo thư mục cha trước, con sau
  while ($rows) {
    $left = array();
    foreach ($rows as $row) {
      $parent = (int) $row->parent;
      if (in_array($parent, $ids, true) && !isset($map[$parent])) {
        $left[] = $row;
        continue;
      }
      $args = array('parent' => isset($map[$parent]) ? $map[$parent] : 0);
      $term = wp_insert_term(wp_slash($row->name), CARD_MEDIA_TAX, $args);
      if (is_wp_error($term)) {
        $exists = (int) $term->get_error_data('term_exists');
        if (!$exists) return $term;
        $term = array('term_id' => $exists);
      }
      $map[(int) $row->id] = (int) $term['term_id'];
    }
    if (count($left) === count($rows)) break; // dữ liệu cha/con bị lặp vòng
    $rows = $left;
  }

  foreach ($wpdb->get_results("SELECT folder_id, attachment_id FROM {$wpdb->prefix}fbv_attachment_folder") as $row) {
    if (isset($map[(int) $row->folder_id]) && get_post_type((int) $row->attachment_id) === 'attachment') {
      wp_set_object_terms((int) $row->attachment_id, $map[(int) $row->folder_id], CARD_MEDIA_TAX, true);
    }
  }
  update_option('card_media_filebird_imported', 1, false);
  return true;
}

// Tạo / đổi tên / xoá thư mục, chuyển ảnh, nhập từ FileBird
add_action('wp_ajax_card_media_folder', function () {
  check_ajax_referer('card_media_folders', 'nonce');

  $op = isset($_POST['op']) ? sanitize_key($_POST['op']) : '';
  $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
  $name = isset($_POST['name']) ? trim(sanitize_text_field(wp_unslash($_POST['name']))) : '';
  $result = true;

  if (!current_user_can($op === 'move' ? 'upload_files' : 'manage_categories')) {
    wp_send_json_error('Bạn không có quyền làm việc này.', 403);
  }
  if ($id > 0 && !term_exists($id, CARD_MEDIA_TAX)) {
    wp_send_json_error('Thư mục không còn tồn tại, hãy tải lại trang.');
  }

  switch ($op) {
    case 'create':
      $result = wp_insert_term(wp_slash($name), CARD_MEDIA_TAX, array('parent' => max(0, $id)));
      break;
    case 'rename':
      $result = $name === '' ? new WP_Error('empty', 'Tên thư mục đang trống.') : wp_update_term($id, CARD_MEDIA_TAX, array('name' => wp_slash($name)));
      break;
    case 'delete':
      $result = wp_delete_term($id, CARD_MEDIA_TAX); // chỉ xoá thư mục, ảnh vẫn còn; thư mục con chuyển lên 1 cấp
      break;
    case 'reparent': // chuyển thư mục vào thư mục khác (parent = 0: ra ngoài cùng)
      $parent = isset($_POST['parent']) ? max(0, (int) $_POST['parent']) : 0;
      if ($id <= 0 || ($parent && !term_exists($parent, CARD_MEDIA_TAX))) {
        $result = new WP_Error('missing', 'Thư mục không còn tồn tại, hãy tải lại trang.');
      } elseif ($parent === $id || ($parent && term_is_ancestor_of($id, $parent, CARD_MEDIA_TAX))) {
        $result = new WP_Error('loop', 'Không thể chuyển thư mục vào chính nó hoặc thư mục con của nó.');
      } else {
        $result = wp_update_term($id, CARD_MEDIA_TAX, array('parent' => $parent));
      }
      break;
    case 'move':
      $attachments = isset($_POST['attachments']) ? array_map('intval', (array) $_POST['attachments']) : array();
      foreach ($attachments as $attachment) {
        if (get_post_type($attachment) !== 'attachment' || !current_user_can('edit_post', $attachment)) continue;
        $result = wp_set_object_terms($attachment, $id > 0 ? array($id) : array(), CARD_MEDIA_TAX);
        if (is_wp_error($result)) break;
      }
      break;
    case 'import':
      if (card_media_has_filebird()) $result = card_media_import_filebird();
      break;
    default:
      $result = new WP_Error('bad_op', 'Yêu cầu không hợp lệ.');
  }

  if (is_wp_error($result)) wp_send_json_error($result->get_error_message());
  wp_send_json_success(array(
    'folders' => card_media_folders(),
    'id' => $op === 'create' ? (int) $result['term_id'] : 0,
  ));
});
