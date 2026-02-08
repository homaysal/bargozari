<?php
/**
 * Schema Markup & SEO
 * 
 * مدیریت Schema.org و تنظیمات سئو
 * 
 * @package Simple_Product_Manager
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}


// Schema Markup
function spf_add_schema_markup($post_id, $json_data = null) {
    // If no JSON data provided, use basic product data
    if (!$json_data) {
        $product = wc_get_product($post_id);
        if (!$product) return;
        
        $product_name = $product->get_name();
        $description = wp_strip_all_tags($product->get_description());
        $price = $product->get_price();
        $stock = $product->get_stock_quantity();
        $sku = $product->get_sku();
        
        $json_data = [
            'product_name' => $product_name,
            'description' => $description,
            'price' => $price,
            'stock' => $stock,
            'sku' => $sku,
            'schema' => [
                'brand' => ['name' => 'خوش‌تیپ کوچولو']
            ]
        ];
    }

    // دریافت داده‌های پایه
    $product_name = !empty($json_data['product_name']) ? sanitize_text_field($json_data['product_name']) : get_the_title($post_id);
    $description = !empty($json_data['short_description']) ? wp_strip_all_tags($json_data['short_description']) : (!empty($json_data['description']) ? wp_strip_all_tags($json_data['description']) : get_post_field('post_content', $post_id));
    $price = !empty($json_data['price']) ? floatval(spf_convert_persian_to_english($json_data['price'])) : get_post_meta($post_id, '_price', true);
    $stock = !empty($json_data['stock']) ? intval(spf_convert_persian_to_english($json_data['stock'])) : get_post_meta($post_id, '_stock', true);
    $sku = !empty($json_data['sku']) ? sanitize_text_field($json_data['sku']) : get_post_meta($post_id, '_sku', true);

    // لاگ داده‌های JSON برای دیباگ
    error_log('SPF Debug: JSON data for schema markup of product ID ' . $post_id . ': ' . print_r($json_data, true));

    // دریافت تصاویر
    $image_ids = [];
    if (!empty($json_data['images'])) {
        $image_urls = array_map('trim', explode(',', $json_data['images']));
        foreach ($image_urls as $url) {
            if ($url && filter_var($url, FILTER_VALIDATE_URL)) {
                $attachment_id = spf_upload_image_from_url($url, $post_id);
                if ($attachment_id) {
                    $image_ids[] = $attachment_id;
                    error_log('SPF Debug: Uploaded image ID ' . $attachment_id . ' for product ID ' . $post_id);
                }
            }
        }
    } else {
        $thumbnail_id = get_post_thumbnail_id($post_id);
        if ($thumbnail_id) {
            $image_ids[] = $thumbnail_id;
        }
        $gallery_ids = explode(',', get_post_meta($post_id, '_product_image_gallery', true));
        $image_ids = array_merge($image_ids, array_filter($gallery_ids));
    }
    $images = array_map(function($id) { return wp_get_attachment_url($id); }, array_filter($image_ids));

    // ساخت BreadcrumbList چندسطحی
    $breadcrumb_items = [];
    $position = 1;

    // اضافه کردن "خانه"
    $breadcrumb_items[] = [
        '@type' => 'ListItem',
        'position' => $position++,
        'item' => [
            '@type' => 'Thing',
            'id' => esc_url(home_url('/')),
            'name' => 'خانه'
        ]
    ];

    // دریافت دسته‌بندی‌های محصول
    $categories = wp_get_post_terms($post_id, 'product_cat', ['fields' => 'all']);
    $primary_category = !empty($categories) ? $categories[0] : null;

    if ($primary_category) {
        // دریافت والدین دسته‌بندی
        $ancestors = get_ancestors($primary_category->term_id, 'product_cat', 'taxonomy');
        $ancestors = array_reverse($ancestors); // مرتب‌سازی از والد به فرزند

        // اضافه کردن دسته‌بندی‌های والد
        foreach ($ancestors as $ancestor_id) {
            $ancestor = get_term($ancestor_id, 'product_cat');
            if ($ancestor && !is_wp_error($ancestor)) {
                $breadcrumb_items[] = [
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'item' => [
                        '@type' => 'Thing',
                        'id' => esc_url(get_term_link($ancestor->term_id, 'product_cat')),
                        'name' => esc_js($ancestor->name)
                    ]
                ];
            }
        }

        // اضافه کردن دسته‌بندی اصلی
        $breadcrumb_items[] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'item' => [
                '@type' => 'Thing',
                'id' => esc_url(get_term_link($primary_category->term_id, 'product_cat')),
                'name' => esc_js($primary_category->name)
            ]
        ];
    }

    // اضافه کردن محصول
    $breadcrumb_items[] = [
        '@type' => 'ListItem',
        'position' => $position,
        'item' => [
            '@type' => 'Thing',
            'id' => esc_url(get_permalink($post_id)),
            'name' => esc_js($product_name)
        ]
    ];

    // ساخت اسکیمای BreadcrumbList
    $breadcrumb_schema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        '@id' => esc_url(get_permalink($post_id)) . '#breadcrumb',
        'itemListElement' => $breadcrumb_items
    ];

    // ساخت اسکیمای محصول
    $schema = [
        '@context' => 'https://schema.org/',
        '@type' => 'Product',
        'name' => esc_js($product_name),
        'description' => esc_js($description),
        'sku' => esc_js($sku ?: 'KH' . $post_id),
        'image' => array_map('esc_url', $images),
        'brand' => [
            '@type' => 'Brand',
            'name' => !empty($json_data['schema']['brand']['name']) ? sanitize_text_field($json_data['schema']['brand']['name']) : 'خوش‌تیپ کوچولو'
        ],
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'IRR',
            'price' => esc_js($price ?: 0),
            'priceValidUntil' => !empty($json_data['schema']['offers']['priceValidUntil']) ? $json_data['schema']['offers']['priceValidUntil'] : '2026-12-31',
            'availability' => $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'url' => esc_url(get_permalink($post_id)),
            'seller' => [
                '@type' => 'Organization',
                'name' => 'خوش‌تیپ کوچولو',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => '17 Shahrivar, Axon Passage, Floor +2, Unit 83',
                    'addressLocality' => 'Mashhad',
                    'addressCountry' => 'IR',
                    'postalCode' => '9175778523'
                ],
                'telephone' => '+989222806179'
            ],
            'shippingDetails' => [
                '@type' => 'OfferShippingDetails',
                'shippingRate' => [
                    '@type' => 'MonetaryAmount',
                    'value' => 450000,
                    'currency' => 'IRR'
                ],
                'shippingDestination' => [
                    '@type' => 'DefinedRegion',
                    'addressCountry' => 'IR',
                    'name' => 'Mashhad'
                ],
                'deliveryTime' => [
                    '@type' => 'ShippingDeliveryTime',
                    'handlingTime' => [
                        '@type' => 'QuantitativeValue',
                        'minValue' => 1,
                        'maxValue' => 2,
                        'unitCode' => 'DAY'
                    ],
                    'transitTime' => [
                        '@type' => 'QuantitativeValue',
                        'minValue' => 2,
                        'maxValue' => 5,
                        'unitCode' => 'DAY'
                    ]
                ]
            ],
            'hasMerchantReturnPolicy' => [
                '@type' => 'MerchantReturnPolicy',
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays' => 2,
                'returnMethod' => 'https://schema.org/ReturnByMail',
                'returnFees' => 'https://schema.org/FreeReturn',
                'applicableCountry' => 'IR'
            ]
        ],
    ];

    // دریافت focus_keyword و اضافه کردن به schema
    $focus_keyword = get_post_meta($post_id, 'rank_math_focus_keyword', true);
    if ($focus_keyword) {
        $schema['mainEntityOfPage'] = [
            "@type" => "WebPage",
            "@id" => esc_url(get_permalink($post_id)),
            "potentialAction" => [
                "@type" => "SearchAction",
                "target" => esc_url(home_url('?s=' . urlencode($focus_keyword))) . "&post_type=product",
                "query-input" => "required name=search_term_string"
            ]
        ];
    }

    // اضافه کردن review از JSON
    if (!empty($json_data['schema']['review']) && is_array($json_data['schema']['review'])) {
        $schema['review'] = array_map(function($review) {
            return [
                '@type' => 'Review',
                'author' => [
                    '@type' => 'Person',
                    'name' => !empty($review['author']['name']) ? sanitize_text_field($review['author']['name']) : 'ناشناس'
                ],
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => !empty($review['reviewRating']['ratingValue']) ? sanitize_text_field($review['reviewRating']['ratingValue']) : '5',
                    'bestRating' => !empty($review['reviewRating']['bestRating']) ? sanitize_text_field($review['reviewRating']['bestRating']) : '5'
                ],
                'reviewBody' => !empty($review['reviewBody']) ? sanitize_text_field($review['reviewBody']) : 'بدون نظر'
            ];
        }, $json_data['schema']['review']);
        error_log('SPF Debug: Added reviews to schema for product ID ' . $post_id . ': ' . print_r($schema['review'], true));
    }

    // اضافه کردن aggregateRating از JSON
    if (!empty($json_data['schema']['aggregateRating']) && is_array($json_data['schema']['aggregateRating'])) {
        $schema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => !empty($json_data['schema']['aggregateRating']['ratingValue']) ? sanitize_text_field($json_data['schema']['aggregateRating']['ratingValue']) : '0',
            'reviewCount' => !empty($json_data['schema']['aggregateRating']['reviewCount']) ? intval($json_data['schema']['aggregateRating']['reviewCount']) : 0
        ];
        error_log('SPF Debug: Added aggregateRating to schema for product ID ' . $post_id . ': ' . print_r($schema['aggregateRating'], true));
    }

    $video_type = get_post_meta($post_id, '_astra_video_type', true);
    if (!empty($video_type)) {
        $video_url = '';
        $video_thumbnail = '';
        $video_duration = 'PT0M0S';
        $youtube_id = '';
        
        if ($video_type === 'media') {
            $video_media_id = get_post_meta($post_id, '_astra_video_media_id', true);
            if ($video_media_id) {
                $video_url = wp_get_attachment_url($video_media_id);
                $video_thumbnail = wp_get_attachment_image_url($video_media_id, 'medium');
                
                $video_duration_seconds = get_post_meta($video_media_id, '_wp_attachment_metadata', true);
                if ($video_duration_seconds && isset($video_duration_seconds['length'])) {
                    $seconds = intval($video_duration_seconds['length']);
                    $hours = intdiv($seconds, 3600);
                    $minutes = intdiv($seconds % 3600, 60);
                    $secs = $seconds % 60;
                    
                    if ($hours > 0) {
                        $video_duration = sprintf('PT%dH%dM%dS', $hours, $minutes, $secs);
                    } else {
                        $video_duration = sprintf('PT%dM%dS', $minutes, $secs);
                    }
                }
            }
        } else {
            $video_url = get_post_meta($post_id, '_astra_video_url', true);
            
            if (strpos($video_url, 'youtube.com') !== false || strpos($video_url, 'youtu.be') !== false) {
                preg_match('/(?:youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $video_url, $matches);
                if (!empty($matches[1])) {
                    $youtube_id = $matches[1];
                    $video_thumbnail = 'https://img.youtube.com/vi/' . $youtube_id . '/maxresdefault.jpg';
                    $video_url = 'https://www.youtube.com/watch?v=' . $youtube_id; // استفاده از URL استاندارد
                }
            } elseif (strpos($video_url, 'vimeo.com') !== false) {
                preg_match('/vimeo\.com\/(\d+)/', $video_url, $matches);
                if (!empty($matches[1])) {
                    $vimeo_id = $matches[1];
                    $video_thumbnail = 'https://vimeo.com/api/v2/video/' . $vimeo_id . '.json';
                    // سعی کنید thumbnail را دریافت کنید
                    $response = wp_remote_get($video_thumbnail);
                    if (!is_wp_error($response)) {
                        $data = json_decode(wp_remote_retrieve_body($response), true);
                        if (isset($data[0]['thumbnail_large'])) {
                            $video_thumbnail = $data[0]['thumbnail_large'];
                        }
                    }
                }
            } elseif (strpos($video_url, 'aparat.com') !== false) {
                preg_match('/aparat\.com\/v\/([a-zA-Z0-9]+)/', $video_url, $matches);
                if (!empty($matches[1])) {
                    // Aparat thumbnail
                    $video_thumbnail = 'https://www.aparat.com/media/img/' . $matches[1] . '.jpg';
                }
            }
        }
        
        if (!empty($video_url)) {
            $video_description = wp_strip_all_tags(get_the_excerpt($post_id)) ?: substr(wp_strip_all_tags(get_post_field('post_content', $post_id)), 0, 300);
            
            $thumbnail_url = $video_thumbnail;
            if (empty($thumbnail_url)) {
                // اگر thumbnail انتخاب نشده، از تصویر محصول استفاده کن
                $thumbnail_url = get_the_post_thumbnail_url($post_id, 'medium');
            }
            if (empty($thumbnail_url)) {
                // اگر تصویر محصول نیست، از placeholder استفاده کن
                $thumbnail_url = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="400" height="225"%3E%3Crect fill="%23ccc" width="400" height="225"/%3E%3C/svg%3E';
            }
            
            $schema['video'] = [
                '@type' => 'VideoObject',
                'name' => get_the_title($post_id),
                'description' => $video_description,
                'duration' => $video_duration,
                'contentUrl' => $video_url,
                'embedUrl' => !empty($youtube_id) ? 'https://www.youtube.com/embed/' . $youtube_id : $video_url,
                'uploadDate' => get_the_date('c', $post_id),
                'thumbnailUrl' => $thumbnail_url,
                'keywords' => get_post_field('post_excerpt', $post_id) ?: implode(', ', wp_get_post_terms($post_id, 'product_cat', array('fields' => 'names')))
            ];
        }
    }

    // ذخیره اسکیمای محصول
    $schema_json = json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    update_post_meta($post_id, '_schema_markup', $schema_json);
    error_log('SPF Debug: Schema markup saved for product ID ' . $post_id . ': ' . $schema_json);

    // ذخیره اسکیمای BreadcrumbList
    $breadcrumb_schema_json = json_encode($breadcrumb_schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    update_post_meta($post_id, '_breadcrumb_schema', $breadcrumb_schema_json);
    error_log('SPF Debug: Breadcrumb schema saved for product ID ' . $post_id . ': ' . $breadcrumb_schema_json);

    // Update Rank Math SEO Analysis cache
    if (function_exists('rank_math_the_content')) {
        delete_post_meta($post_id, '_rank_math_content');
    }

    // Clear any caching
    if (function_exists('wp_cache_flush')) {
        wp_cache_flush();
    }
}

// نمایش Schema برای محصول و Breadcrumb در صفحات محصول
add_action('wp_head', function() {
    if (is_product()) {
        global $post;
        static $schema_displayed = false; // جلوگیری از اجرای چندباره
        if ($schema_displayed) {
            return;
        }
        $product_schema = get_post_meta($post->ID, '_schema_markup', true);
        $breadcrumb_schema = get_post_meta($post->ID, '_breadcrumb_schema', true);
        if ($product_schema) {
            echo '<script type="application/ld+json">' . $product_schema . '</script>' . "\n";
        }
        if ($breadcrumb_schema) {
            echo '<script type="application/ld+json">' . $breadcrumb_schema . '</script>' . "\n";
        }
        $schema_displayed = true;
    }
}, 5); // Higher priority to ensure it loads before Rank Math

// Integrate with Rank Math schema
add_filter('rank_math/snippet/rich_snippet_product_entity', function($entity) {
    global $post;
    if (is_product() && $post) {
        $custom_schema = get_post_meta($post->ID, '_schema_markup', true);
        if ($custom_schema) {
            $schema_data = json_decode($custom_schema, true);
            if ($schema_data && isset($schema_data['offers'])) {
                $entity['offers'] = $schema_data['offers'];
            }
            if (isset($schema_data['aggregateRating'])) {
                $entity['aggregateRating'] = $schema_data['aggregateRating'];
            }
            if (isset($schema_data['review'])) {
                $entity['review'] = $schema_data['review'];
            }
            if (isset($schema_data['video'])) {
                $entity['video'] = $schema_data['video'];
            }
        }
    }
    return $entity;
});

// Ensure Rank Math uses our custom title and description
add_filter('rank_math/frontend/title', function($title) {
    if (is_product()) {
        global $post;
        $custom_title = get_post_meta($post->ID, 'rank_math_title', true);
        if ($custom_title) {
            return $custom_title;
        }
    }
    return $title;
});

add_filter('rank_math/frontend/description', function($description) {
    if (is_product()) {
        global $post;
        $custom_desc = get_post_meta($post->ID, 'rank_math_description', true);
        if ($custom_desc) {
            return $custom_desc;
        }
    }
    return $description;
});

// Clear Rank Math cache when post is updated
add_action('save_post', function($post_id) {
    if (get_post_type($post_id) === 'product') {
        if (function_exists('rank_math_the_content')) {
            delete_post_meta($post_id, '_rank_math_content');
        }
        // Clear object cache for this post
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($post_id, 'posts');
            wp_cache_delete($post_id, 'post_meta');
        }
    }
}, 10, 1);

// SEO meta optimization with Rank Math - Additional filters
add_filter('rank_math/frontend/title', function ($title) {
    if (!is_product()) return $title;
    global $post;
    $seo_title = get_post_meta($post->ID, 'rank_math_title', true);
    return $seo_title ?: $title;
}, 20);

add_filter('rank_math/frontend/description', function ($description) {
    if (!is_product()) return $description;
    global $post;
    $meta_description = get_post_meta($post->ID, 'rank_math_description', true);
    return $meta_description ?: $description;
}, 20);

add_filter('rank_math/frontend/keywords', function ($keywords) {
    if (!is_product()) return $keywords;
    global $post;
    $focus_keyword = get_post_meta($post->ID, 'rank_math_focus_keyword', true);
    return $focus_keyword ?: $keywords;
}, 20);

// Add Open Graph and Twitter Card meta tags with higher priority
add_action('wp_head', function () {
    if (!is_product()) return;
    global $post;
    
    static $og_displayed = false;
    if ($og_displayed) {
        return;
    }
    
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
    $og_displayed = true;
}, 2);

// Disable caching for product pages
add_action('template_redirect', function () {
    if (is_product()) {
        define('DONOTCACHEPAGE', true);
    }
});

// غیرفعال کردن Breadcrumb اسکیمای Rank Math
add_filter('rank_math/json_ld', function($data, $jsonld) {
    if (is_product() && isset($data['Breadcrumbs'])) {
        unset($data['Breadcrumbs']);
    }
    return $data;
}, 99, 2);

// Add meta box for SEO status in product edit page
add_action('add_meta_boxes', function() {
    add_meta_box(
        'spf_seo_status',
        'وضعیت سئو بارگذاری سریع',
        'spf_seo_status_meta_box_callback',
        'product',
        'side',
        'high'
    );
});

function spf_seo_status_meta_box_callback($post) {
    $seo_title = get_post_meta($post->ID, 'rank_math_title', true);
    $meta_description = get_post_meta($post->ID, 'rank_math_description', true);
    $focus_keyword = get_post_meta($post->ID, 'rank_math_focus_keyword', true);
    $sent_to_telegram = get_post_meta($post->ID, '_spf_sent_to_telegram', true);
    
    echo '<div style="padding: 10px;">';
    echo '<p><strong>عنوان سئو:</strong> ' . ($seo_title ? '<span style="color: green;">✓ تنظیم شده</span>' : '<span style="color: red;">✗ تنظیم نشده</span>') . '</p>';
    echo '<p><strong>توضیحات متا:</strong> ' . ($meta_description ? '<span style="color: green;">✓ تنظیم شده</span>' : '<span style="color: red;">✗ تنظیم نشده</span>') . '</p>';
    echo '<p><strong>کلمه کلیدی:</strong> ' . ($focus_keyword ? '<span style="color: green;">✓ ' . esc_html($focus_keyword) . '</span>' : '<span style="color: orange;">● در انتظار انتشار</span>') . '</p>';
    echo '<hr style="margin: 10px 0;">';
    echo '<p><strong>ارسال به تلگرام:</strong> ' . ($sent_to_telegram === 'yes' ? '<span style="color: green;">✓ ارسال شده</span>' : '<span style="color: orange;">● در انتظار انتشار</span>') . '</p>';
    echo '</div>';
}
?>
