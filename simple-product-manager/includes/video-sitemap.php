<?php
/**
 * Video Sitemap Generator
 * 
 * تولید XML Sitemap برای ویدیوهای محصول
 * برای بهینه‌سازی درفهم‌پذیری ویدیو توسط Google
 * 
 * @package Simple_Product_Manager
 */

if (!defined('ABSPATH')) {
    exit;
}

// اضافه کردن rewrite rule برای video-sitemap.xml
add_action('init', 'spf_register_video_sitemap_rewrite', 1);
function spf_register_video_sitemap_rewrite() {
    add_rewrite_rule('^video-sitemap\.xml$', 'index.php?spf_video_sitemap=1', 'top');
}

// رجیستر کردن query var
add_filter('query_vars', function($vars) {
    $vars[] = 'spf_video_sitemap';
    return $vars;
});

// مدیریت درخواست video-sitemap.xml
add_action('template_redirect', function() {
    if (get_query_var('spf_video_sitemap') == 1) {
        header('Content-Type: application/xml; charset=UTF-8');
        
        $products = get_posts([
            'post_type' => 'product',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'meta_query' => [
                [
                    'key' => '_astra_video_type',
                    'compare' => 'EXISTS'
                ]
            ]
        ]);
        
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
        echo '         xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
        
        foreach ($products as $product) {
            $video_type = get_post_meta($product->ID, '_astra_video_type', true);
            
            if (!$video_type) {
                continue;
            }
            
            $video_url = '';
            $video_title = '';
            $video_description = '';
            $video_thumbnail = '';
            $video_duration = '';
            
            // دریافت اطلاعات ویدیو
            if ($video_type === 'media') {
                $video_media_id = get_post_meta($product->ID, '_astra_video_media_id', true);
                if ($video_media_id) {
                    $video_url = wp_get_attachment_url($video_media_id);
                    $video_thumbnail = wp_get_attachment_image_url($video_media_id, 'medium');
                }
            } else {
                $video_url = get_post_meta($product->ID, '_astra_video_url', true);
                
                // استخراج thumbnail از YouTube
                if (strpos($video_url, 'youtube.com') !== false || strpos($video_url, 'youtu.be') !== false) {
                    preg_match('/(?:youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $video_url, $matches);
                    if (!empty($matches[1])) {
                        $video_thumbnail = 'https://img.youtube.com/vi/' . $matches[1] . '/maxresdefault.jpg';
                        $video_url = 'https://www.youtube.com/watch?v=' . $matches[1];
                    }
                }
            }
            
            if (empty($video_url)) {
                continue;
            }
            
            // دریافت اطلاعات محصول برای عنوان و توضیح
            $video_title = get_the_title($product->ID);
            $video_description = wp_strip_all_tags(get_the_excerpt($product->ID)) ?: substr(wp_strip_all_tags($product->post_content), 0, 300);
            
            // اگر thumbnail موجود نیست، از تصویر محصول استفاده کن
            if (empty($video_thumbnail)) {
                $video_thumbnail = get_the_post_thumbnail_url($product->ID, 'medium');
            }
            
            // اضافه کردن URL
            echo '  <url>' . "\n";
            echo '    <loc>' . esc_url(get_permalink($product->ID)) . '</loc>' . "\n";
            
            // اضافه کردن ویدیو
            echo '    <video:video>' . "\n";
            echo '      <video:thumbnail_loc>' . esc_url($video_thumbnail) . '</video:thumbnail_loc>' . "\n";
            echo '      <video:title>' . esc_xml($video_title) . '</video:title>' . "\n";
            echo '      <video:description>' . esc_xml($video_description) . '</video:description>' . "\n";
            
            // افزودن contentUrl اگر ویدیو مستقیم است
            if ($video_type === 'media' || preg_match('/\.(mp4|webm|ogg)$/i', $video_url)) {
                echo '      <video:content_loc>' . esc_url($video_url) . '</video:content_loc>' . "\n";
            }
            
            // افزودن playerUrl برای ویدیوهای خارجی
            if ($video_type === 'external') {
                echo '      <video:player_loc>' . esc_url($video_url) . '</video:player_loc>' . "\n";
            }
            
            echo '      <video:publication_date>' . esc_xml(get_the_date('c', $product->ID)) . '</video:publication_date>' . "\n";
            echo '    </video:video>' . "\n";
            echo '  </url>' . "\n";
        }
        
        echo '</urlset>';
        exit;
    }
});

// تابع helper برای escape کردن XML
if (!function_exists('esc_xml')) {
    function esc_xml($string) {
        return htmlspecialchars($string, ENT_XML1, 'UTF-8');
    }
}

// افزودن لینک sitemap به robots.txt
add_action('do_robotstxt', function(&$output) {
    $output .= "Sitemap: " . esc_url(home_url('/video-sitemap.xml')) . "\n";
}, 1000);

// اضافه کردن لینک sitemap به wp_head
add_action('wp_head', function() {
    echo '<link rel="sitemap" type="application/xml" title="Video Sitemap" href="' . esc_url(home_url('/video-sitemap.xml')) . '" />' . "\n";
});
