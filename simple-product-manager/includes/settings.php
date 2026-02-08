<?php
/**
 * Settings Page
 * 
 * صفحات تنظیمات اصلی و تنظیمات پرامپت
 * 
 * @package Simple_Product_Manager
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}


// ایجاد منوی افزونه و تنظیمات
function spf_create_menu_page() {
    add_menu_page(
        'افزودودن محصول سفارشی',
        'بارگذاری سریع',
        'manage_options',
        'spf-custom-product',
        'spf_display_product_form',
        'dashicons-upload',
        56
    );

    add_submenu_page(
        'spf-custom-product',
        'تنظیمات بارگذاری سریع',
        'تنظیمات',
        'manage_options',
        'spf-settings',
        'spf_display_settings_page'
    );

    add_submenu_page(
        'spf-custom-product',
        'تنظیمات پرامپت',
        'تنظیمات پرامپت',
        'manage_options',
        'spf-prompt-settings',
        'spf_display_prompt_settings_page'
    );

    add_submenu_page(
        'spf-custom-product',
        'اصلاح محصولات',
        'اصلاح محصولات',
        'manage_options',
        'spf-edit-products',
        'spf_display_edit_products_page'
    );
}
add_action('admin_menu', 'spf_create_menu_page');

function spf_register_settings() {
    register_setting('spf_settings_group', 'spf_telegram_bot_token', 'sanitize_text_field');
    register_setting('spf_settings_group', 'spf_telegram_chat_ids', 'sanitize_text_field');
    register_setting('spf_settings_group', 'spf_admin_id', 'sanitize_text_field');
    register_setting('spf_settings_group', 'spf_instagram_link', 'sanitize_text_field');
    register_setting('spf_settings_group', 'spf_grok_api_key', 'sanitize_text_field');

    register_setting('spf_prompt_settings_group', 'spf_prompt_settings', 'spf_sanitize_prompt_settings');

    add_settings_section('spf_settings_section', '', null, 'spf-settings');

    add_settings_field(
        'spf_telegram_bot_token',
        'توکن ربات تلگرام:',
        'spf_telegram_bot_token_callback',
        'spf-settings',
        'spf_settings_section'
    );

    add_settings_field(
        'spf_telegram_chat_ids',
        'شناسه کانال‌های تلگرام:',
        'spf_telegram_chat_ids_callback',
        'spf-settings',
        'spf_settings_section'
    );

    add_settings_field(
        'spf_admin_id',
        'شناسه ادمین:',
        'spf_admin_id_callback',
        'spf-settings',
        'spf_settings_section'
    );

    add_settings_field(
        'spf_instagram_link',
        'لینک اینستاگرام:',
        'spf_instagram_link_callback',
        'spf-settings',
        'spf_settings_section'
    );

    add_settings_field(
        'spf_grok_api_key',
        'کلید API گروک (Grok):',
        'spf_grok_api_key_callback',
        'spf-settings',
        'spf_settings_section'
    );
}
add_action('admin_init', 'spf_register_settings');

function spf_sanitize_prompt_settings($input) {
    $sanitized = [];
    
    $sanitized['store_name'] = sanitize_text_field($input['store_name'] ?? 'خوشتیپ کوچولو');
    $sanitized['store_url'] = esc_url_raw($input['store_url'] ?? 'https://khoshtipkocholo.ir');
    $sanitized['street_address'] = sanitize_text_field($input['street_address'] ?? '17 Shahrivar, Axon Passage, Floor +2, Unit 83');
    $sanitized['city'] = sanitize_text_field($input['city'] ?? 'Mashhad');
    $sanitized['postal_code'] = sanitize_text_field($input['postal_code'] ?? '9175778523');
    $sanitized['phone'] = sanitize_text_field($input['phone'] ?? '+989222806179');
    $sanitized['price_range'] = sanitize_text_field($input['price_range'] ?? '$$');
    $sanitized['shipping_cost'] = sanitize_text_field($input['shipping_cost'] ?? '450000');
    $sanitized['shipping_days_min'] = absint($input['shipping_days_min'] ?? 1);
    $sanitized['shipping_days_max'] = absint($input['shipping_days_max'] ?? 2);
    $sanitized['return_days'] = absint($input['return_days'] ?? 2);
    $sanitized['default_stock'] = absint($input['default_stock'] ?? 100);
    $sanitized['content_word_count'] = sanitize_text_field($input['content_word_count'] ?? '2000-3000');
    $sanitized['greeting_header'] = sanitize_textarea_field($input['greeting_header'] ?? 'سلام، گراک');
    $sanitized['intro_description'] = sanitize_textarea_field($input['intro_description'] ?? 'لطفاً برای یک محصول محتوای سئو و اطلاعات با کیفیت بالا تولید کنید.');
    $sanitized['target_audience'] = sanitize_textarea_field($input['target_audience'] ?? 'محتوا باید صمیمی، جذاب و مناسب والدینی باشد که دنبال محصولات کودک مثل لباس، کفش، جوراب یا اسباب‌بازی پسرانه یا دخترانه باکیفیت و ارزان هستند.');
    
    return $sanitized;
}

function spf_get_prompt_setting($key, $default = '') {
    $settings = get_option('spf_prompt_settings', []);
    
    $defaults = [
        'store_name' => 'خوشتیپ کوچولو',
        'store_url' => 'https://khoshtipkocholo.ir',
        'street_address' => '17 Shahrivar, Axon Passage, Floor +2, Unit 83',
        'city' => 'Mashhad',
        'postal_code' => '9175778523',
        'phone' => '+989222806179',
        'price_range' => '$$',
        'shipping_cost' => '450000',
        'shipping_days_min' => 1,
        'shipping_days_max' => 2,
        'return_days' => 2,
        'default_stock' => 100,
        'content_word_count' => '2000-3000',
        'greeting_header' => 'سلام، گراک',
        'intro_description' => 'لطفاً برای یک محصول محتوای سئو و اطلاعات با کیفیت بالا تولید کنید.',
        'target_audience' => 'محتوا باید صمیمی، جذاب و مناسب والدینی باشد که دنبال محصولات کودک مثل لباس، کفش، جوراب یا اسباب‌بازی پسرانه یا دخترانه باکیفیت و ارزان هستند.'
    ];
    
    return $settings[$key] ?? ($default ?: $defaults[$key] ?? '');
}


function spf_telegram_bot_token_callback() {
    $value = esc_attr(get_option('spf_telegram_bot_token'));
    echo '<input type="text" name="spf_telegram_bot_token" value="' . $value . '" style="width:400px;" />';
}

function spf_telegram_chat_ids_callback() {
    $value = esc_attr(get_option('spf_telegram_chat_ids'));
    echo '<input type="text" name="spf_telegram_chat_ids" value="' . $value . '" style="width:400px; direction:ltr;" />';
    echo '<p>مثال: @channel1 @channel2 (با فاصله جدا کنید)<br/>
          برای کانال‌های خصوصی، شناسه عددی مانند <code>-1001234567890</code> وارد کنید.</p>';
}

function spf_admin_id_callback() {
    $value = esc_attr(get_option('spf_admin_id'));
    echo '<input type="text" name="spf_admin_id" value="' . $value . '" style="width:400px; direction:ltr;" />';
    echo '<p>مثال: @youradminid</p>';
}

function spf_instagram_link_callback() {
    $value = esc_attr(get_option('spf_instagram_link'));
    echo '<input type="text" name="spf_instagram_link" value="' . $value . '" style="width:400px; direction:ltr;" />';
}

function spf_grok_api_key_callback() {
    $value = esc_attr(get_option('spf_grok_api_key'));
    echo '<input type="text" name="spf_grok_api_key" value="' . $value . '" style="width:400px; direction:ltr;" />';
    echo '<p>کلید API گروک خود را از <a href="https://console.x.ai/" target="_blank">console.x.ai</a> دریافت کنید.</p>';
}

function spf_display_prompt_settings_page() {
    if (isset($_POST['spf_prompt_settings_submit'])) {
        check_admin_referer('spf_prompt_settings_action', 'spf_prompt_settings_nonce');
        
        $settings = [
            'store_name' => sanitize_text_field($_POST['store_name']),
            'store_url' => esc_url_raw($_POST['store_url']),
            'street_address' => sanitize_text_field($_POST['street_address']),
            'city' => sanitize_text_field($_POST['city']),
            'postal_code' => sanitize_text_field($_POST['postal_code']),
            'phone' => sanitize_text_field($_POST['phone']),
            'price_range' => sanitize_text_field($_POST['price_range']),
            'shipping_cost' => sanitize_text_field($_POST['shipping_cost']),
            'shipping_days_min' => absint($_POST['shipping_days_min']),
            'shipping_days_max' => absint($_POST['shipping_days_max']),
            'return_days' => absint($_POST['return_days']),
            'default_stock' => absint($_POST['default_stock']),
            'content_word_count' => sanitize_text_field($_POST['content_word_count']),
            'greeting_header' => sanitize_textarea_field($_POST['greeting_header']),
            'intro_description' => sanitize_textarea_field($_POST['intro_description']),
            'target_audience' => sanitize_textarea_field($_POST['target_audience']),
        ];
        
        update_option('spf_prompt_settings', $settings);
        echo '<div class="notice notice-success is-dismissible"><p>تنظیمات با موفقیت ذخیره شد!</p></div>';
    }
    
    if (isset($_POST['spf_prompt_reset_submit'])) {
        check_admin_referer('spf_prompt_reset_action', 'spf_prompt_reset_nonce');
        delete_option('spf_prompt_settings');
        echo '<div class="notice notice-success is-dismissible"><p>تنظیمات به حالت پیش‌فرض بازگشت!</p></div>';
    }
    
    ?>
    <div class="wrap" style="direction: rtl; text-align: right;">
        <h1>تنظیمات پرامپت هوش مصنوعی</h1>
        <p>در این قسمت می‌توانید تمام اطلاعات فروشگاه و پارامترهای ارسالی به هوش مصنوعی را تنظیم کنید.</p>
        
        <form method="post" action="">
            <?php wp_nonce_field('spf_prompt_settings_action', 'spf_prompt_settings_nonce'); ?>
            
            <table class="form-table">
                <tr>
                    <th colspan="2"><h2>اطلاعات فروشگاه</h2></th>
                </tr>
                <tr>
                    <th scope="row"><label for="store_name">نام فروشگاه:</label></th>
                    <td>
                        <input type="text" id="store_name" name="store_name" value="<?php echo esc_attr(spf_get_prompt_setting('store_name')); ?>" class="regular-text" />
                        <p class="description">نام برند یا فروشگاه شما (مثال: خوشتیپ کوچولو)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="store_url">آدرس وب‌سایت:</label></th>
                    <td>
                        <input type="url" id="store_url" name="store_url" value="<?php echo esc_attr(spf_get_prompt_setting('store_url')); ?>" class="regular-text" dir="ltr" />
                        <p class="description">آدرس کامل وب‌سایت (مثال: https://example.com)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="street_address">آدرس خیابان:</label></th>
                    <td>
                        <input type="text" id="street_address" name="street_address" value="<?php echo esc_attr(spf_get_prompt_setting('street_address')); ?>" class="regular-text" />
                        <p class="description">آدرس دقیق فروشگاه (مثال: 17 شهریور، پاساژ اکسون، طبقه 2، واحد 83)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="city">شهر:</label></th>
                    <td>
                        <input type="text" id="city" name="city" value="<?php echo esc_attr(spf_get_prompt_setting('city')); ?>" class="regular-text" />
                        <p class="description">نام شهر (مثال: Mashhad)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="postal_code">کد پستی:</label></th>
                    <td>
                        <input type="text" id="postal_code" name="postal_code" value="<?php echo esc_attr(spf_get_prompt_setting('postal_code')); ?>" class="regular-text" dir="ltr" />
                        <p class="description">کد پستی ده رقمی (مثال: 9175778523)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="phone">شماره تلفن:</label></th>
                    <td>
                        <input type="text" id="phone" name="phone" value="<?php echo esc_attr(spf_get_prompt_setting('phone')); ?>" class="regular-text" dir="ltr" />
                        <p class="description">شماره تلفن با کد کشور (مثال: +989222806179)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="price_range">محدوده قیمتی:</label></th>
                    <td>
                        <input type="text" id="price_range" name="price_range" value="<?php echo esc_attr(spf_get_prompt_setting('price_range')); ?>" class="regular-text" />
                        <p class="description">محدوده قیمت در Schema (مثال: $$)</p>
                    </td>
                </tr>
                
                <tr>
                    <th colspan="2"><h2>تنظیمات ارسال و بازگشت</h2></th>
                </tr>
                <tr>
                    <th scope="row"><label for="shipping_cost">هزینه ارسال (ریال):</label></th>
                    <td>
                        <input type="number" id="shipping_cost" name="shipping_cost" value="<?php echo esc_attr(spf_get_prompt_setting('shipping_cost')); ?>" class="regular-text" dir="ltr" />
                        <p class="description">هزینه ارسال به ریال (مثال: 450000 برای 45000 تومان)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="shipping_days_min">حداقل زمان آماده‌سازی (روز):</label></th>
                    <td>
                        <input type="number" id="shipping_days_min" name="shipping_days_min" value="<?php echo esc_attr(spf_get_prompt_setting('shipping_days_min')); ?>" class="small-text" />
                        <p class="description">حداقل روز برای آماده‌سازی سفارش (مثال: 1)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="shipping_days_max">حداکثر زمان آماده‌سازی (روز):</label></th>
                    <td>
                        <input type="number" id="shipping_days_max" name="shipping_days_max" value="<?php echo esc_attr(spf_get_prompt_setting('shipping_days_max')); ?>" class="small-text" />
                        <p class="description">حداکثر روز برای آماده‌سازی سفارش (مثال: 2)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="return_days">مدت زمان بازگشت (روز):</label></th>
                    <td>
                        <input type="number" id="return_days" name="return_days" value="<?php echo esc_attr(spf_get_prompt_setting('return_days')); ?>" class="small-text" />
                        <p class="description">تعداد روز مجاز برای بازگشت محصول (مثال: 2)</p>
                    </td>
                </tr>
                
                <tr>
                    <th colspan="2"><h2>تنظیمات محتوا</h2></th>
                </tr>
                <tr>
                    <th scope="row"><label for="default_stock">موجودی پیش‌فرض:</label></th>
                    <td>
                        <input type="number" id="default_stock" name="default_stock" value="<?php echo esc_attr(spf_get_prompt_setting('default_stock')); ?>" class="small-text" />
                        <p class="description">تعداد موجودی پیش‌فرض محصولات (مثال: 100)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="content_word_count">تعداد کلمات محتوا:</label></th>
                    <td>
                        <input type="text" id="content_word_count" name="content_word_count" value="<?php echo esc_attr(spf_get_prompt_setting('content_word_count')); ?>" class="regular-text" />
                        <p class="description">محدوده تعداد کلمات برای توضیحات (مثال: 2000-3000)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="greeting_header">هدر پرامپت:</label></th>
                    <td>
                        <textarea id="greeting_header" name="greeting_header" rows="2" class="large-text"><?php echo esc_textarea(spf_get_prompt_setting('greeting_header')); ?></textarea>
                        <p class="description">جمله آغازین پرامپت ارسالی به هوش مصنوعی (مثال: سلام، گراک)</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="intro_description">توضیحات اولیه درخواست:</label></th>
                    <td>
                        <textarea id="intro_description" name="intro_description" rows="3" class="large-text"><?php echo esc_textarea(spf_get_prompt_setting('intro_description')); ?></textarea>
                        <p class="description">توضیحات کلی درباره نوع محتوای مورد نیاز</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="target_audience">گروه هدف و لحن محتوا:</label></th>
                    <td>
                        <textarea id="target_audience" name="target_audience" rows="4" class="large-text"><?php echo esc_textarea(spf_get_prompt_setting('target_audience')); ?></textarea>
                        <p class="description">توضیحات درباره مخاطبان هدف، لحن و سبک نوشتاری</p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="spf_prompt_settings_submit" class="button button-primary" value="ذخیره تنظیمات" />
            </p>
        </form>
        
        <hr />
        
        <h2>بازگشت به تنظیمات پیش‌فرض</h2>
        <p>با کلیک بر روی دکمه زیر، تمام تنظیمات به حالت اولیه بازمی‌گردند.</p>
        <form method="post" action="">
            <?php wp_nonce_field('spf_prompt_reset_action', 'spf_prompt_reset_nonce'); ?>
            <p class="submit">
                <input type="submit" name="spf_prompt_reset_submit" class="button button-secondary" value="بازگشت به پیش‌فرض" onclick="return confirm('آیا مطمئن هستید؟ تمام تنظیمات فعلی حذف می‌شوند.');" />
            </p>
        </form>
        
        <br/>
        <p style="font-size:12px; text-align:center; color:#666;">
            طراحی افزونه‌های کاربردی برای فروشگاه شما<br/>
            t.me/HashemiPY
        </p>
    </div>
    <?php
}


add_action('wp_ajax_spf_generate_with_grok', function () {
    check_ajax_referer('spf_grok_generate_nonce', '_ajax_nonce');
    
    if (!current_user_can('upload_files')) {
        wp_send_json_error('شما اجازه دسترسی به این بخش را ندارید.');
    }
    
    $api_key = get_option('spf_grok_api_key');
    
    if (empty($api_key)) {
        wp_send_json_error('کلید API گروک تنظیم نشده است. لطفاً ابتدا کلید API را در تنظیمات وارد کنید.');
    }
    
    // Get form data
    $product_name = sanitize_text_field($_POST['product_name'] ?? '');
    $sku = sanitize_text_field($_POST['sku'] ?? '');
    $price = sanitize_text_field($_POST['price'] ?? '');
    $colors = sanitize_text_field($_POST['colors'] ?? '');
    $sizes = sanitize_text_field($_POST['sizes'] ?? '');
    $size_chart = sanitize_textarea_field($_POST['size_chart'] ?? '');
    $material = sanitize_text_field($_POST['material'] ?? '');
    $gender = sanitize_text_field($_POST['gender'] ?? '');
    $related_1 = esc_url_raw($_POST['related_1'] ?? '');
    $related_2 = esc_url_raw($_POST['related_2'] ?? '');
    $related_3 = esc_url_raw($_POST['related_3'] ?? '');
    $telegram = esc_url_raw($_POST['telegram'] ?? '');
    $keyword = sanitize_text_field($_POST['keyword'] ?? '');
    $stock = sanitize_text_field($_POST['stock'] ?? '');
    $review_user = sanitize_text_field($_POST['review_user'] ?? '');
    $review_rating = sanitize_text_field($_POST['review_rating'] ?? '5');
    $review_platform = sanitize_text_field($_POST['review_platform'] ?? 'instagram');
    $review_text = sanitize_textarea_field($_POST['review_text'] ?? '');
    $total_rating = sanitize_text_field($_POST['total_rating'] ?? '');
    $review_count = sanitize_text_field($_POST['review_count'] ?? '');
    
    $store_name = spf_get_prompt_setting('store_name');
    $store_url = spf_get_prompt_setting('store_url');
    $street_address = spf_get_prompt_setting('street_address');
    $city = spf_get_prompt_setting('city');
    $postal_code = spf_get_prompt_setting('postal_code');
    $phone = spf_get_prompt_setting('phone');
    $price_range = spf_get_prompt_setting('price_range');
    $shipping_cost = spf_get_prompt_setting('shipping_cost');
    $shipping_days_min = spf_get_prompt_setting('shipping_days_min');
    $shipping_days_max = spf_get_prompt_setting('shipping_days_max');
    $return_days = spf_get_prompt_setting('return_days');
    $default_stock = spf_get_prompt_setting('default_stock');
    $content_word_count = spf_get_prompt_setting('content_word_count');
    $greeting_header = spf_get_prompt_setting('greeting_header');
    $intro_description = spf_get_prompt_setting('intro_description');
    $target_audience = spf_get_prompt_setting('target_audience');
    
    if (empty($stock)) {
        $stock = $default_stock;
    }
    
    // Build the prompt using settings
    $prompt = $greeting_header . "\n\n\n";
    $prompt .= $intro_description . " خروجی شامل دو فایل باشد:\n";
    $prompt .= "اول گوتنبرگ رو بساز بعد json  تاکید میکنم اول فایل گوتنبرگ و بعد فایل json را بساز\n";
    $prompt .= "و فایل توضیحات description جداگانه در HTML برای گوتنبرگ\n";
    $prompt .= "یه فایل JSON با فرمت UTF-8 از کل اطلاعات که فکر میکنم 30 ایتم اصلی میشه\n";
    $prompt .= "seo_title:\nmeta_description:\npermalink:\nfocus_keyword:\nshort_description:\ndescription:\ntelegram_description:\nschema:\norganization_schema:\ncolors:\nsizes:\nsize_chart:\nmaterial:\nalt_text_1:\nalt_text_2:\nalt_text_3:\nalt_text_4:\ncategories:\ntags:\ninternal_links:\noutbound_links:\ncontent_length:\nheadings:\nkeyword_density:\nprice:\nstock:\nstock_status:\nsitemap_status:\nindex_status:\n\n";
    $prompt .= "خواهشاً از توضیحات اضافه پرهیز کنید.\n\n";
    $prompt .= $target_audience . " آدرس فروشگاه باید در محتوا و توضیحات بیاید. لطفاً با الگوبرداری از سئوی رقبای برتر مثل digikala.com، nimoshop.ir یا nazdone.com فایل JSON و توضیحات را تولید کنید.\n\n";
    $prompt .= "اخیراً با خطاهای \"Missing field 'address'\", \"Missing field 'shippingDetails'\", \"Missing field 'hasMerchantReturnPolicy'\", \"Missing field 'review'\", و \"Missing field 'aggregateRating'\" در Google Rich Results Test مواجه شدم. برای رفع این مشکلات، لطفاً:\n";
    $prompt .= "روی موجودیت اینها خیلی مراقب باش review, aggregateRating, priceValidUntil, shippingDetails, hasMerchantReturnPolicy\n\n";
    $prompt .= "**اطلاعات محصول**:\n";
    $prompt .= "- sku: " . $sku . "\n";
    $prompt .= "- product_name: " . $keyword . " " . $product_name . "\n";
    $prompt .= "- price: " . $price . "\n";
    $prompt .= "- colors: " . $colors . "\n";
    $prompt .= "- sizes: " . $sizes . "\n";
    $prompt .= "- size_chart: " . $size_chart . "\n";
    $prompt .= "- material: " . $material . "\n";
    $prompt .= "- جنسیت: " . $gender . "\n\n";
    $prompt .= "- **لینک‌های مرتبط**: دکمه ها در description حتما دکمه های آبی با متن درشت باشه\n";
    $prompt .= "  - لینک محصول مرتبط ۱: " . $related_1 . "\n";
    $prompt .= "  - لینک محصول مرتبط ۲: " . $related_2 . "\n";
    $prompt .= "  - لینک محصول مرتبط ۳: " . $related_3 . "\n";
    $prompt .= "  - لینک تلگرام: " . $telegram . "\n";
    $prompt .= "- کلمه کلیدی اصلی: " . $keyword . "\n";
    $prompt .= "- stock: " . $stock . "\n\n";
    $prompt .= "نام کاربر: " . $review_user . "\n";
    $prompt .= "امتیاز (4 یا 5): " . $review_rating . "\n";
    $prompt .= "محل نظر (تلگرام یا اینستاگرام): " . $review_platform . "\n";
    $prompt .= "متن نظر: " . $review_text . "\n";
    $prompt .= "جمع امتیاز ها: " . $total_rating . "\n";
    $prompt .= "تعداد نظرات: " . $review_count . "\n";
    $prompt .= "- **آدرس فروشگاه**:\n";
    $prompt .= "  - \"address\": {\n";
    $prompt .= "      \"@type\": \"PostalAddress\",\n";
    $prompt .= "      \"streetAddress\": \"" . $street_address . "\",\n";
    $prompt .= "      \"addressLocality\": \"" . $city . "\",\n";
    $prompt .= "      \"addressCountry\": \"IR\",\n";
    $prompt .= "      \"postalCode\": \"" . $postal_code . "\"\n";
    $prompt .= "    }\n";
    $prompt .= "- **تلفن**: " . $phone . "\n";
    $prompt .= "- **محدوده قیمتی**: 1000000 تا 25000000 ریال (در Schema: \"" . $price_range . "\")\n";
    $prompt .= "- **هزینه ارسال (shipping cost)**: " . ($shipping_cost / 10) . " تومان (در Schema: " . $shipping_cost . " IRR)\n";
    $prompt .= "- **مقصد ارسال (shipping destination)**: به همه جای ایران\n";
    $prompt .= "- **مدت زمان بازگشت (return window)**: " . $return_days . " روز\n";
    $prompt .= "- **روش بازگشت (return method)**: از طریق پستش\n\n";
    $prompt .= "**فایل JSON**:\n";
    $prompt .= "- فایل JSON باید با نام [نام محصول]_product.json و نوع application/json تولید شود و این فیلدها را داشته باشد:\n";
    $prompt .= "  - **sku**: [کد محصول]\n";
    $prompt .= "  - **product_name**: [نام محصول]\n";
    $prompt .= "  - **seo_title**: شروع با \"[نام محصول] - کد محصول [کد محصول به انگلیسی]\"، حدود ۸۰ کاراکتر\n";
    $prompt .= "  - **meta_description**: ۱۵۰ تا ۱۶۰ کاراکتر، شامل \"[نام محصول]\"، اشاره به باکیفیت/ارزان و آدرس فروشگاه، مثلاً «خرید [نام محصول] باکیفیت و ارزان در " . $store_name . "، " . $city . ". کوچولوی ۱ تا ۲ ساله‌تون با این لباس شیک بدرخشه! [جنس محصول]، سایز [سایزها].»\n";
    $prompt .= "  - **permalink**: [نام محصول]-[کد محصول]-[جنسیت] (فقط کلمات با خط تیره جدا شوند، بدون خط تیره در ابتدا)\n";
    $prompt .= "  - **focus_keyword**: \"[نام محصول]\"\n";
    $prompt .= "  - **short_description**: حدود ۱۲ تا ۱۵ کلمه، مثلاً «[نام محصول]، [جنس محصول]، باکیفیت و ارزان، شیک و راحت برای ۱ تا ۲ سال!»\n";
    $prompt .= "  - **description**: این قسمت رو خالی بذار \"\" چراکه در فایل گوتنبرگ متن اعمال میشه\n";
    $prompt .= "  - **telegram_description**: حدود ۲۰-۳۰ کلمه، مثلاً \"[نام محصول] باکیفیت و ارزان برای کودکان ( سن  مناسب گروه هدف رو  از قسمت سایز بندی بردار ) سال، سفارش دهید!\"\n";
    $prompt .= "  - **schema**: JSON-LD از نوع Product، شامل:\n";
    $prompt .= "    - **نام محصول**: [نام محصول]\n";
    $prompt .= "    - **sku**: [کد محصول]\n";
    $prompt .= "    - **تصاویر**: [\"" . $store_url . "/images/[نام محصول]-1.jpg\", \"" . $store_url . "/images/[نام محصول]-2.jpg\", \"" . $store_url . "/images/[نام محصول]-3.jpg\", \"" . $store_url . "/images/[نام محصول]-4.jpg\"]\n";
    $prompt .= "    - **قیمت**: [قیمت به ریال]\n";
    $prompt .= "    - **موجودی**: " . $stock . " (عدد موجودی)\n";
    $prompt .= "    - **برند**: { \"@type\": \"Brand\", \"name\": \"" . $store_name . "\" }\n";
    $prompt .= "    - **shippingDetails**:\n";
    $prompt .= "      - `@type`: \"OfferShippingDetails\"\n";
    $prompt .= "      - **shippingRate**: { \"@type\": \"MonetaryAmount\", \"value\": " . $shipping_cost . ", \"currency\": \"IRR\" }\n";
    $prompt .= "      - **shippingDestination**: { \"@type\": \"DefinedRegion\", \"addressCountry\": \"IR\", \"addressLocality\": \"" . $city . "\" }\n";
    $prompt .= "      - **deliveryTime**: { \"@type\": \"ShippingDeliveryTime\", \"handlingTime\": { \"@type\": \"QuantitativeValue\", \"minValue\": " . $shipping_days_min . ", \"maxValue\": " . $shipping_days_max . ", \"unitCode\": \"DAY\" } }\n";
    $prompt .= "    - **hasMerchantReturnPolicy**:\n";
    $prompt .= "      - `@type`: \"MerchantReturnPolicy\"\n";
    $prompt .= "      - **returnPolicyCategory**: \"https://schema.org/MerchantReturnFiniteReturnWindow\"\n";
    $prompt .= "      - **merchantReturnDays**: " . $return_days . "\n";
    $prompt .= "      - **returnMethod**: \"https://schema.org/ReturnByMail\"\n";
    $prompt .= "    - **priceCurrency**: \"IRR\"\n";
    $prompt .= "    - **availability**: \"https://schema.org/InStock\"\n";
    $prompt .= "    - **url**: \"[کلمه کلیدی اصلی]-[نام محصول]-[کد محصول]-[جنسیت]\"\n";
    $prompt .= "    - **seller**: { \"@type\": \"Organization\", \"name\": \"" . $store_name . "\" }\n";
    $prompt .= "    - **images**: [\"" . $store_url . "/images/[نام محصول]-1.jpg\", \"" . $store_url . "/images/[نام محصول]-2.jpg\", \"" . $store_url . "/images/[نام محصول]-3.jpg\", \"" . $store_url . "/images/[نام محصول]-4.jpg\"]\n";
    $prompt .= "    - **review**:\n";
    $prompt .= "      - [\n";
    $prompt .= "          {\n";
    $prompt .= "            \"@type\": \"Review\",\n";
    $prompt .= "            \"author\": {\"@type\": \"Person\", \"name\": \"کاربر\"},\n";
    $prompt .= "            \"reviewRating\": {\"@type\": \"Rating\", \"ratingValue\": \"4\", \"bestRating\": \"5\"},\n";
    $prompt .= "            \"reviewBody\": \"محصول باکیفیت\"\n";
    $prompt .= "          }\n";
    $prompt .= "        ]\n";
    $prompt .= "    - **aggregateRating**:\n";
    $prompt .= "      - {\n";
    $prompt .= "          \"@type\": \"AggregateRating\",\n";
    $prompt .= "          \"ratingValue\": \"جمع امتیاز ها\",\n";
    $prompt .= "          \"reviewCount\": \"تعداد نظرات\"\n";
    $prompt .= "        }\n";
    $prompt .= "  - **alt_text_1 تا alt_text_4**: \"[نام محصول] [رنگ ۱/رنگ ۲/رنگ ۳/رنگ ۴] باکیفیت و ارزان\"\n";
    $prompt .= "  - **categories**: [\"لباس کودک\", \"[کلمه کلیدی اصلی]\"]\n";
    $prompt .= "  - **tags**: [\"[کلمه کلیدی اصلی]\", \"ست [نام محصول]\", \"[جنس محصول]\", \"باکیفیت/ارزان\"]\n";
    $prompt .= "  - **internal_links**: [\"" . $store_url . "/category/kids-clothing\", \"[لینک محصول مرتبط ۱]\", \"[لینک محصول مرتبط ۲]\", \"[لینک محصول مرتبط ۳]\"]\n";
    $prompt .= "  - **outbound_links**: [\"[لینک تلگرام]\"]\n";
    $prompt .= "  - **content_length**: \"" . $content_word_count . " کلمه\"\n";
    $prompt .= "  - **headings**:\n";
    $prompt .= "    - **h2**: \"[نام محصول] و ویژگی‌های جذاب آن\"\n";
    $prompt .= "    - **h3**: \"جنس محصول\"\n";
    $prompt .= "    - **h3**: \"رنگ‌بندی\"\n";
    $prompt .= "    - **h3**: \"راهنمای سایز [نام محصول]\"\n";
    $prompt .= "    - **h3**: \"ویژگی‌های کلیدی\"\n";
    $prompt .= "    - **h3**: \"گروه هدف\"\n";
    $prompt .= "    - **h4**: \"چرا [نام محصول] خاص است؟\"\n";
    $prompt .= "    - **h3**: \"دعوت به خرید\"\n";
    $prompt .= "- **Schema جداگانه نوع Organization**:\n";
    $prompt .= "  - `@type`: \"Organization\"\n";
    $prompt .= "  - **name**: \"" . $store_name . "\"\n";
    $prompt .= "  - **address**: { \"@type\": \"PostalAddress\", \"streetAddress\": \"" . $street_address . "\", \"addressLocality\": \"" . $city . "\", \"addressCountry\": \"IR\", \"postalCode\": \"" . $postal_code . "\" }\n";
    $prompt .= "  - **telephone**: \"" . $phone . "\"\n";
    $prompt .= "  - **priceRange**: \"" . $price_range . "\"\n";
    $prompt .= "  - **url**: \"" . $store_url . "\"\n";
    $prompt .= "  - **image**: \"" . $store_url . "/wp-content/uploads/2025/05/store-image.jpg\"\n\n";
    $prompt .= "**توضیحات HTML برای گوتنبرگ**:\n";
    $prompt .= "- باید از تگ‌های HTML مثل h2, h3, h4, p, ul, li استفاده کنید.\n";
    $prompt .= "- **ساختار**:\n";
    $prompt .= "<meta charset=\"UTF-8\">\n";
    $prompt .= "<h2>[نام محصول] و ویژگی‌های جذاب آن</h2>\n";
    $prompt .= "<h3>چرا [نام محصول] بخریم؟</h3>\n";

    // ... existing code here ...

    $prompt .= "\"هیچ کد CSS یا استایل‌دهی در فایل HTML توضیحات گوتنبرگ قرار نده، فقط تگ‌های HTML خالص مثل h1, h2, h3, h4, p, ul, li و a برای لینک‌ها استفاده کن.\"\n";
    $prompt .= "**لطفا در انتهای متن اشاره نکن که چند کلمه تولید کردی این را مشتری نباید ببینه**:\n";
    
    // Call Grok API
    $response = wp_remote_post('https://api.x.ai/v1/chat/completions', [
        'headers' => [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $api_key
        ],
        'body' => json_encode([
            'model' => 'grok-4-fast-reasoning',
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.7,
            'max_tokens' => 16000
        ]),
        'timeout' => 120
    ]);
    
    if (is_wp_error($response)) {
        wp_send_json_error('خطا در اتصال به گروک: ' . $response->get_error_message());
    }
    
    $body = json_decode(wp_remote_retrieve_body($response), true);
    $status_code = wp_remote_retrieve_response_code($response);
    
    if ($status_code !== 200 || !isset($body['choices'][0]['message']['content'])) {
        $error_message = isset($body['error']['message']) ? $body['error']['message'] : 'خطای ناشناخته';
        wp_send_json_error('خطا در API گروک: ' . $error_message);
    }
    
    $ai_response = $body['choices'][0]['message']['content'];
    
    // Parse the response to extract HTML description and JSON
    // The AI should return first the HTML description, then the JSON
    $description = '';
    $json_data = [];
    
    // Try to extract JSON from the response
    if (preg_match('/\`\`\`json\s*(.*?)\s*\`\`\`/s', $ai_response, $json_matches)) {
        $json_text = $json_matches[1];
        $json_data = json_decode($json_text, true);
        
        if (!$json_data) {
            // Try without code blocks
            if (preg_match('/\{[\s\S]*\}/', $ai_response, $json_matches2)) {
                $json_data = json_decode($json_matches2[0], true);
            }
        }
    }
    
    // Extract HTML description (everything before JSON or the whole response if no JSON found)
    if (preg_match('/(.*?)\`\`\`json/s', $ai_response, $desc_matches)) {
        $description = trim($desc_matches[1]);
    } else {
        // If no JSON block found, try to split by a large JSON object
        $json_start = strpos($ai_response, '{"sku"');
        if ($json_start !== false) {
            $description = trim(substr($ai_response, 0, $json_start));
        } else {
            $description = $ai_response;
        }
    }
    
    // Clean up description - remove markdown code blocks if any
    $description = preg_replace('/\`\`\`html\s*/s', '', $description);
    $description = preg_replace('/\`\`\`\s*$/s', '', $description);
    $description = trim($description);
    
    if (empty($json_data)) {
        wp_send_json_error('خطا در پردازش پاسخ گروک. لطفاً دوباره تلاش کنید.');
    }
    
    wp_send_json_success([
        'description' => $description,
        'json' => $json_data
    ]);
});
?>
