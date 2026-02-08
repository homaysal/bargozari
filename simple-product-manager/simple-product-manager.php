<?php
/*
Plugin Name: بارگذاری سریع
Description: افزونه‌ای برای ایجاد و ویرایش محصولات ساده و متغیر با ویژگی‌های دلخواه، مدیریت قیمت، دسته‌بندی، ارسال به تلگرام و بهینه‌سازی سئو با آپلود JSON.
Version: 3.3.0
Author: hashemipy
*/

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

// بررسی فعال بودن ووکامرس
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', 'spf_woocommerce_inactive_notice');
    return;
}

function spf_woocommerce_inactive_notice() {
    echo '<div class="error"><p>افزونه بارگذاری سریع نیازمند فعال بودن ووکامرس است.</p></div>';
}

// تابع تبدیل اعداد فارسی به انگلیسی
function spf_convert_persian_to_english($string) {
    $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    return str_replace($persian, $english, $string);
}

register_activation_hook(__FILE__, 'spf_plugin_activate');
function spf_plugin_activate() {
    // بارگذاری فایل video-sitemap برای رجیستر کردن rewrite rules
    require_once plugin_dir_path(__FILE__) . 'includes/video-sitemap.php';
    // flush کردن rewrite rules
    flush_rewrite_rules();
}

register_deactivation_hook(__FILE__, 'spf_plugin_deactivate');
function spf_plugin_deactivate() {
    flush_rewrite_rules();
}

// بارگذاری فایل‌های اضافی
require_once plugin_dir_path(__FILE__) . 'includes/admin-styles.php';
require_once plugin_dir_path(__FILE__) . 'includes/settings.php';
require_once plugin_dir_path(__FILE__) . 'includes/product-form.php';
require_once plugin_dir_path(__FILE__) . 'includes/product-edit.php';
require_once plugin_dir_path(__FILE__) . 'includes/product-handler.php';
require_once plugin_dir_path(__FILE__) . 'includes/schema-seo.php';
require_once plugin_dir_path(__FILE__) . 'includes/video-sitemap.php';
require_once plugin_dir_path(__FILE__) . 'includes/telegram.php';
require_once plugin_dir_path(__FILE__) . 'includes/ajax-handlers.php';
