<?php
/** Mã QR trong màn sửa thiệp (trỏ về <domain WP>/c/<id>, xem includes/frontend.php) */
if (!defined('ABSPATH')) exit;

function show_qr_code_in_editor($post)
{
  if (!card_is_type($post->post_type)) {
    return;
  }

  $post_id = $post->ID;
  $short_url = home_url('/c/' . $post_id);
  $saved_color = get_post_meta($post_id, '_qr_code_color', true);
  $qr_color = $saved_color ? $saved_color : '#8B2E2E';
?>
  <div id="qr-code-section"
    style="margin: 20px 0; padding: 20px; border: 1px solid #ddd; background: #f9f9f9; border-radius: 8px;">
    <h3 style="margin-top: 0;">QR Code</h3>

    <!-- Color Picker -->
    <div style="margin-bottom: 20px;">
      <label style="display: block; margin-bottom: 8px; font-weight: 600;">
        Chọn màu QR Code:
      </label>
      <div style="display: flex; align-items: center; gap: 15px;">
        <input type="color" id="qr_code_color" name="qr_code_color"
          value="<?php echo esc_attr($qr_color); ?>"
          style="width: 60px; height: 40px; border: 2px solid #ddd; border-radius: 4px; cursor: pointer;" />
        <input type="text" id="qr_color_hex" value="<?php echo esc_attr($qr_color); ?>"
          placeholder="#8B2E2E"
          style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-family: monospace; width: 120px;" />
        <button type="button" id="save_qr_color" class="button button-primary">
          Lưu màu QR
        </button>
        <button type="button" id="download_qr" class="button">
          📥 Tải xuống PNG
        </button>
        <span id="save-status" style="color: #46b450; display: none;">✓ Đã lưu</span>
      </div>
      <p style="margin: 8px 0 0 0; color: #666; font-size: 12px;">
        <strong>Preset:</strong>
        <button type="button" class="color-preset" data-color="#8B2E2E"
          style="background: #8B2E2E; width: 30px; height: 30px; border: 2px solid #ddd; border-radius: 4px; cursor: pointer; margin: 0 5px;"></button>
        <button type="button" class="color-preset" data-color="#C04040"
          style="background: #C04040; width: 30px; height: 30px; border: 2px solid #ddd; border-radius: 4px; cursor: pointer; margin: 0 5px;"></button>
        <button type="button" class="color-preset" data-color="#000000"
          style="background: #000000; width: 30px; height: 30px; border: 2px solid #ddd; border-radius: 4px; cursor: pointer; margin: 0 5px;"></button>
      </p>
    </div>

    <!-- QR Preview Canvas -->
    <div style="background: #f0f0f0;
            background-image: 
                linear-gradient(45deg, #ccc 25%, transparent 25%), 
                linear-gradient(-45deg, #ccc 25%, transparent 25%), 
                linear-gradient(45deg, transparent 75%, #ccc 75%), 
                linear-gradient(-45deg, transparent 75%, #ccc 75%);
            background-size: 20px 20px;
            background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
            padding: 30px; 
            display: inline-block; 
            border-radius: 8px;">
      <div id="qr-canvas"></div>
    </div>

    <p style="margin-top: 15px; color: #666;">
      <small>Short URL: <code><?php echo $short_url; ?></code></small><br>
      <small style="color: #999;">💡 QR code tự động cập nhật khi bạn thay đổi màu</small>
    </p>
  </div>

  <script>
    jQuery(document).ready(function($) {
      let qrCode;

      function generateQR(color) {
        $('#qr-canvas').html('');

        qrCode = new QRCodeStyling({
          width: 1024,
          height: 1024,
          type: "canvas",
          data: "<?php echo $short_url; ?>",
          dotsOptions: {
            color: color,
            type: "rounded"
          },
          backgroundOptions: {
            color: "transparent",
          },
          cornersSquareOptions: {
            color: color,
            type: "extra-rounded"
          },
          cornersDotOptions: {
            color: color,
            type: "dot"
          },
          imageOptions: {
            crossOrigin: "anonymous",
            margin: 8
          },
          qrOptions: {
            errorCorrectionLevel: "L"
          }
        });

        qrCode.append(document.getElementById("qr-canvas"));
      }

      // Generate initial QR
      generateQR("<?php echo $qr_color; ?>");

      // Color picker events - Auto regenerate khi đổi màu
      $('#qr_code_color').on('input', function() {
        let color = $(this).val();
        $('#qr_color_hex').val(color);
        generateQR(color);
      });

      $('#qr_color_hex').on('input', function() {
        let color = $(this).val();
        if (/^#[0-9A-F]{6}$/i.test(color)) {
          $('#qr_code_color').val(color);
          generateQR(color);
        }
      });

      $('.color-preset').on('click', function() {
        let color = $(this).data('color');
        $('#qr_code_color').val(color);
        $('#qr_color_hex').val(color);
        generateQR(color);
      });

      // Lưu màu vào database
      $('#save_qr_color').on('click', function() {
        let button = $(this);
        let status = $('#save-status');
        let color = $('#qr_code_color').val();

        button.prop('disabled', true).text('Đang lưu...');
        status.hide();

        $.ajax({
          url: ajaxurl,
          type: 'POST',
          data: {
            action: 'save_qr_color',
            post_id: <?php echo $post_id; ?>,
            color: color,
            nonce: '<?php echo wp_create_nonce('qr_color_nonce'); ?>'
          },
          success: function(response) {
            if (response.success) {
              status.text('✓ Đã lưu màu').show();
              setTimeout(() => status.fadeOut(), 2000);
            } else {
              status.text('✗ Lỗi').css('color', '#dc3232').show();
            }
            button.prop('disabled', false).text('Lưu màu QR');
          },
          error: function() {
            status.text('✗ Lỗi').css('color', '#dc3232').show();
            button.prop('disabled', false).text('Lưu màu QR');
          }
        });
      });

      // Download QR as PNG
      $('#download_qr').on('click', function() {
        if (qrCode) {
          qrCode.download({
            name: 'qr_code_<?php echo $post_id; ?>',
            extension: 'png'
          });
        }
      });
    });
  </script>
<?php
}
add_action('edit_form_after_title', 'show_qr_code_in_editor');

/**
 * AJAX handler để lưu màu QR code
 */
function ajax_save_qr_color()
{
  check_ajax_referer('qr_color_nonce', 'nonce');

  $post_id = intval($_POST['post_id']);
  $color = sanitize_hex_color($_POST['color']);

  if (!$post_id || !$color) {
    wp_send_json_error('Invalid parameters');
  }
  if (!card_is_type(get_post_type($post_id)) || !current_user_can('edit_post', $post_id)) {
    wp_send_json_error('Forbidden', 403);
  }

  // Chỉ lưu màu vào post meta
  update_post_meta($post_id, '_qr_code_color', $color);

  wp_send_json_success(array(
    'message' => 'Color saved successfully',
    'color' => $color
  ));
}
add_action('wp_ajax_save_qr_color', 'ajax_save_qr_color');
