<?php
/**
 * AJAX Handlers
 * 
 * تمام درخواست‌های AJAX، WordPress Hooks، و فیلترها
 * 
 * @package Simple_Product_Manager
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

add_action('wp_ajax_spf_upload_images', function () {
    check_ajax_referer('spf_upload_images_nonce', '_ajax_nonce');
    if (!current_user_can('upload_files')) {
        wp_send_json_error('شما اجازه آپلود فایل ندارید.');
    }

    $attachments = [];
    foreach ($_FILES['file']['name'] as $key => $name) {
        $file_array = [
            'name' => $name,
            'type' => $_FILES['file']['type'][$key],
            'tmp_name' => $_FILES['file']['tmp_name'][$key],
            'error' => $_FILES['file']['error'][$key],
            'size' => $_FILES['file']['size'][$key]
        ];
        $attachment_id = media_handle_sideload($file_array, 0);
        if (!is_wp_error($attachment_id)) {
            $attachments[] = [
                'id' => $attachment_id,
                'url' => wp_get_attachment_url($attachment_id)
            ];
        } else {
            wp_send_json_error('خطا در آپلود تصویر: ' . $attachment_id->get_error_message());
        }
    }
    wp_send_json_success($attachments);
});

add_action('wp_footer', function () {
    if (!is_product()) return;
    global $product;
    $quantity_options = get_post_meta($product->get_id(), '_quantity_options', true);
    $min_quantity = get_post_meta($product->get_id(), '_min_quantity', true);
    if (!$quantity_options) return;

    $options = array_filter(array_map('intval', array_map('spf_convert_persian_to_english', explode('.', $quantity_options))));
    ?>
    <script>
    jQuery(document).ready(function($){
        var form = $('form.cart');
        var qtyInput = form.find('input.qty').prop('readonly', true).css('opacity', '0.5');
        form.find('.quantity .minus, .quantity .plus').hide();
        $('<label class="spf-qty-label" style="display:block; margin-bottom:5px;">تعداد</label>').insertBefore(qtyInput);
        var dropdown = $('<select class="spf-qty-dropdown"></select>').insertBefore(qtyInput);
        $.each(<?php echo json_encode(array_values($options)); ?>, function(i, v){
            dropdown.append($('<option/>').val(v).text(v));
        });
        dropdown.val(<?php echo intval(spf_convert_persian_to_english($min_quantity)); ?>).trigger('change');
        dropdown.on('change', function(){
            qtyInput.val($(this).val());
        });
    });
    </script>
    <?php
});

add_filter('woocommerce_quantity_input_args', function ($args, $product) {
    if ($product->is_type('simple')) {
        $min_quantity = get_post_meta($product->get_id(), '_min_quantity', true);
        if ($min_quantity) {
            $args['min_value'] = intval(spf_convert_persian_to_english($min_quantity));
            $args['input_value'] = intval(spf_convert_persian_to_english($min_quantity));
        }
    }
    return $args;
}, 10, 2);

add_filter('woocommerce_add_to_cart_validation', function ($passed, $product_id, $quantity) {
    if (!is_product()) return $passed;

    $product = wc_get_product($product_id);
    if (!$product->is_type('simple')) return $passed;

    $quantity_options = get_post_meta($product_id, '_quantity_options', true);
    $min_quantity = get_post_meta($product_id, '_min_quantity', true);

    if ($quantity_options) {
        $options = array_filter(array_map('intval', array_map('spf_convert_persian_to_english', explode('.', $quantity_options))));
        if (!in_array($quantity, $options)) {
            wc_add_notice('تعداد انتخاب‌شده مجاز نیست. لطفاً یکی از مقادیر مجاز را انتخاب کنید.', 'error');
            return false;
        }
    }

    if ($min_quantity && $quantity < intval(spf_convert_persian_to_english($min_quantity))) {
        wc_add_notice(sprintf('حداقل تعداد خرید برای این محصول %d است.', $min_quantity), 'error');
        return false;
    }

    return $passed;
}, 10, 3);

add_filter('woocommerce_update_cart_validation', function ($passed, $cart_item_key, $values, $quantity) {
    $product_id = $values['product_id'];
    $product = wc_get_product($product_id);
    if (!$product->is_type('simple')) return $passed;

    $quantity_options = get_post_meta($product_id, '_quantity_options', true);
    $min_quantity = get_post_meta($product_id, '_min_quantity', true);

    if ($quantity_options) {
        $options = array_filter(array_map('intval', array_map('spf_convert_persian_to_english', explode('.', $quantity_options))));
        if (!in_array($quantity, $options)) {
            wc_add_notice('تعداد انتخاب‌شده مجاز نیست. لطفاً یکی از مقادیر مجاز را انتخاب کنید.', 'error');
            return false;
        }
    }

    if ($min_quantity && $quantity < intval(spf_convert_persian_to_english($min_quantity))) {
        wc_add_notice(sprintf('حداقل تعداد خرید برای این محصول %d است.', $min_quantity), 'error');
        return false;
    }

    return $passed;
}, 10, 4);

add_filter('woocommerce_get_cart_item_from_session', function ($cart_item, $values) {
    if (isset($cart_item['product_id'])) {
        $cart_item['data']->set_catalog_visibility('visible');
    }
    return $cart_item;
}, 10, 2);

add_filter('rank_math/frontend/title', function ($title) {
    if (!is_product()) return $title;
    global $post;
    $seo_title = get_post_meta($post->ID, 'rank_math_title', true);
    return $seo_title ?: $title;
});

add_filter('rank_math/frontend/description', function ($description) {
    if (!is_product()) return $description;
    global $post;
    $meta_description = get_post_meta($post->ID, 'rank_math_description', true);
    return $meta_description ?: $description;
});

add_filter('rank_math/frontend/keywords', function ($keywords) {
    if (!is_product()) return $keywords;
    global $post;
    $focus_keyword = get_post_meta($post->ID, 'rank_math_focus_keyword', true);
    return $focus_keyword ?: $keywords;
});

add_action('wp_head', function () {
    if (!is_product()) return;
    global $post;
    $product = wc_get_product($post->ID);
    $image = wp_get_attachment_url(get_post_thumbnail_id($post->ID));
    $description = get_post_meta($post->ID, 'rank_math_description', true) ?: wp_strip_all_tags(get_the_excerpt($post->ID));
    $title = get_post_meta($post->ID, 'rank_math_title', true) ?: get_the_title($post->ID);
    ?>
    <meta property="og:title" content="<?php echo esc_attr($title); ?>" />
    <meta property="og:description" content="<?php echo esc_attr($description); ?>" />
    <meta property="og:type" content="product" />
    <meta property="og:url" content="<?php echo esc_url(get_permalink($post->ID)); ?>" />
    <?php if ($image) : ?>
        <meta property="og:image" content="<?php echo esc_url($image); ?>" />
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="<?php echo esc_attr($title); ?>" />
    <meta name="twitter:description" content="<?php echo esc_attr($description); ?>" />
    <?php if ($image) : ?>
        <meta name="twitter:image" content="<?php echo esc_url($image); ?>" />
    <?php endif; ?>
    <?php
}, 1);

add_action('template_redirect', function () {
    if (is_product()) {
        define('DONOTCACHEPAGE', true);
    }
});

add_action('wp_ajax_spf_connect_grok', function () {
    check_ajax_referer('spf_grok_nonce', '_ajax_nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error('شما اجازه دسترسی به این بخش را ندارید.');
    }

    $api_key = get_option('spf_grok_api_key');
    if (empty($api_key)) {
        wp_send_json_error('لطفاً ابتدا API Key گروک را در تنظیمات وارد کنید.');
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
    $instagram = esc_url_raw($_POST['instagram'] ?? '');
    $keyword = sanitize_text_field($_POST['keyword'] ?? '');
    $stock = sanitize_text_field($_POST['stock'] ?? '');
    $review_user = sanitize_text_field($_POST['review_user'] ?? '');
    $review_rating = sanitize_text_field($_POST['review_rating'] ?? '5');
    $review_platform = sanitize_text_field($_POST['review_platform'] ?? 'instagram');
    $review_text = sanitize_textarea_field($_POST['review_text'] ?? '');
    $total_rating = sanitize_text_field($_POST['total_rating'] ?? '');
    $review_count = sanitize_text_field($_POST['review_count'] ?? '');
    $extra_instructions = sanitize_textarea_field($_POST['extra_instructions'] ?? '');
    $image_count = intval($_POST['image_count'] ?? 2);
    $image_urls = isset($_POST['image_urls']) ? array_map('esc_url_raw', $_POST['image_urls']) : [];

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

    if (!empty($extra_instructions)) {
        $prompt .= "**توضیحات اضافی از کاربر**:\n";
        $prompt .= $extra_instructions . "\n\n";
    }

    if (!empty($image_urls) && count($image_urls) > 0 && $image_count > 0) {
        $prompt .= "**تصاویر بارگذاری شده**:\n";
        $prompt .= "لطفاً از این تصاویر در محتوای HTML استفاده کنید (" . $image_count . " عکس را در متن قرار دهید):\n";
        foreach ($image_urls as $index => $url) {
            $prompt .= "- تصویر " . ($index + 1) . ": " . $url . "\n";
        }
        $prompt .= "عکس‌ها را به صورت <img src=\"URL\" alt=\"توضیح مناسب\" style=\"max-width:100%; border-radius:8px; margin:15px 0;\"/> در بین پاراگراف‌ها قرار دهید.\n\n";
    }

    $social_links = [];

    if (!empty($telegram)) {
        $social_links[] = ['type' => 'telegram', 'url' => $telegram, 'label' => 'کانال تلگرام', 'icon' => '📱'];
    }
    if (!empty($instagram)) {
        $social_links[] = ['type' => 'instagram', 'url' => $instagram, 'label' => 'پیج اینستاگرام', 'icon' => '📸'];
    }

    $prompt .= "**اطلاعات محصول**:\n";
    $prompt .= "- sku: " . $sku . "\n";
    $prompt .= "- product_name: " . $keyword . " " . $product_name . "\n";
    $prompt .= "- price: " . $price . "\n";
    $prompt .= "- colors: " . $colors . "\n";
    $prompt .= "- sizes: " . $sizes . "\n";
    $prompt .= "- size_chart: " . $size_chart . "\n";
    $prompt .= "- material: " . $material . "\n";
    $prompt .= "- جنسیت: " . $gender . "\n\n";
    $prompt .= "- **لینک‌های مرتبط**: \n";
    $prompt .= "  - لینک محصول مرتبط ۱: " . $related_1 . "\n";
    $prompt .= "  - لینک محصول مرتبط ۲: " . $related_2 . "\n";
    $prompt .= "  - لینک محصول مرتبط ۳: " . $related_3 . "\n";

    if (count($social_links) > 0) {
        $prompt .= "\n**لینک‌های شبکه اجتماعی**:\n";
        foreach ($social_links as $link) {
            $prompt .= "- " . $link['label'] . ": " . $link['url'] . "\n";
        }
        $prompt .= "این لینک‌ها را در بخش \"دعوت به خرید\" به صورت دکمه ساده نمایش بده (بدون gradient، فقط رنگ پس‌زمینه).\n\n";
    }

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
    $prompt .= "**نیازهای محتوا**:\n\n";
    $prompt .= "**فایل JSON**:\n";
    $prompt .= "- فایل JSON باید با نام [نام محصول]_product.json و نوع application/json تولید شود و این فیلدها را داشته باشد:\n";
    $prompt .= "  - **sku**: [کد محصول]\n";
    $prompt .= "  - **product_name**: [کلمه کلیدی اصلی] [نام محصول]\n";
    $prompt .= "  - **seo_title**: \"[کلمه کلیدی اصلی] [نام محصول] [جنسیت] - کد محصول [کد محصول به انگلیسی]\" (حدود ۸۰ کاراکتر)\n";
    $prompt .= "  - **meta_description**: ۱۵۰ تا ۱۶۰ کاراکتر، شامل \"[کلمه کلیدی اصلی] [نام محصول] [جنسیت]\"، اشاره به باکیفیت/ارزان و آدرس فروشگاه، مثلاً «خرید [کلمه کلیدی اصلی] [نام محصول] [جنسیت] باکیفیت و ارزان در " . $store_name . "، " . $city . ". کوچولوتون بدرخشه!»\n";
    $prompt .= "  - **permalink**: [کلمه کلیدی]-[نام محصول]-[کد محصول]-[جنسیت]\n";
    $prompt .= "  - **focus_keyword**: \"[کلمه کلیدی اصلی] [نام محصول]\"\n";
    $prompt .= "  - **short_description**: حدود ۱۲ تا ۱۵ کلمه، مثلاً «[کلمه کلیدی اصلی] [نام محصول] [جنسیت]، [جنس محصول]، باکیفیت/ارزان، شیک و راحت!»\n";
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
    $prompt .= "      - **priceCurrency**: \"IRR\"\n";
    $prompt .= "      - **availability**: \"https://schema.org/InStock\"\n";
    $prompt .= "      - **url**: \"[کلمه کلیدی اصلی]-[نام محصول]-[کد محصول]-[جنسیت]\"\n";
    $prompt .= "      - **seller**: { \"@type\": \"Organization\", \"name\": \"" . $store_name . "\" }\n";
    $prompt .= "      - **images**: [\"" . $store_url . "/images/[نام محصول]-1.jpg\", \"" . $store_url . "/images/[نام محصول]-2.jpg\", \"" . $store_url . "/images/[نام محصول]-3.jpg\", \"" . $store_url . "/images/[نام محصول]-4.jpg\"]\n";
    $prompt .= "      - **review**:\n";
    $prompt .= "        - [\n";
    $prompt .= "            {\n";
    $prompt .= "              \"@type\": \"Review\",\n";
    $prompt .= "              \"author\": {\"@type\": \"Person\", \"name\": \"کاربر\"},\n";
    $prompt .= "              \"reviewRating\": {\"@type\": \"Rating\", \"ratingValue\": \"4\", \"bestRating\": \"5\"},\n";
    $prompt .= "              \"reviewBody\": \"محصول باکیفیت\"\n";
    $prompt .= "            }\n";
    $prompt .= "          ]\n";
    $prompt .= "      - **aggregateRating**:\n";
    $prompt .= "        - {\n";
    $prompt .= "            \"@type\": \"AggregateRating\",\n";
    $prompt .= "            \"ratingValue\": \"جمع امتیاز ها\",\n";
    $prompt .= "            \"reviewCount\": \"تعداد نظرات\"\n";
    $prompt .= "          }\n";
    $prompt .= "  - **alt_text_1 تا alt_text_4**: \"[کلمه کلیدی اصلی] [نام محصول] [رنگ ۱/رنگ ۲/رنگ ۳/رنگ ۴] [جنسیت] باکیفیت و ارزان\"\n";
    $prompt .= "  - **categories**: [\"لباس کودک\", \"[کلمه کلیدی اصلی]\", \"[جنسیت]\"]\n";
    $prompt .= "  - **tags**: [\"[کلمه کلیدی اصلی]\", \"ست [نام محصول]\", \"[جنس محصول]\", \"[جنسیت]\", \"باکیفیت/ارزان\"]\n";
    $prompt .= "  - **internal_links**: [\"" . $store_url . "/category/kids-clothing\", \"[لینک محصول مرتبط ۱]\", \"[لینک محصول مرتبط ۲]\", \"[لینک محصول مرتبط ۳]\"]\n";
    $prompt .= "  - **outbound_links**: [\"[لینک تلگرام]\"]\n";
    $prompt .= "  - **content_length**: \"" . $content_word_count . " کلمه\"\n";
    $prompt .= "  - **headings**:\n";
    $prompt .= "    - **h2**: \"[کلمه کلیدی اصلی] [نام محصول] [جنسیت] و ویژگی‌های جذاب آن\"\n";
    $prompt .= "    - **h3**: \"چرا [کلمه کلیدی اصلی] [نام محصول] بخریم؟\"\n";
    $prompt .= "    - **h3**: \"جنس محصول\"\n";
    $prompt .= "    - **h3**: \"رنگ‌بندی\"\n";
    $prompt .= "    - **h3**: \"راهنمای سایز [کلمه کلیدی اصلی] [نام محصول]\"\n";
    $prompt .= "    - **h3**: \"ویژگی‌های کلیدی\"\n";
    $prompt .= "    - **h3**: \"گروه هدف\"\n";
    $prompt .= "    - **h4**: \"چرا [کلمه کلیدی اصلی] [نام محصول] خاص است؟\"\n";
    $prompt .= "    - **h3**: \"چگونه استایل را تکمیل کنیم؟\"\n";
    $prompt .= "    - **h3**: \"دعوت به خرید\"\n";
    $prompt .= "- **keyword_density**: چگالی واقعی کلمه کلیدی \"[کلمه کلیدی اصلی] [نام محصول]\" را بر اساس متن description محاسبه کنید و به صورت عدد (مثلاً 2.1) وارد کنید\n";
    $prompt .= "  - **price**: [قیمت به تومان]\n";
    $prompt .= "  - **stock**: " . $stock . " (عدد موجودی - مثلاً 50، 100، 200)\n";
    $prompt .= "  - **stock_status**: \"instock\"\n";
    $prompt .= "  - **sitemap_status**: \"در انتظار\"\n";
    $prompt .= "  - **index_status**: \"در انتظار\"\n";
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
    $prompt .= "<h2>[کلمه کلیدی اصلی] [نام محصول] [جنسیت] و ویژگی‌های جذاب آن</h2>\n";
    $prompt .= "<h3>چرا [کلمه کلیدی اصلی] [نام محصول] بخریم؟</h3>\n";
    $prompt .= "<h3>جنس محصول</h3>\n";
    $prompt .= "<h3>رنگ‌بندی</h3>\n";
    $prompt .= "<h3>راهنمای سایز [کلمه کلیدی اصلی] [نام محصول]</h3>\n";
    $prompt .= "<h3>ویژگی‌های کلیدی</h3>\n";
    $prompt .= "<h3>گروه هدف</h3>\n";
    $prompt .= "<h4>چرا [کلمه کلیدی اصلی] [نام محصول] خاص است؟</h4>\n";
    $prompt .= "حتما جدولی ایجاد کن و سایز بندی ها رو جدولی کن\n";
    $prompt .= "<h3>نکات نگهداری برای افزایش دوام</h3>\n";
    $prompt .= "<h3>سوالات متداول (FAQ)</h3>\n";
    $prompt .= "<h3>چگونه استایل را تکمیل کنیم؟</h3>\n";
    $prompt .= "در این بخش، 3 محصول مرتبط را به صورت کارت معرفی کنید:\n";
    $prompt .= "برای هر محصول، یک div با استایل زیر بسازید:\n";
    $prompt .= "<div style=\"border:2px solid #e0e0e0; border-radius:10px; padding:15px; margin:10px 0; background:#f9f9f9;\">\n";
    $prompt .= "  <h4 style=\"color:#2563eb; margin-top:0;\">[عنوان محصول مرتبط]</h4>\n";
    $prompt .= "  <p>[توضیح کوتاه درباره محصول - 1-2 جمله]</p>\n";
    $prompt .= "  <a href=\"[لینک محصول]\" style=\"display:inline-block; background:#2563eb; color:#fff; padding:10px 20px; border-radius:5px; text-decoration:none; font-weight:bold;\">مشاهده محصول</a>\n";
    $prompt .= "</div>\n";
    $prompt .= "<h3>دعوت به خرید</h3>\n";
    $prompt .= "فقط آدرس فروشگاه، شماره تماس" . (count($social_links) > 0 ? " و لینک‌های شبکه اجتماعی به صورت دکمه" : "") . " را ذکر کن:\n";
    $prompt .= "<p>برای خرید این محصول می‌توانید به فروشگاه " . $store_name . " مراجعه کنید:</p>\n";
    $prompt .= "<p><strong>آدرس:</strong> " . $street_address . ", " . $city . ", Iran, Postal Code: " . $postal_code . "</p>\n";
    $prompt .= "<p><strong>تلفن:</strong> " . $phone . "</p>\n";

    if (count($social_links) > 0) {
        $prompt .= "<p>ما را در شبکه‌های اجتماعی دنبال کنید:</p>\n";
        foreach ($social_links as $link) {
            $bg_color = ($link['type'] === 'telegram') ? '#0088cc' : '#e4405f';
            $prompt .= "<a href=\"" . $link['url'] . "\" style=\"background:" . $bg_color . "; color:#fff; padding:8px 16px; border-radius:5px; text-decoration:none; display:inline-block; margin:5px;\">" . $link['icon'] . " " . $link['label'] . "</a> ";
        }
        $prompt .= "\n";
    }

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
