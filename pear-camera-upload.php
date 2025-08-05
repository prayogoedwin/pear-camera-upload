<?php
/**
 * Plugin Name: Pear Camera Upload
 * Description: Enables mobile camera capture for WooCommerce product images and gallery uploads
 * Version: 1.0.0
 * Author: Edwin Ocky Prayogo (GMT)
 * Text Domain: pear-camera-upload
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PearCameraUpload {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
    }
    
    public function init() {
        // Hook into admin pages
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Handle AJAX upload
        add_action('wp_ajax_pear_camera_upload', array($this, 'handle_camera_upload'));
    }
    
    public function enqueue_admin_scripts($hook) {
        // Load on all admin pages to be safe
        if (!is_admin()) {
            return;
        }
        
        // Add inline script directly
        add_action('admin_footer', array($this, 'add_camera_script'));
    }
    
    public function add_camera_script() {
        ?>
        <style>
        .pear-camera-container {
            margin: 10px 0;
            padding: 10px;
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .pear-camera-button {
            background: #0073aa;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 10px;
        }
        .pear-camera-button:hover {
            background: #005a87;
        }
        .pear-camera-input {
            display: none;
        }
        .pear-upload-status {
            margin-top: 10px;
            padding: 8px;
            border-radius: 3px;
            display: none;
        }
        .pear-upload-status.loading {
            background: #fff3cd;
            color: #856404;
            display: block;
        }
        .pear-upload-status.success {
            background: #d4edda;
            color: #155724;
            display: block;
        }
        .pear-upload-status.error {
            background: #f8d7da;
            color: #721c24;
            display: block;
        }
        </style>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            console.log('Pear Camera Upload: Script loaded');
            
            // Add camera button to product image meta box
            function addCameraToProductImage() {
                var productImageContainer = $('#postimagediv .inside');
                if (productImageContainer.length && !productImageContainer.find('.pear-camera-container').length) {
                    var cameraHtml = `
                        <div class="pear-camera-container">
                            <h4>📷 Take Photo with Camera</h4>
                            <button type="button" class="pear-camera-button" data-target="featured">Take Photo for Featured Image</button>
                            <input type="file" class="pear-camera-input" accept="image/*" capture="environment">
                            <div class="pear-upload-status"></div>
                        </div>
                    `;
                    productImageContainer.prepend(cameraHtml);
                    console.log('Pear Camera Upload: Added camera to featured image');
                }
            }
            
            // Add camera button to product gallery
            function addCameraToProductGallery() {
                var galleryContainer = $('#product_images_container');
                if (galleryContainer.length && !galleryContainer.find('.pear-camera-container').length) {
                    var cameraHtml = `
                        <div class="pear-camera-container">
                            <h4>📷 Take Photo with Camera</h4>
                            <button type="button" class="pear-camera-button" data-target="gallery">Take Photo for Gallery</button>
                            <input type="file" class="pear-camera-input" accept="image/*" capture="environment">
                            <div class="pear-upload-status"></div>
                        </div>
                    `;
                    galleryContainer.prepend(cameraHtml);
                    console.log('Pear Camera Upload: Added camera to gallery');
                }
            }
            
            // Initialize on page load
            setTimeout(function() {
                addCameraToProductImage();
                addCameraToProductGallery();
            }, 1000);
            
            // Re-initialize when content changes
            $(document).on('DOMNodeInserted', function() {
                setTimeout(function() {
                    addCameraToProductImage();
                    addCameraToProductGallery();
                }, 500);
            });
            
            // Handle camera button clicks
            $(document).on('click', '.pear-camera-button', function() {
                console.log('Pear Camera Upload: Camera button clicked');
                var container = $(this).closest('.pear-camera-container');
                var input = container.find('.pear-camera-input');
                var target = $(this).data('target');
                
                input.data('target', target);
                input.click();
            });
            
            // Handle file selection
            $(document).on('change', '.pear-camera-input', function(e) {
                var file = e.target.files[0];
                if (!file) return;
                
                console.log('Pear Camera Upload: File selected', file.name);
                
                var container = $(this).closest('.pear-camera-container');
                var status = container.find('.pear-upload-status');
                var target = $(this).data('target');
                
                status.removeClass('success error').addClass('loading').text('Uploading photo...');
                
                var formData = new FormData();
                formData.append('action', 'pear_camera_upload');
                formData.append('nonce', '<?php echo wp_create_nonce('pear_camera_upload_nonce'); ?>');
                formData.append('camera_image', file);
                formData.append('target', target);
                
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        console.log('Pear Camera Upload: Upload response', response);
                        
                        if (response.success) {
                            status.removeClass('loading error').addClass('success').text('Photo uploaded successfully!');
                            
                            if (target === 'featured') {
                                // Set as featured image
                                $.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                                    action: 'set-post-thumbnail',
                                    post_id: <?php echo get_the_ID() ?: 0; ?>,
                                    thumbnail_id: response.data.attachment_id,
                                    _ajax_nonce: '<?php echo wp_create_nonce('set_post_thumbnail-' . (get_the_ID() ?: 0)); ?>'
                                }, function() {
                                    location.reload();
                                });
                            } else if (target === 'gallery') {
                                // Add to gallery
                                var currentGallery = $('#product_image_gallery').val();
                                var newGallery = currentGallery ? currentGallery + ',' + response.data.attachment_id : response.data.attachment_id;
                                $('#product_image_gallery').val(newGallery).trigger('change');
                                
                                // Refresh gallery display
                                setTimeout(function() {
                                    location.reload();
                                }, 1000);
                            }
                        } else {
                            status.removeClass('loading success').addClass('error').text('Upload failed: ' + (response.data || 'Unknown error'));
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Pear Camera Upload: Upload error', error);
                        status.removeClass('loading success').addClass('error').text('Upload failed. Please try again.');
                    }
                });
                
                // Reset input
                $(this).val('');
            });
        });
        </script>
        <?php
    }
    
    public function handle_camera_upload() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'pear_camera_upload_nonce')) {
            wp_send_json_error('Security check failed');
        }
        
        // Check if user can upload files
        if (!current_user_can('upload_files')) {
            wp_send_json_error('Insufficient permissions');
        }
        
        // Check if file was uploaded
        if (!isset($_FILES['camera_image']) || $_FILES['camera_image']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error('No file uploaded or upload error');
        }
        
        $file = $_FILES['camera_image'];
        
        // Validate file type
        $allowed_types = array('image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp');
        if (!in_array($file['type'], $allowed_types)) {
            wp_send_json_error('Invalid file type');
        }
        
        // Handle the upload using WordPress functions
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        
        // Generate unique filename
        $filename = 'camera-' . date('Y-m-d-H-i-s') . '-' . sanitize_file_name($file['name']);
        
        // Prepare file array for wp_handle_upload
        $upload_file = array(
            'name' => $filename,
            'type' => $file['type'],
            'tmp_name' => $file['tmp_name'],
            'error' => $file['error'],
            'size' => $file['size']
        );
        
        // Upload the file
        $upload = wp_handle_upload($upload_file, array('test_form' => false));
        
        if (isset($upload['error'])) {
            wp_send_json_error($upload['error']);
        }
        
        // Create attachment
        $attachment = array(
            'post_mime_type' => $upload['type'],
            'post_title' => sanitize_file_name(pathinfo($filename, PATHINFO_FILENAME)),
            'post_content' => '',
            'post_status' => 'inherit'
        );
        
        $attachment_id = wp_insert_attachment($attachment, $upload['file']);
        
        if (is_wp_error($attachment_id)) {
            wp_send_json_error('Failed to create attachment');
        }
        
        // Generate attachment metadata
        $attachment_data = wp_generate_attachment_metadata($attachment_id, $upload['file']);
        wp_update_attachment_metadata($attachment_id, $attachment_data);
        
        // Return success response
        wp_send_json_success(array(
            'attachment_id' => $attachment_id,
            'url' => wp_get_attachment_url($attachment_id)
        ));
    }
}

// Initialize the plugin
new PearCameraUpload();