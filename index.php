<?php
/** Trang duy nhất của theme: hiện khi chưa cài đặt domain Next.js hoặc khi xem trước bài nháp */
if (!defined('ABSPATH')) exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
  <meta charset="<?php bloginfo('charset'); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    .card-cms { min-height: 100vh; display: grid; place-content: center; padding: 24px; text-align: center; font: 16px/1.6 system-ui, sans-serif; color: #333; }
    .card-cms h1 { margin: 0 0 8px; font-size: 24px; }
    .card-cms p { margin: 0; }
    body { margin: 0; }
  </style>
  <?php wp_head(); ?>
</head>

<body>
  <?php wp_body_open(); ?>
  <main class="card-cms">
    <h1><?php bloginfo('name'); ?></h1>
    <?php if (is_preview()) : ?>
      <p>Không xem trước được ở đây. Hãy đăng thiệp rồi bấm "Xem" để mở bản đã đăng.</p>
    <?php elseif (current_user_can('manage_options') && !card_frontend_url()) : ?>
      <p>Chưa có domain Next.js. <a href="<?php echo esc_url(admin_url('options-general.php#card_frontend_url')); ?>">Cài đặt</a></p>
    <?php else : ?>
      <p>Trang đang được cập nhật.</p>
    <?php endif; ?>
  </main>
  <?php wp_footer(); ?>
</body>

</html>
