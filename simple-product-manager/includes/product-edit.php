<?php
/**
 * Product Edit Page
 * 
 * صفحه ویرایش محصولات موجود
 * 
 * @package Simple_Product_Manager
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}


// نمایش صفحه اصلاح محصولات
function spf_display_edit_products_page() {
    $products = get_posts([
        'post_type' => 'product',
        'posts_per_page' => -1,
        'post_status' => 'publish',
    ]);

    $selected_product_id = isset($_POST['spf_product_id'], $_POST['spf_load_product']) ? intval($_POST['spf_product_id']) : 0;
    $product = $selected_product_id ? wc_get_product($selected_product_id) : null;
    $product_type = $product ? $product->get_type() : '';
    $price = $product ? get_post_meta($selected_product_id, '_regular_price', true) : '';
    $stock = $product ? get_post_meta($selected_product_id, '_stock', true) : '';
    $quantity_options = $product && $product_type === 'simple' ? get_post_meta($selected_product_id, '_quantity_options', true) : '';
    $min_quantity = $product && $product_type === 'simple' ? get_post_meta($selected_product_id, '_min_quantity', true) : '';
    $current_categories = $product ? wp_get_post_terms($selected_product_id, 'product_cat', ['fields' => 'ids']) : [];
    $product_cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
    $site_description = $product ? get_post($selected_product_id)->post_content : '';

    if (isset($_POST['spf_submit_edit_product'], $_POST['spf_edit_product_nonce']) && wp_verify_nonce($_POST['spf_edit_product_nonce'], 'spf_edit_product_form')) {
        spf_handle_edit_product_submission();
    }
    ?>
    <div class="wrap">
        <h1>اصلاح محصولات</h1>
        <form method="post" action="" enctype="multipart/form-data">
            <table class="form-table">
                <tr>
                    <th><label for="spf_product_id">انتخاب محصول:</label></th>
                    <td>
                        <select id="spf_product_id" name="spf_product_id" class="spf-select-field">
                            <option value="">یک محصول انتخاب کنید</option>
                            <?php foreach ($products as $prod) : ?>
                                <option value="<?php echo esc_attr($prod->ID); ?>" <?php selected($selected_product_id, $prod->ID); ?>>
                                    <?php echo esc_html($prod->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" name="spf_load_product" class="button">نمایش</button>
                    </td>
                </tr>
                <?php if ($product) : ?>
                    <tr>
                        <th><label>نوع محصول:</label></th>
                        <td>
                            <input type="text" value="<?php echo $product_type === 'simple' ? 'ساده' : 'متغیر'; ?>" disabled style="width:400px; padding:5px;" />
                        </td>
                    </tr>
                    <tr>
                        <th><label for="spf_product_category">دسته‌بندی محصول:</label></th>
                        <td>
                            <select id="spf_product_category" name="spf_product_category" class="spf-select-field">
                                <option value="">انتخاب کنید</option>
                                <?php foreach ($product_cats as $cat) : ?>
                                    <option value="<?php echo esc_attr($cat->term_id); ?>" <?php selected(in_array($cat->term_id, $current_categories), true); ?>>
                                        <?php echo esc_html($cat->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="spf_json_upload">آپلود فایل JSON سئو:</label></th>
                        <td>
                            <div id="spf_json_upload_dropzone" style="border: 2px solid #0073aa; background: #f8f9fa; padding: 20px; text-align: center; cursor: pointer; width: 400px; box-sizing: border-box;">
                                <p>فایل JSON را اینجا بکشید یا کلیک کنید</p>
                                <p style="font-size: 12px; color: #555; margin-top: 10px;">فقط فیلدهای موجود در فایل JSON به‌روزرسانی می‌شوند (تصاویر بدون فیلد images حفظ می‌شوند).</p>
                            </div>
                            <input type="file" id="spf_json_upload" name="spf_json_upload" accept=".json" style="display:none;" />
                            <div id="spf_json_validation_box"></div>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="spf_site_description">توضیحات محصول سایت:</label></th>
                        <td>
                            <textarea id="spf_site_description" name="spf_site_description" style="width:400px; height:100px;"><?php echo esc_textarea($site_description); ?></textarea>
                            <p>این توضیحات فقط برای سایت استفاده می‌شود و جایگزین توضیحات JSON می‌شود.</p>
                        </td>
                    </tr>
                    <?php if ($product_type === 'simple') : ?>
                        <tr>
                            <th><label for="spf_quantity_options">گزینه‌های تعداد:</label></th>
                            <td>
                                <input type="text" id="spf_quantity_options" name="spf_quantity_options" value="<?php echo esc_attr($quantity_options); ?>" placeholder="مثال: 4.8.12" style="width:400px;" />
                                <p>مقادیر را با نقطه جدا کنید.</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="spf_min_quantity">حداقل تعداد خرید:</label></th>
                            <td>
                                <input type="number" id="spf_min_quantity" name="spf_min_quantity" value="<?php echo esc_attr($min_quantity); ?>" min="1" style="width:100px;" />
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th><label for="spf_price">قیمت:</label></th>
                        <td>
                            <input type="number" id="spf_price" name="spf_price" value="<?php echo esc_attr($price); ?>" step="0.01" style="width:150px;" />
                        </td>
                    </tr>
                    <tr>
                        <th><label for="spf_stock">موجودی کل:</label></th>
                        <td>
                            <input type="number" id="spf_stock" name="spf_stock" value="<?php echo esc_attr($stock); ?>" style="width:150px;" />
                        </td>
                    </tr>
                <?php endif; ?>
            </table>
            <?php if ($product) : ?>
                <p class="submit">
                    <?php wp_nonce_field('spf_edit_product_form', 'spf_edit_product_nonce'); ?>
                    <input type="submit" name="spf_submit_edit_product" class="button-primary" value="به‌روزرسانی محصول" />
                </p>
            <?php endif; ?>
        </form>
    </div>

    <script>
    jQuery(document).ready(function($){
        // آپلود JSON
        function setupJsonUpload() {
            var dropzone = $('#spf_json_upload_dropzone');
            var input = $('#spf_json_upload');
            var validationBox = $('#spf_json_validation_box');

            dropzone.on('click', function(e) {
                e.preventDefault();
                input.click();
            });

            dropzone.on('dragover', function(e) {
                e.preventDefault();
                $(this).css('background', '#e3f0ff');
            });
            dropzone.on('dragleave', function(e) {
                e.preventDefault();
                $(this).css('background', '#f8f9fa');
            });
            dropzone.on('drop', function(e) {
                e.preventDefault();
                $(this).css('background', '#f8f9fa');
                var files = e.originalEvent.dataTransfer.files;
                if (files.length) {
                    input.prop('files', files).trigger('change');
                }
            });

            input.on('change', function() {
                if (!this.files.length) return;
                var formData = new FormData();
                formData.append('spf_json_upload', this.files[0]);
                formData.append('action', 'spf_process_json');
                formData.append('_ajax_nonce', '<?php echo wp_create_nonce('spf_process_json_nonce'); ?>');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        if (response.success) {
                            var html = '<strong>وضعیت فیلدهای JSON:</strong><br>';
                            $.each(response.data, function(key, value) {
                                html += '<div class="spf-field-status ' + (value ? 'valid' : 'invalid') + '">' + key + ': ' + (value ? 'پر شده' : 'خالی') + '</div>';
                            });
                            validationBox.html(html);
                            validationBox.removeClass('invalid').addClass('valid');
                        } else {
                            validationBox.html('خطا: ' + response.data);
                            validationBox.removeClass('valid').addClass('invalid');
                        }
                    },
                    error: function() {
                        validationBox.html('خطا در ارتباط با سرور.');
                        validationBox.removeClass('valid').addClass('invalid');
                    }
                });
            });
        }

        setupJsonUpload();
    });
    </script>
    <?php
}

// پردازش ویرایش محصول
function spf_handle_edit_product_submission() {
    $product_id = isset($_POST['spf_product_id']) ? intval($_POST['spf_product_id']) : 0;
    $product = wc_get_product($product_id);
    if (!$product) {
        echo '<div class="error"><p>محصول معتبر نیست.</p></div>';
        return;
    }

    $product_type = $product->get_type();
    $product_category = isset($_POST['spf_product_category']) ? intval($_POST['spf_product_category']) : 0;
    $price = isset($_POST['spf_price']) && $_POST['spf_price'] !== '' ? floatval(spf_convert_persian_to_english($_POST['spf_price'])) : null;
    $stock = isset($_POST['spf_stock']) && $_POST['spf_stock'] !== '' ? intval(spf_convert_persian_to_english($_POST['spf_stock'])) : null;
    $quantity_options = isset($_POST['spf_quantity_options']) ? sanitize_text_field(spf_convert_persian_to_english($_POST['spf_quantity_options'])) : null;
    $min_quantity = isset($_POST['spf_min_quantity']) ? intval(spf_convert_persian_to_english($_POST['spf_min_quantity'])) : null;
    $site_description = isset($_POST['spf_site_description']) ? wp_kses_post($_POST['spf_site_description']) : '';

    // پردازش فایل JSON
    $json_data = null;
    if (isset($_FILES['spf_json_upload']) && $_FILES['spf_json_upload']['size'] > 0) {
        $json_data = spf_process_json_file($_FILES['spf_json_upload']['tmp_name']);
        if ($json_data) {
            spf_add_schema_markup($product_id, $json_data);
        } else {
            echo '<div class="error"><p>فایل JSON نامعتبر است.</p></div>';
            return;
        }
    } else {
        // اگر JSON آپلود نشده باشد، اسکیمای موجود را به‌روزرسانی می‌کنیم
        $existing_schema = get_post_meta($product_id, '_schema_markup', true);
        if ($existing_schema) {
            $schema = json_decode($existing_schema, true);
            if ($schema) {
                // به‌روزرسانی فیلدهای ضروری
                $schema['name'] = get_the_title($product_id);
                $schema['description'] = !empty($site_description) ? wp_strip_all_tags($site_description) : $schema['description'];
                $schema['sku'] = get_post_meta($product_id, '_sku', true) ?: 'KH' . $product_id;
                if ($price !== null) {
                    $schema['offers']['price'] = esc_js($price);
                }
                if ($stock !== null) {
                    $schema['offers']['availability'] = $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';
                }
                update_post_meta($product_id, '_schema_markup', json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }
        }
    }

    // به‌روزرسانی دسته‌بندی
    if ($product_category) {
        wp_set_object_terms($product_id, $product_category, 'product_cat');
    }

    // به‌روزرسانی توضیحات محصول سایت
    if (!empty($site_description)) {
        wp_update_post([
            'ID' => $product_id,
            'post_content' => $site_description
        ]);
    }

    // به‌روزرسانی از طریق JSON (به جز توضیحات)
    if ($json_data) {
        // به‌روزرسانی پست
        if (isset($json_data['product_name']) && !empty($json_data['product_name'])) {
            wp_update_post([
                'ID' => $product_id,
                'post_title' => sanitize_text_field($json_data['product_name']),
                'post_name' => sanitize_title($json_data['permalink'] ?: $json_data['product_name'])
            ]);
        }
        if (isset($json_data['short_description']) && !empty($json_data['short_description'])) {
            wp_update_post([
                'ID' => $product_id,
                'post_excerpt' => wp_kses_post($json_data['short_description'])
            ]);
        }

        // به‌روزرسانی متادیتا
        $meta_fields = [
            'sku' => '_sku',
            'seo_title' => 'rank_math_title',
            'meta_description' => 'rank_math_description',
            'focus_keyword' => 'rank_math_focus_keyword',
            'internal_links' => '_internal_links',
            'outbound_links' => '_outbound_links',
            'content_length' => '_content_length',
            'headings' => '_headings',
            'keyword_density' => '_keyword_density',
            'search_console_status' => '_search_console_status',
            'sitemap_status' => '_sitemap_status',
            'indexing_status' => '_indexing_status'
        ];
        foreach ($meta_fields as $json_key => $meta_key) {
            if (isset($json_data[$json_key]) && $json_data[$json_key] !== '') {
                update_post_meta($product_id, $meta_key, sanitize_text_field($json_data[$json_key]));
            }
        }

        // به‌روزرسانی دسته‌بندی‌ها و تگ‌ها
        if (!empty($json_data['categories'])) {
            wp_set_object_terms($product_id, explode(',', $json_data['categories']), 'product_cat', true);
        }
        if (!empty($json_data['tags'])) {
            wp_set_object_terms($product_id, explode(',', $json_data['tags']), 'product_tag');
        }

        // به‌روزرسانی تصاویر فقط در صورت وجود فیلد images
        if (!empty($json_data['images'])) {
            $image_ids = [];
            foreach (explode(',', $json_data['images']) as $index => $url) {
                if ($url = trim($url)) {
                    $attachment_id = spf_upload_image_from_url($url, $product_id);
                    if ($attachment_id) {
                        $image_ids[] = $attachment_id;
                        if (!empty($json_data['alt_text_' . ($index + 1)])) {
                            update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($json_data['alt_text_' . ($index + 1)]));
                        }
                        spf_compress_image($attachment_id);
                    }
                }
            }
            if ($image_ids) {
                set_post_thumbnail($product_id, $image_ids[0]);
                if (count($image_ids) > 1) {
                    update_post_meta($product_id, '_product_image_gallery', implode(',', array_slice($image_ids, 1)));
                }
            }
        }

        // به‌روزرسانی متن جایگزین تصاویر موجود
        if (isset($json_data['alt_text_1']) && $json_data['alt_text_1'] !== '') {
            $thumbnail_id = get_post_thumbnail_id($product_id);
            if ($thumbnail_id) {
                update_post_meta($thumbnail_id, '_wp_attachment_image_alt', sanitize_text_field($json_data['alt_text_1']));
            }
        }
        $gallery_ids = explode(',', get_post_meta($product_id, '_product_image_gallery', true));
        foreach ($gallery_ids as $index => $gallery_id) {
            $alt_key = 'alt_text_' . ($index + 2);
            if (isset($json_data[$alt_key]) && $json_data[$alt_key] !== '' && $gallery_id) {
                update_post_meta($gallery_id, '_wp_attachment_image_alt', sanitize_text_field($json_data[$alt_key]));
            }
        }

        // به‌روزرسانی قیمت و موجودی از JSON
        if (isset($json_data['price']) && $json_data['price'] !== '') {
            $price = floatval(spf_convert_persian_to_english($json_data['price']));
        }
        if (isset($json_data['stock']) && $json_data['stock'] !== '') {
            $stock = intval(spf_convert_persian_to_english($json_data['stock']));
        }
        if (isset($json_data['stock_status']) && $json_data['stock_status'] !== '') {
            update_post_meta($product_id, '_stock_status', $json_data['stock_status']);
        }
    }

    // به‌روزرسانی از طریق فرم
    if ($price !== null) {
        if ($price < 0) {
            echo '<div class="error"><p>قیمت نمی‌ Can\'t be negative.</p></div>';
            return;
        }
        update_post_meta($product_id, '_regular_price', $price);
        update_post_meta($product_id, '_price', $price);
    }

    if ($stock !== null) {
        update_post_meta($product_id, '_stock', $stock);
        update_post_meta($product_id, '_stock_status', $stock > 0 ? 'instock' : 'outofstock');
        update_post_meta($product_id, '_manage_stock', 'yes');
    }

    if ($product_type === 'simple') {
        if ($quantity_options !== null) {
            update_post_meta($product_id, '_quantity_options', $quantity_options);
        }
        if ($min_quantity !== null) {
            if ($min_quantity < 1) {
                echo '<div class="error"><p>حداقل تعداد خرید باید حداقل 1 باشد.</p></div>';
                return;
            }
            update_post_meta($product_id, '_min_quantity', $min_quantity);
        }
    }

    // به‌روزرسانی واریاسیون‌ها برای محصولات متغیر
    if ($product_type === 'variable' && ($price !== null || $stock !== null)) {
        $variations = $product->get_available_variations();
        foreach ($variations as $variation) {
            $variation_id = $variation['variation_id'];
            if ($price !== null) {
                update_post_meta($variation_id, '_regular_price', $price);
                update_post_meta($variation_id, '_price', $price);
            }
            if ($stock !== null) {
                update_post_meta($variation_id, '_stock', $stock);
                update_post_meta($variation_id, '_stock_status', $stock > 0 ? 'instock' : 'outofstock');
                update_post_meta($variation_id, '_manage_stock', 'yes');
            }
        }
    }

    echo '<div class="updated"><p>محصول با موفقیت به‌روزرسانی شد!</p></div>';
}


// TODO: کپی کردن محتوای خطوط 2877-3270
