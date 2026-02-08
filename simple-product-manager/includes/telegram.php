<?php
/**
 * Telegram Integration
 * 
 * ارسال محصولات به کانال‌های تلگرام
 * 
 * @package Simple_Product_Manager
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}


// ارسال به تلگرام
function spf_send_product_to_telegram($post_id, $product_name, $telegram_description, $main_image_id, $additional_images_ids, $selected_channels) {
    if (empty($selected_channels)) {
        error_log('SPF: No Telegram channels selected.');
        return false;
    }

    $bot_token = get_option('spf_telegram_bot_token');
    if (empty($bot_token)) {
        error_log('SPF: Telegram bot token is empty.');
        return false;
    }

    $message = "<b>" . esc_html($product_name) . "</b>\n";
    $message .= "کد محصول: " . esc_html(get_post_meta($post_id, '_sku', true)) . "\n\n";
    $message .= wp_strip_all_tags($telegram_description) . "\n\n";
    $message .= "🔗 <a href='" . esc_url(get_permalink($post_id)) . "'>خرید مستقیم از سایت</a>";

    if ($admin_id = get_option('spf_admin_id')) {
        $message .= "\n\nارتباط: " . (strpos($admin_id, '@') === 0 ? '' : '@') . esc_html($admin_id);
    }
    if ($instagram_link = get_option('spf_instagram_link')) {
        $message .= "\n\n📸 <a href='" . esc_url($instagram_link) . "'>اینستاگرام</a>";
    }
    $message = mb_substr($message, 0, 1000, 'UTF-8');

    $media = [];
    if ($main_image_id && $url = wp_get_attachment_url($main_image_id)) {
        $media[] = [
            'type' => 'photo',
            'media' => $url,
            'caption' => $message,
            'parse_mode' => 'HTML'
        ];
    }
    foreach ($additional_images_ids as $id) {
        if ($url = wp_get_attachment_url($id)) {
            $media[] = [
                'type' => 'photo',
                'media' => $url
            ];
        }
    }

    foreach ($selected_channels as $chat_id) {
        $chat_id = trim($chat_id);
        if (count($media) > 1) {
            $media_chunks = array_chunk($media, 10);
            foreach ($media_chunks as $index => $chunk) {
                $chunk_data = $chunk;
                if ($index > 0) {
                    unset($chunk_data[0]['caption']);
                    unset($chunk_data[0]['parse_mode']);
                }
                $response = wp_remote_post("https://api.telegram.org/bot$bot_token/sendMediaGroup", [
                    'body' => [
                        'chat_id' => $chat_id,
                        'media' => json_encode($chunk_data)
                    ],
                    'timeout' => 45
                ]);
                if (is_wp_error($response)) {
                    error_log('SPF: Telegram sendMediaGroup error: ' . $response->get_error_message());
                }
            }
        } elseif ($media) {
            $response = wp_remote_post("https://api.telegram.org/bot$bot_token/sendPhoto", [
                'body' => [
                    'chat_id' => $chat_id,
                    'photo' => $media[0]['media'],
                    'caption' => $media[0]['caption'],
                    'parse_mode' => 'HTML'
                ],
                'timeout' => 45
            ]);
            if (is_wp_error($response)) {
                error_log('SPF: Telegram sendPhoto error: ' . $response->get_error_message());
            }
        }
    }
    return true;
}

// Hook برای ارسال اتوماتیک به تلگرام زمانی که محصول منتشر می‌شود
add_action('transition_post_status', function($new_status, $old_status, $post) {
    // فقط برای محصولات
    if ($post->post_type !== 'product') {
        return;
    }
    
    // فقط زمانی که وضعیت از غیر منتشر به منتشر تغییر کند
    if ($new_status !== 'publish' || $old_status === 'publish') {
        return;
    }
    
    // بررسی اینکه آیا محصول از طریق افزونه ما ساخته شده
    $sent_to_telegram = get_post_meta($post->ID, '_spf_sent_to_telegram', true);
    if ($sent_to_telegram === 'yes') {
        // قبلاً ارسال شده
        return;
    }
    
    // دریافت اطلاعات محصول
    $product_name = get_the_title($post->ID);
    $telegram_description = get_post_meta($post->ID, '_spf_telegram_description', true);
    
    // اگر توضیحات تلگرام وجود ندارد، از توضیحات کوتاه محصول استفاده کن
    if (empty($telegram_description)) {
        $telegram_description = get_the_excerpt($post->ID);
    }
    
    // دریافت تصاویر
    $main_image_id = get_post_thumbnail_id($post->ID);
    $gallery_ids_string = get_post_meta($post->ID, '_product_image_gallery', true);
    $additional_images_ids = !empty($gallery_ids_string) ? array_filter(explode(',', $gallery_ids_string)) : [];
    
    // دریافت کانال‌های انتخاب شده (اگر ذخیره شده باشند)
    $selected_channels = get_post_meta($post->ID, '_spf_selected_channels', true);
    
    // اگر کانالی ذخیره نشده، از تمام کانال‌های تنظیم شده استفاده کن
    if (empty($selected_channels)) {
        $all_channels = get_option('spf_telegram_chat_ids', '');
        $selected_channels = array_filter(array_map('trim', preg_split('/\s+/', $all_channels)));
    }
    
    // ارسال به تلگرام
    if (!empty($selected_channels)) {
        $sent = spf_send_product_to_telegram(
            $post->ID,
            $product_name,
            $telegram_description,
            $main_image_id,
            $additional_images_ids,
            $selected_channels
        );
        
        if ($sent) {
            // علامت‌گذاری که محصول ارسال شده
            update_post_meta($post->ID, '_spf_sent_to_telegram', 'yes');
            error_log('SPF: Product ID ' . $post->ID . ' automatically sent to Telegram on publish.');
        }
    }
}, 10, 3);

// فیلتر برای نمایش پیام موفقیت یا خطا پس از انتشار
add_action('admin_notices', function() {
    global $post;
    if (!$post || $post->post_type !== 'product') {
        return;
    }
    
    // بررسی وضعیت ارسال به تلگرام
    $sent_to_telegram = get_post_meta($post->ID, '_spf_sent_to_telegram', true);
    
    if (isset($_GET['message']) && $_GET['message'] == 1 && $sent_to_telegram === 'yes') {
        echo '<div class="notice notice-success is-dismissible"><p>محصول با موفقیت منتشر و به کانال‌های تلگرام ارسال شد! ✓</p></div>';
    } elseif (isset($_GET['message']) && $_GET['message'] == 1 && $sent_to_telegram !== 'yes') {
        echo '<div class="notice notice-warning is-dismissible"><p>محصول منتشر شد اما به تلگرام ارسال نشد. لطفاً تنظیمات تلگرام را بررسی کنید.</p></div>';
    }
});
