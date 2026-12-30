<?php
/*======================/ Card types - Start /=============================*/
/**
 * Mỗi loại thiệp = 1 post type riêng + 1 taxonomy chọn theme riêng (<type>_theme).
 * Các loại KHÔNG dùng chung dữ liệu với nhau.
 *
 * Thêm loại mới (vd school): bỏ comment 1 dòng trong card_types(), upload theme,
 * vào Settings → Permalinks bấm Save (để WP nhận đường dẫn mới), rồi tạo field group ACF
 * với Location "Post Type is School Card". Bên Next.js thêm module src/cards/school.
 *
 * Phải khớp với CARD_TYPES trong app Next.js (src/cards/registry.ts).
 */
function card_types()
{
	return array(
		'love' => array('label' => 'Love Card', 'icon' => 'dashicons-heart'),
		// 'school'   => array('label' => 'School Card', 'icon' => 'dashicons-welcome-learn-more'),
		// 'baby'     => array('label' => 'Baby Card', 'icon' => 'dashicons-smiley'),
		// 'personal' => array('label' => 'Personal Card', 'icon' => 'dashicons-id'),
	);
}

/** Taxonomy chọn theme của 1 loại thiệp: love → love_theme */
function card_theme_taxonomy($type)
{
	return $type . '_theme';
}

/** Post type có phải 1 loại thiệp không */
function card_is_type($post_type)
{
	return isset(card_types()[$post_type]);
}

function card_register_types()
{
	foreach (card_types() as $type => $cfg) {
		$label = $cfg['label'];

		register_post_type($type, array(
			'labels' => array(
				'name' => $label,
				'singular_name' => $label,
				'menu_name' => $label,
				'name_admin_bar' => $label,
				'all_items' => 'All Items',
				'add_new' => 'Add New',
				'add_new_item' => 'Add New ' . $label,
				'edit_item' => 'Edit ' . $label,
				'new_item' => 'New ' . $label,
				'view_item' => 'View ' . $label,
				'search_items' => 'Search Items',
				'not_found' => 'No items found.',
				'not_found_in_trash' => 'No items found in Trash.',
			),
			'public' => true,
			'menu_position' => 20,
			'show_in_rest' => true,
			'supports' => array('title', 'editor', 'thumbnail', 'revisions'),
			'taxonomies' => array(card_theme_taxonomy($type)),
			'has_archive' => true,
			'rewrite' => array('slug' => $type, 'with_front' => false),
			'menu_icon' => $cfg['icon'],
		));

		register_taxonomy(card_theme_taxonomy($type), array($type), array(
			'labels' => array(
				'name' => 'Theme',
				'singular_name' => 'Theme',
				'menu_name' => 'Theme',
				'all_items' => 'All Themes',
				'edit_item' => 'Edit Theme',
				'view_item' => 'View Theme',
				'update_item' => 'Update Theme',
				'add_new_item' => 'Add New Theme',
				'search_items' => 'Search Themes',
			),
			'show_admin_column' => true,
			'hierarchical' => true,
			'show_in_rest' => true,
		));
	}
}
add_action('init', 'card_register_types', 0);

add_action('after_switch_theme', function () {
	flush_rewrite_rules();
});

/* change color for icon menu admin */
function replace_admin_menu_icons_css()
{ ?>
	<style>
		#adminmenu #menu-posts,
		#adminmenu #menu-comments,
		#adminmenu #menu-posts-featured_item,
		#wp-admin-bar-comments,
		#wp-admin-bar-new-post {
			display: none;
		}
	</style>
<?php }
add_action('admin_head', 'replace_admin_menu_icons_css');
/*======================/ Card types - End /=============================*/
