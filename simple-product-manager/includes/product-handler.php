<?php
/**
 * Product Handler
 * 
 * پردازش و ذخیره‌سازی محصولات
 * 
 * @package Simple_Product_Manager
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}


// پردازش افزودن محصول
function spf_handle_product_submission() {
    $product_type = sanitize_text_field($_POST['spf_product_type'] ?? 'simple');
    $sku = sanitize_text_field($_POST['spf_sku'] ?? '');
    $product_name = sanitize_text_field($_POST['spf_product_name'] ?? '');
    $price = isset($_POST['spf_price']) && $_POST['spf_price'] !== '' ? floatval($_POST['spf_price']) : null;
    $stock = isset($_POST['spf_stock']) && $_POST['spf_stock'] !== '' ? intval($_POST['spf_stock']) : null;
    $description = wp_kses_post($_POST['spf_site_description'] ?? '');
    $telegram_description = wp_kses_post($_POST['spf_telegram_description'] ?? '');
    $main_image_id = intval($_POST['spf_main_image'] ?? 0);
    $additional_images_ids = array_filter(array_map('intval', explode(',', sanitize_text_field($_POST['spf_additional_images'] ?? ''))));
    $video_type = sanitize_text_field($_POST['spf_video_type'] ?? '');
    $video_media_id = intval($_POST['spf_video_media_id'] ?? 0);
    $video_url = esc_url_raw($_POST['spf_video_url'] ?? '');
    
    $meta_title = sanitize_text_field($_POST['spf_meta_title'] ?? '');
    $meta_description = sanitize_textarea_field($_POST['spf_meta_description'] ?? '');
    $custom_url = sanitize_text_field($_POST['spf_custom_url'] ?? '');
    $selected_channels = isset($_POST['spf_selected_channels']) ? array_map('trim', $_POST['spf_selected_channels']) : [];
    $quantity_options = $product_type === 'simple' ? sanitize_text_field($_POST['spf_quantity_options'] ?? '') : '';
    $min_quantity = $product_type === 'simple' ? intval($_POST['spf_min_quantity'] ?? 1) : 1;
    $product_cat_id = intval($_POST['spf_product_category'] ?? 0);
    
    // Get focus keyword from hidden field
    $focus_keyword = sanitize_text_field($_POST['spf_focus_keyword'] ?? '');
    
    $color_image_mapping = [];
    if ($product_type === 'variable' && isset($_POST['spf_color_image_mapping']) && !empty($_POST['spf_color_image_mapping'])) {
        $mapping_json = stripslashes($_POST['spf_color_image_mapping']);
        $color_image_mapping = json_decode($mapping_json, true);
        if (!is_array($color_image_mapping)) {
            $color_image_mapping = [];
        }
    }

    // Process JSON file if uploaded
    $json_data = null;
    if (isset($_FILES['spf_json_upload']) && $_FILES['spf_json_upload']['size'] > 0) {
        $json_data = spf_process_json_file($_FILES['spf_json_upload']['tmp_name']);
        if (!$json_data) {
            echo '<div class="error"><p>فایل JSON نامعتبر است.</p></div>';
            return;
        }
    }

    // اعتبارسنجی
    if (empty($product_name)) {
        echo '<div class="error"><p>نام محصول الزامی است.</p></div>';
        return;
    }
    if ($price === null || $price < 0) {
        echo '<div class="error"><p>قیمت معتبر نیست. لطفاً قیمت را در فرم وارد کنید.</p></div>';
        return;
    }
    if ($min_quantity < 1) {
        echo '<div class="error"><p>حداقل تعداد خرید باید حداقل 1 باشد.</p></div>';
        return;
    }

    // ایجاد محصول
    $post_data = [
        'post_title'   => $product_name,
        'post_content' => $description,
        'post_status'  => 'publish',
        'post_type'    => 'product',
    ];
    if ($custom_url !== '') {
        $post_data['post_name'] = sanitize_title($custom_url);
    }
    $post_id = wp_insert_post($post_data);

    if (is_wp_error($post_id)) {
        echo '<div class="error"><p>خطا در ایجاد محصول: ' . esc_html($post_id->get_error_message()) . '</p></div>';
        return;
    }

    // ذخیره متادیتا
    update_post_meta($post_id, '_sku', $sku);
    update_post_meta($post_id, '_regular_price', $price);
    update_post_meta($post_id, '_price', $price);
    if ($stock !== null) {
        update_post_meta($post_id, '_stock', $stock);
        update_post_meta($post_id, '_stock_status', $stock > 0 ? 'instock' : 'outofstock');
        update_post_meta($post_id, '_manage_stock', 'yes');
    } else {
        update_post_meta($post_id, '_manage_stock', 'no');
    }

    // Save focus keyword if provided
    if (!empty($focus_keyword)) {
        update_post_meta($post_id, 'rank_math_focus_keyword', $focus_keyword);
    }
    
    if ($meta_title !== '') {
        update_post_meta($post_id, 'rank_math_title', $meta_title);
    }
    if ($meta_description !== '') {
        update_post_meta($post_id, 'rank_math_description', $meta_description);
    }

    // ذخیره داده‌های ویدیو - تغییر نام‌های meta برای تطابق با کد قالب Astra
    if (!empty($video_type)) {
        update_post_meta($post_id, '_astra_video_type', $video_type);
        
        if ($video_type === 'media' && $video_media_id) {
            update_post_meta($post_id, '_astra_video_media_id', $video_media_id);
            
            $video_title = !empty($focus_keyword) ? $focus_keyword : $product_name;
            $video_caption = wp_strip_all_tags(wp_trim_words($description, 20, '...'));
            $video_description = wp_strip_all_tags($description);
            
            // به‌روزرسانی اطلاعات attachment ویدیو
            wp_update_post([
                'ID' => $video_media_id,
                'post_title' => $video_title,
                'post_excerpt' => $video_caption,
                'post_content' => $video_description
            ]);
            
            // تنظیم alt text برای ویدیو
            update_post_meta($video_media_id, '_wp_attachment_image_alt', $video_title);
        } elseif ($video_type === 'external' && !empty($video_url)) {
            update_post_meta($post_id, '_astra_video_url', $video_url);
        }
    }

    if ($product_cat_id) {
        wp_set_object_terms($post_id, $product_cat_id, 'product_cat');
    }

    // مدیریت نوع محصول
    if ($product_type === 'simple') {
        wp_set_object_terms($post_id, 'simple', 'product_type');
        update_post_meta($post_id, '_quantity_options', $quantity_options);
        update_post_meta($post_id, '_min_quantity', $min_quantity);
    } else {
        wp_set_object_terms($post_id, 'variable', 'product_type');
        $attributes_data = isset($_POST['attributes']) ? $_POST['attributes'] : [];
        $attributes = [];
        foreach ($attributes_data as $index => $attribute_info) {
            if (!empty($attribute_info['enabled']) && !empty($attribute_info['values'])) {
                $attr_name = sanitize_text_field($attribute_info['name']);
                $values = sanitize_text_field($attribute_info['values']);
                $terms = array_map('trim', explode('.', $values));
                wp_set_object_terms($post_id, $terms, $attr_name);
                $attributes[$attr_name] = [
                    'name'         => $attr_name,
                    'value'        => '',
                    'is_visible'   => 1,
                    'is_variation' => 1,
                    'is_taxonomy'  => 1,
                ];
            }
        }
        if ($attributes) {
            update_post_meta($post_id, '_product_attributes', $attributes);
            
            if (!empty($color_image_mapping)) {
                update_post_meta($post_id, '_color_image_mapping', $color_image_mapping);
            }
            
            create_product_variations($post_id, $attributes, $price, $stock ?? 0, $color_image_mapping);
        } else {
            echo '<div class="error"><p>هیچ ویژگی‌ای برای محصول متغیر انتخاب نشده است.</p></div>';
            return;
        }
    }

    // مدیریت تصاویر
    if ($main_image_id) {
        set_post_thumbnail($post_id, $main_image_id);
        $alt = get_post_meta($main_image_id, '_wp_attachment_image_alt', true);
        if (empty($alt)) {
            update_post_meta($main_image_id, '_wp_attachment_image_alt', $product_name);
        }
        spf_compress_image($main_image_id);
    }
    if ($additional_images_ids) {
        update_post_meta($post_id, '_product_image_gallery', implode(',', $additional_images_ids));
        foreach ($additional_images_ids as $id) {
            $alt = get_post_meta($id, '_wp_attachment_image_alt', true);
            if (empty($alt)) {
                update_post_meta($id, '_wp_attachment_image_alt', $product_name);
            }
            spf_compress_image($id);
        }
    }

    // Process JSON data for Rank Math and Schema
    if ($json_data) {
        // Update Rank Math meta fields
        if (isset($json_data['seo_title']) && !empty($json_data['seo_title'])) {
            update_post_meta($post_id, 'rank_math_title', sanitize_text_field($json_data['seo_title']));
        }
        if (isset($json_data['meta_description']) && !empty($json_data['meta_description'])) {
            update_post_meta($post_id, 'rank_math_description', sanitize_textarea_field($json_data['meta_description']));
        }
        if (isset($json_data['focus_keyword']) && !empty($json_data['focus_keyword'])) {
            update_post_meta($post_id, 'rank_math_focus_keyword', sanitize_text_field($json_data['focus_keyword']));
        }
        
        // Update other SEO fields
        $seo_fields = [
            'permalink' => 'rank_math_robots',
            'short_description' => 'rank_math_snippet',
            'categories' => 'rank_math_primary_category',
            'tags' => 'rank_math_primary_tag'
        ];
        
        foreach ($seo_fields as $json_key => $meta_key) {
            if (isset($json_data[$json_key]) && !empty($json_data[$json_key])) {
                update_post_meta($post_id, $meta_key, sanitize_text_field($json_data[$json_key]));
            }
        }

        // Update product meta from JSON
        if (isset($json_data['price']) && !empty($json_data['price'])) {
            $json_price = floatval(spf_convert_persian_to_english($json_data['price']));
            update_post_meta($post_id, '_regular_price', $json_price);
            update_post_meta($post_id, '_price', $json_price);
        }
        if (isset($json_data['stock']) && !empty($json_data['stock'])) {
            $json_stock = intval(spf_convert_persian_to_english($json_data['stock']));
            update_post_meta($post_id, '_stock', $json_stock);
            update_post_meta($post_id, '_stock_status', $json_stock > 0 ? 'instock' : 'outofstock');
        }

        // Update product title and excerpt from JSON if provided
        if (isset($json_data['product_name']) && !empty($json_data['product_name'])) {
            wp_update_post([
                'ID' => $post_id,
                'post_title' => sanitize_text_field($json_data['product_name'])
            ]);
        }
        if (isset($json_data['short_description']) && !empty($json_data['short_description'])) {
            wp_update_post([
                'ID' => $post_id,
                'post_excerpt' => wp_kses_post($json_data['short_description'])
            ]);
        }

        // Handle images from JSON if provided
        if (isset($json_data['images']) && !empty($json_data['images'])) {
            $image_urls = array_map('trim', explode(',', $json_data['images']));
            $new_image_ids = [];
            foreach ($image_urls as $index => $url) {
                if ($url && filter_var($url, FILTER_VALIDATE_URL)) {
                    $attachment_id = spf_upload_image_from_url($url, $post_id);
                    if ($attachment_id) {
                        $new_image_ids[] = $attachment_id;
                        
                        // Set alt text from JSON
                        $alt_key = 'alt_text_' . ($index + 1);
                        if (isset($json_data[$alt_key]) && !empty($json_data[$alt_key])) {
                            update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($json_data[$alt_key]));
                        }
                        
                        spf_compress_image($attachment_id);
                    }
                }
            }
            
            // Update featured image and gallery
            if (!empty($new_image_ids)) {
                set_post_thumbnail($post_id, $new_image_ids[0]);
                if (count($new_image_ids) > 1) {
                    update_post_meta($post_id, '_product_image_gallery', implode(',', array_slice($new_image_ids, 1)));
                }
            }
        }

        // Handle video from JSON if provided
        if (isset($json_data['video_type']) && !empty($json_data['video_type'])) {
            update_post_meta($post_id, '_astra_video_type', sanitize_text_field($json_data['video_type']));
        }
        if (isset($json_data['video_media_id']) && !empty($json_data['video_media_id'])) {
            update_post_meta($post_id, '_astra_video_media_id', intval($json_data['video_media_id']));
        }
        if (isset($json_data['video_url']) && !empty($json_data['video_url'])) {
            update_post_meta($post_id, '_astra_video_url', esc_url_raw($json_data['video_url']));
        }

        // Generate and save schema markup
        spf_add_schema_markup($post_id, $json_data);
    } else {
        // Generate basic schema if no JSON
        spf_add_schema_markup($post_id, $product_name, $description, $price, $stock ?? 0);
    }

    // ارسال به تلگرام
    spf_send_product_to_telegram($post_id, $product_name, $telegram_description, $main_image_id, $additional_images_ids, $selected_channels);

    // Clear Rank Math cache for this post
    if (function_exists('rank_math_the_content')) {
        delete_post_meta($post_id, '_rank_math_content');
    }

    wp_safe_redirect(admin_url('admin.php?page=spf-custom-product&product_added=1'));
    exit;
}

// پردازش فایل JSON
function spf_process_json_file($file_path) {
    $required_fields = [
        'sku', 'product_name', 'seo_title', 'meta_description', 'permalink', 'focus_keyword',
        'short_description', 'schema', 'images', 'alt_text_1', 'alt_text_2',
        'alt_text_3', 'alt_text_4', 'categories', 'tags', 'internal_links', 'outbound_links',
        'content_length', 'headings', 'keyword_density', 'price', 'stock', 'stock_status',
        'video_type', 'video_media_id', 'video_url' // اضافه کردن فیلدهای ویدیو
    ];

    $json_data = [];
    $content = file_get_contents($file_path);
    if ($content === false) {
        error_log('SPF: Failed to read JSON file at path: ' . $file_path);
        return false;
    }

    $data = json_decode($content, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log('SPF: Invalid JSON format: ' . json_last_error_msg() . ' in file: ' . $file_path);
        return false;
    }

    if (!is_array($data)) {
        error_log('SPF: JSON data is not an array in file: ' . $file_path);
        return false;
    }

    foreach ($data as $key => $value) {
        $json_data[$key] = is_string($value) ? sanitize_text_field($value) : $value;
    }

    // بررسی وجود فیلدهای الزامی
    $missing_fields = [];
    foreach (['product_name', 'price'] as $required_field) {
        if (!isset($json_data[$required_field]) || empty($json_data[$required_field])) {
            $missing_fields[] = $required_field;
        }
    }
    if (!empty($missing_fields)) {
        error_log('SPF: Missing required fields in JSON: ' . implode(', ', $missing_fields));
    }

    // محاسبه چگالی کلمه کلیدی
    if (!empty($json_data['short_description']) && !empty($json_data['focus_keyword'])) {
        $keyword = trim($json_data['focus_keyword']);
        $description = mb_strtolower($json_data['short_description'], 'UTF-8');
        $keyword_count = mb_substr_count($description, mb_strtolower($keyword, 'UTF-8'), 'UTF-8');
        $words = preg_split('/\s+/u', trim($json_data['short_description']), -1, PREG_SPLIT_NO_EMPTY);
        $word_count = count($words);
        $json_data['keyword_density'] = $word_count > 0 ? round(($keyword_count / $word_count) * 100, 2) : 0;
    } else {
        $json_data['keyword_density'] = 0;
    }

    error_log('SPF: JSON processed successfully. Data: ' . json_encode($json_data, JSON_UNESCAPED_UNICODE));
    return $json_data;
}

// AJAX برای JSON
add_action('wp_ajax_spf_process_json', function () {
    check_ajax_referer('spf_process_json_nonce', '_ajax_nonce');
    if (!current_user_can('upload_files')) {
        wp_send_json_error('شما اجازه آپلود فایل ندارید.');
    }
    if (!isset($_FILES['spf_json_upload']) || $_FILES['spf_json_upload']['size'] == 0) {
        wp_send_json_error('هیچ فایلی آپلود نشد.');
    }
    $json_data = spf_process_json_file($_FILES['spf_json_upload']['tmp_name']);
    if ($json_data) {
        wp_send_json_success(array_map(function ($value) {
            return !empty($value);
        }, $json_data));
    }
    wp_send_json_error('فرمت فایل JSON نادرست است یا داده‌های موردنیاز پر نشده‌اند.');
});

// آپلود تصویر از URL
function spf_upload_image_from_url($url, $post_id) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $tmp = download_url($url);
    if (is_wp_error($tmp)) {
        error_log('SPF: Image download error: ' . $tmp->get_error_message());
        return false;
    }
    $file_array = [
        'name' => basename($url),
        'tmp_name' => $tmp
    ];
    $attachment_id = media_handle_sideload($file_array, $post_id);
    if (is_wp_error($attachment_id)) {
        @unlink($tmp);
        error_log('SPF: Image upload error: ' . $attachment_id->get_error_message());
        return false;
    }
    return $attachment_id;
}

// ایجاد واریاسیون‌ها
function create_product_variations($post_id, $attributes, $price, $stock, $color_image_mapping = []) {
    $attr_terms = [];
    
    $color_attribute_name = null;
    foreach ($attributes as $name => $data) {
        $terms = wp_get_post_terms($post_id, $name, ['fields' => 'slugs']);
        if ($terms) {
            $attr_terms[$name] = $terms;
            
            // بررسی اینکه آیا این ویژگی رنگ است
            $attribute_obj = wc_get_attribute(wc_attribute_taxonomy_id_by_name($name));
            if ($attribute_obj) {
                $attr_label = $attribute_obj->name;
                if (strpos($attr_label, 'رنگ') !== false || 
                    strpos($attr_label, 'color') !== false || 
                    strpos($attr_label, 'rang') !== false ||
                    strpos(strtolower($attr_label), 'color') !== false) {
                    $color_attribute_name = $name;
                }
            }
        }
    }
    
    $combinations = generate_combinations($attr_terms);
    
    foreach ($combinations as $combination) {
        $variation_id = wp_insert_post([
            'post_title' => 'واریاسیون: ' . implode(' - ', array_values($combination)),
            'post_status' => 'publish',
            'post_parent' => $post_id,
            'post_type' => 'product_variation'
        ]);
        
        foreach ($combination as $name => $slug) {
            update_post_meta($variation_id, 'attribute_' . $name, $slug);
        }
        
        update_post_meta($variation_id, '_regular_price', $price);
        update_post_meta($variation_id, '_price', $price);
        update_post_meta($variation_id, '_stock', $stock);
        update_post_meta($variation_id, '_stock_status', $stock > 0 ? 'instock' : 'outofstock');
        update_post_meta($variation_id, '_manage_stock', 'yes');
        
        if ($color_attribute_name && isset($combination[$color_attribute_name]) && !empty($color_image_mapping)) {
            $variation_color_slug = $combination[$color_attribute_name];
            
            // دریافت نام واقعی term از slug
            $term = get_term_by('slug', $variation_color_slug, $color_attribute_name);
            
            if ($term && !is_wp_error($term)) {
                $variation_color_name = $term->name;
                
                // جستجو در نقشه‌برداری برای یافتن تصویر مرتبط با این رنگ
                foreach ($color_image_mapping as $image_id => $colors) {
                    if (is_array($colors)) {
                        // مقایسه با نام term (نه slug)
                        foreach ($colors as $color) {
                            // مقایسه با trim برای حذف فاصله‌های اضافی
                            if (trim($color) === trim($variation_color_name)) {
                                // اختصاص تصویر به واریاسیون
                                update_post_meta($variation_id, '_thumbnail_id', intval($image_id));
                                break 2; // خروج از هر دو حلقه
                            }
                        }
                    }
                }
            }
        }
    }
}

// تولید ترکیب‌های ویژگی
function generate_combinations($arrays) {
    $result = [[]];
    foreach ($arrays as $key => $values) {
        $tmp = [];
        foreach ($result as $item) {
            foreach ($values as $value) {
                $tmp[] = array_merge($item, [$key => $value]);
            }
        }
        $result = $tmp;
    }
    return $result;
}

// compress image
function spf_compress_image($attachment_id) {
    $file = get_attached_file($attachment_id);
    if (!$file || !file_exists($file)) {
        error_log('SPF: Image file not found for attachment ID: ' . $attachment_id);
        return false;
    }
    
    $editor = wp_get_image_editor($file);
    if (!is_wp_error($editor)) {
        $editor->set_quality(80);
        $saved = $editor->save($file);
        if (!is_wp_error($saved)) {
            wp_update_attachment_metadata($attachment_id, wp_generate_attachment_metadata($attachment_id, $file));
            error_log('SPF: Image compressed successfully for attachment ID: ' . $attachment_id);
            return true;
        } else {
            error_log('SPF: Error saving compressed image: ' . $saved->get_error_message());
        }
    } else {
        error_log('SPF: Error getting image editor: ' . $editor->get_error_message());
    }
    return false;
}
