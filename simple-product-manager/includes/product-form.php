<?php
/**
 * Product Form
 * 
 * فرم اضافه کردن محصول جدید
 * 
 * @package Simple_Product Manager
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}


function spf_display_settings_page() {
    ?>
    <div class="wrap">
        <h1>تنظیمات بارگذاری سریع</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('spf_settings_group');
            do_settings_sections('spf-settings');
            submit_button();
            ?>
        </form>
        <br/>
        <!-- Adding Grok API test button -->
        <button id="spf_test_grok_api" class="button button-secondary">تست اتصال به گروک</button>
        <div id="spf_grok_test_result" style="margin-top: 10px;"></div>
        <br/>
        <button id="spf_help_button" class="button">راهنمای تنظیمات</button>
        <div id="spf_help_text" style="display: none; margin-top: 20px; border: 1px solid #ddd; padding: 10px;">
            <h2>راهنمای ساخت ربات تلگرام</h2>
            <ol>
                <li>به ربات <strong>@BotFather</strong> در تلگرام مراجعه کنید.</li>
                <li>دستور <code>/newbot</code> را ارسال کنید و نام و یوزرنیم دلخواه برای ربات خود انتخاب کنید.</li>
                <li>توکن دریافتی را در قسمت "توکن ربات تلگرام" وارد کنید.</li>
            </ol>
            <h2>ادمین کردن ربات در کانال</h2>
            <ol>
                <li>کانال یا گروه را باز کنید.</li>
                <li>به تنظیمات بروید و ربات را به عنوان ادمین اضافه کنید.</li>
            </ol>
            <h2>ارسال پیام به کانال‌های خصوصی</h2>
            <p>برای کانال‌های خصوصی، شناسه عددی مانند <code>-1001234567890</code> را وارد کنید.</p>
        </div>
        <br/>
        <p style="font-size:12px; text-align:center; color:#666;">
            طراحی افزونه‌های کاربردی برای فروشگاه شما<br/>
            t.me/HashemiPY
        </p>
        <script>
            jQuery(document).ready(function($){
                function getUploadedImageUrls() {
                    var imageUrls = [];
                    
                    // تصویر اصلی
                    var mainImgSrc = $('#spf_main_image_preview').attr('src');
                    if (mainImgSrc && mainImgSrc !== '/placeholder.svg' && mainImgSrc !== '') {
                        imageUrls.push(mainImgSrc);
                    }
                    
                    // تصاویر اضافی
                    $('#spf_additional_images_preview .spf-additional-image img').each(function() {
                        var imgSrc = $(this).attr('src');
                        if (imgSrc) {
                            imageUrls.push(imgSrc);
                        }
                    });
                    
                    return imageUrls;
                }

                $('#spf_help_button').click(function(e){
                    e.preventDefault();
                    $('#spf_help_text').toggle();
                });

                $('#spf_open_ai_modal').click(function(e) {
                    e.preventDefault();
                    
                    // Auto-fill fields from main form
                    if ($('#spf_focus_keyword').val()) {
                        $('#spf_ai_product_name').val($('#spf_focus_keyword').val());
                    } else {
                        $('#spf_ai_product_name').val($('#spf_product_name').val());
                    }
                    $('#spf_ai_sku').val($('#spf_sku').val());
                    $('#spf_ai_price').val($('#spf_price').val());
                    $('#spf_ai_stock').val($('#spf_stock').val());
                    $('#spf_ai_keyword').val($('#spf_focus_keyword').val());
                    
                    // Auto-fill colors and sizes from attributes if variable product
                    if ($('#spf_product_type').val() === 'variable') {
                        $('.spf-attribute-checkbox:checked').each(function() {
                            var attrLabel = $(this).data('attribute-label');
                            var attrName = $(this).data('attribute-name');
                            var values = $('.spf-attribute-values[data-attribute-name="' + attrName + '"]').val();
                            
                            if (attrLabel.toLowerCase().includes('رنگ') || attrName.toLowerCase().includes('color')) {
                                $('#spf_ai_colors').val(values.replace(/\./g, '، '));
                            }
                            if (attrLabel.toLowerCase().includes('سایز') || attrName.toLowerCase().includes('size')) {
                                $('#spf_ai_sizes').val(values.replace(/\./g, '، '));
                            }
                        });
                    }
                    
                    var imageCount = getUploadedImageUrls().length;
                    if (imageCount > 0) {
                        $('#spf_ai_image_count_display').text('تعداد عکس‌های بارگذاری شده: ' + imageCount);
                        $('#spf_ai_image_count_display').show();
                    } else {
                        $('#spf_ai_image_count_display').hide();
                    }
                    
                    aiModal.show();
                    formSection.show();
                    resultSection.hide();
                    loadingSection.hide();
                });

                $('#spf_close_ai_modal').click(function() {
                    aiModal.hide();
                });

                $(window).click(function(e) {
                    if (e.target.id === 'spf-ai-modal') {
                        aiModal.hide();
                    }
                });

                $('#spf_generate_with_ai').click(function(e) {
                    e.preventDefault();
                    
                    // Validate required fields
                    if (!$('#spf_ai_product_name').val()) {
                        alert('لطفاً ابتدا نام محصول را در فرم اصلی وارد کنید.');
                        return;
                    }
                    
                    if (!$('#spf_ai_keyword').val()) {
                        alert('لطفاً کلمه کلیدی اصلی را وارد کنید.');
                        return;
                    }
                    
                    formSection.hide();
                    resultSection.hide();
                    loadingSection.show();
                    
                    var aiData = {
                        action: 'spf_connect_grok',
                        _ajax_nonce: '<?php echo wp_create_nonce('spf_grok_nonce'); ?>',
                        product_name: $('#spf_ai_product_name').val(),
                        sku: $('#spf_ai_sku').val(),
                        price: $('#spf_ai_price').val(),
                        colors: $('#spf_ai_colors').val(),
                        sizes: $('#spf_ai_sizes').val(),
                        size_chart: $('#spf_ai_size_chart').val(),
                        material: $('#spf_ai_material').val(),
                        gender: $('#spf_ai_gender').val(),
                        related_1: $('#spf_ai_related_1').val(),
                        related_2: $('#spf_ai_related_2').val(),
                        related_3: $('#spf_ai_related_3').val(),
                        telegram: $('#spf_ai_telegram').val(),
                        instagram: $('#spf_ai_instagram').val(), // Fixed field name
                        keyword: $('#spf_ai_keyword').val(),
                        stock: $('#spf_ai_stock').val(),
                        review_user: $('#spf_ai_review_user').val(),
                        review_rating: $('#spf_ai_review_rating').val(),
                        review_platform: $('#spf_ai_review_platform').val(),
                        review_text: $('#spf_ai_review_text').val(),
                        total_rating: $('#spf_ai_total_rating').val(),
                        review_count: $('#spf_ai_review_count').val(),
                        extra_instructions: $('#spf_ai_extra_instructions').val(),
                        image_count: $('#spf_ai_image_count').val(),
                        image_urls: getUploadedImageUrls()
                    };
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: aiData,
                        timeout: 120000,
                        success: function(response) {
                            loadingSection.hide();
                            
                            if (response.success) {
                                $('#spf_ai_generated_description').val(response.data.description);
                                $('#spf_ai_generated_json').val(JSON.stringify(response.data.json, null, 2));
                                aiGeneratedData = response.data;
                                resultSection.show();
                            } else {
                                alert('خطا: ' + response.data);
                                formSection.show();
                            }
                        },
                        error: function(xhr, status, error) {
                            loadingSection.hide();
                            formSection.show();
                            alert('خطا در ارتباط با سرور: ' + error);
                        }
                    });
                });

                $('#spf_regenerate_ai').click(function(e) {
                    e.preventDefault();
                    resultSection.hide();
                    formSection.show();
                });

                // Function to apply AI generated content
                function applyAIContent() {
                    const jsonData = aiGeneratedData.json;
                    const htmlContent = aiGeneratedData.description; // Use 'description' for HTML content
                    
                    if (jsonData.focus_keyword) {
                        $('#spf_product_name').val(jsonData.focus_keyword);
                    }
                    if (jsonData.sku) {
                        $('#spf_sku').val(jsonData.sku);
                    }
                    if (jsonData.price) {
                        $('#spf_price').val(jsonData.price);
                    }
                    if (jsonData.stock) {
                        $('#spf_stock').val(jsonData.stock);
                    }
                    if (jsonData.focus_keyword) {
                        $('#spf_focus_keyword').val(jsonData.focus_keyword);
                    }
                    
                    // Fill JSON upload field
                    const jsonBlob = new Blob([JSON.stringify(jsonData, null, 2)], { type: 'application/json' });
                    const jsonFile = new File([jsonBlob], 'ai-generated.json', { type: 'application/json' });
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(jsonFile);
                    document.getElementById('spf_json_upload').files = dataTransfer.files;
                    $('#spf_json_upload').trigger('change');
                    
                    // Fill description field
                    $('#spf_site_description').val(htmlContent);
                    
                    aiModal.hide();
                    alert('محتوای تولید شده با موفقیت اعمال شد!');
                }

                $('#spf_apply_ai_content').click(function(e) {
                    e.preventDefault();
                    applyAIContent();
                });

                $('#spf_test_grok_api').click(function(e){
                    e.preventDefault();
                    var button = $(this);
                    var resultDiv = $('#spf_grok_test_result');
                    
                    button.prop('disabled', true).text('در حال تست...');
                    resultDiv.html('<p style="color: #666;">در حال اتصال به گروک...</p>');
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'spf_test_grok_connection',
                            _ajax_nonce: '<?php echo wp_create_nonce('spf_grok_nonce'); ?>'
                        },
                        success: function(response) {
                            if (response.success) {
                                resultDiv.html('<p style="color: green; font-weight: bold;">✓ اتصال موفق! API گروک به درستی کار می‌کند.</p>');
                            } else {
                                resultDiv.html('<p style="color: red; font-weight: bold;">✗ خطا: ' + response.data + '</p>');
                            }
                        },
                        error: function() {
                            resultDiv.html('<p style="color: red; font-weight: bold;">✗ خطا در ارتباط با سرور.</p>');
                        },
                        complete: function() {
                            button.prop('disabled', false).text('تست اتصال به گروک');
                        }
                    });
                });
            });
        </script>
    </div>
    <?php
}

// اضافه کردن استایل‌ها و اسکریپت‌ها
function spf_enqueue_scripts($hook) {
    if (!in_array($hook, ['toplevel_page_spf-custom-product', 'barput-sari_page_spf-settings', 'barput-sari_page_spf-edit-products', 'barput-sari_page_spf-prompt-settings'])) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_script('jquery');

    $custom_css = "
        /* ریست و تنظیمات پایه */
        .wrap {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .wrap h1 {
            color: #0f172a;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 24px;
            letter-spacing: -0.5px;
        }
        
        /* استایل فرم */
        .form-table {
            background: transparent;
            border-spacing: 0 12px;
            width: 100%;
        }
        
        .form-table th {
            width: 200px;
            padding: 16px 20px;
            font-weight: 600;
            color: #334155;
            font-size: 14px;
            vertical-align: top;
            text-align: right;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: none;
            border-radius: 12px 0 0 12px;
        }
        
        .form-table td {
            padding: 16px 20px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-right: none;
            border-radius: 0 12px 12px 0;
        }
        
        .form-table tr {
            display: table;
            width: 100%;
            margin-bottom: 0;
        }
        
        /* فیلدهای ورودی */
        .form-table input[type='text'],
        .form-table input[type='number'],
        .form-table textarea,
        .spf-select-field {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 14px;
            transition: all 0.2s ease;
            background: #ffffff;
            color: #1e293b;
            font-family: inherit;
        }
        
        .form-table input[type='text']:focus,
        .form-table input[type='number']:focus,
        .form-table textarea:focus,
        .spf-select-field:focus {
            outline: none;
            border-color: #8b5cf6;
            box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.1);
        }
        
        .form-table input[type='text'],
        .form-table textarea {
            width: 100%;
            max-width: 500px;
        }
        
        .form-table input[type='number'] {
            width: 140px;
        }
        
        .form-table textarea {
            min-height: 120px;
            resize: vertical;
            line-height: 1.6;
        }
        
        /* دراپ‌زون‌ها */
        #spf_json_upload_dropzone, 
        #spf_main_image_dropzone, 
        #spf_additional_images_dropzone {
            border: 2px dashed #cbd5e1;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            padding: 32px 24px;
            text-align: center;
            cursor: pointer;
            width: 100%;
            max-width: 400px;
            border-radius: 12px;
            transition: all 0.3s ease;
        }
        
        #spf_json_upload_dropzone:hover,
        #spf_main_image_dropzone:hover,
        #spf_additional_images_dropzone:hover {
            border-color: #8b5cf6;
            background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%);
            transform: translateY(-2px);
        }
        
        #spf_json_upload_dropzone p,
        #spf_main_image_dropzone p,
        #spf_additional_images_dropzone p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }
        
        /* باکس اعتبارسنجی JSON */
        #spf_json_validation_box {
            background: #f8fafc;
            padding: 16px;
            margin-top: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            max-width: 400px;
        }
        
        .spf-field-status {
            margin: 6px 0;
            color: #475569;
            font-size: 13px;
            padding: 4px 0;
        }
        
        .spf-field-status.valid {
            color: #10b981;
            font-weight: 500;
        }
        
        .spf-field-status.invalid {
            color: #ef4444;
            font-weight: 500;
        }
        
        /* پیش‌نمایش تصاویر */
        #spf_main_image_preview {
            max-width: 120px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
            margin-top: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        
        .spf-additional-image {
            display: inline-block;
            position: relative;
            margin: 0 8px 8px 0;
        }
        
        .spf-additional-image img {
            max-width: 90px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        
        .spf-remove-image {
            position: absolute;
            top: -8px;
            right: -8px;
            cursor: pointer;
            color: #fff;
            background: #ef4444;
            border: 2px solid #fff;
            padding: 4px 8px;
            border-radius: 50%;
            font-size: 12px;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4);
            transition: all 0.2s ease;
            line-height: 1;
        }
        
        .spf-remove-image:hover {
            background: #dc2626;
            transform: scale(1.15);
        }
        
        /* بخش نقشه‌برداری رنگ-تصویر */
        #spf_color_image_mapping_section {
            display: none;
            margin-top: 16px;
            padding: 20px;
            background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%);
            border: 2px solid #e9d5ff;
            border-radius: 12px;
        }
        
        #spf_color_image_mapping_section h3 {
            margin: 0 0 8px 0;
            font-size: 16px;
            color: #6b21a8;
            font-weight: 700;
        }
        
        #spf_color_image_mapping_section > p {
            color: #7c3aed;
            font-size: 13px;
            margin: 0 0 16px 0;
            line-height: 1.5;
        }
        
        .spf-image-color-item {
            display: inline-block;
            margin: 0 10px 10px 0;
            padding: 12px;
            background: #ffffff;
            border: 2px solid #e9d5ff;
            border-radius: 10px;
            width: 100px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(139, 92, 246, 0.1);
            transition: all 0.2s ease;
        }
        
        .spf-image-color-item:hover {
            box-shadow: 0 4px 16px rgba(139, 92, 246, 0.2);
            transform: translateY(-3px);
            border-color: #c084fc;
        }
        
        .spf-image-color-item img {
            max-width: 70px;
            height: 70px;
            object-fit: cover;
            display: block;
            margin: 0 auto 10px;
            border-radius: 6px;
            border: 2px solid #e9d5ff;
        }
        
        .spf-image-color-item strong {
            display: block;
            font-size: 11px;
            margin-bottom: 8px;
            color: #7c3aed;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .spf-color-select {
            width: 100%;
            padding: 6px 8px;
            border: 2px solid #e9d5ff;
            border-radius: 6px;
            font-size: 11px;
            background: #ffffff;
            transition: all 0.2s ease;
            color: #6b21a8;
            font-weight: 500;
        }
        
        .spf-color-select:focus {
            outline: none;
            border-color: #8b5cf6;
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
        }
        
        /* چک‌باکس‌ها */
        .form-table input[type='checkbox'] {
            margin-left: 8px;
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #8b5cf6;
        }
        
        .form-table label {
            cursor: pointer;
            font-size: 14px;
            color: #475569;
            font-weight: 500;
        }
        
        /* دکمه‌ها */
        .button-primary {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 0%) !important;
            border: none !important;
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.4) !important;
            text-shadow: none !important;
            padding: 12px 32px !important;
            height: auto !important;
            font-size: 15px !important;
            font-weight: 600 !important;
            border-radius: 10px !important;
            transition: all 0.3s ease !important;
            letter-spacing: 0.3px !important;
        }
        
        .button-primary:hover {
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%) !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(139, 92, 246, 0.5) !important;
        }
        
        .button {
            border-radius: 8px !important;
            padding: 8px 20px !important;
            height: auto !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            border: 2px solid #e2e8f0 !important;
            transition: all 0.2s ease !important;
        }
        
        .button:hover {
            border-color: #cbd5e1 !important;
            background: #f8f9fa !important;
        }
        
        /* پیام‌های راهنما */
        .form-table td p {
            margin: 8px 0 0 0;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }
        
        /* بخش ویژگی‌های متغیر */
        .form-table .spf-attribute-values {
            margin-top: 8px;
            width: 100%;
            max-width: 400px;
        }
        
        /* پیام موفقیت */
        .updated {
            border-right: 4px solid #10b981 !important;
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%) !important;
            padding: 16px 20px !important;
            border-radius: 10px !important;
            margin: 20px 0 !important;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.15) !important;
        }
        
        .updated p {
            margin: 0 !important;
            color: #047857 !important;
            font-weight: 600 !important;
            font-size: 14px !important;
        }
        
        /* استایل‌های موبایل */
        @media (max-width: 782px) {
            /* Minimal padding for mobile to maximize screen space */
            .wrap {
                padding: 0 5px;
            }
            
            .wrap h1 {
                font-size: 22px;
                margin-bottom: 20px;
            }
            
            .form-table {
                border-spacing: 0 8px;
            }
            
            .form-table th,
            .form-table td {
                display: block;
                width: 100% !important;
                padding: 10px 12px;
                border: 1px solid #e2e8f0;
            }
            
            .form-table th {
                border-radius: 12px 12px 0 0;
                border-bottom: none;
                padding-bottom: 8px;
            }
            
            .form-table td {
                border-radius: 0 0 12px 12px;
                padding-top: 12px;
            }
            
            .form-table input[type='text'],
            .form-table textarea,
            .spf-select-field {
                width: 100% !important;
                max-width: 100% !important;
            }
            
            .form-table input[type='number'] {
                width: 100% !important;
                max-width: 200px !important;
            }
            
            #spf_json_upload_dropzone,
            #spf_main_image_dropzone,
            #spf_additional_images_dropzone {
                max-width: 100%;
                padding: 20px 12px;
            }
            
            #spf_json_validation_box {
                max-width: 100%;
            }
            
            /* CHANGE: تخصیص رنگ به تصاویر: 3 عکس در یک ردیف با طراحی زیبا و منظم */
            .spf-color-mapping-container {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
                margin-top: 12px;
            }
            
            .spf-image-color-item {
                background: #ffffff;
                border: 2px solid #e9d5ff;
                border-radius: 8px;
                padding: 8px;
                text-align: center;
                box-shadow: 0 2px 6px rgba(139, 92, 246, 0.1);
                width: 100%;
                display: block;
                margin: 0;
                box-sizing: border-box;
            }
            
            .spf-image-color-item img {
                width: 100%;
                height: 55px;
                object-fit: cover;
                border-radius: 6px;
                margin: 0 auto 6px;
                border: 1px solid #e9d5ff;
                display: block;
            }
            
            .spf-image-color-item strong {
                display: block;
                font-size: 10px;
                margin-bottom: 6px;
                color: #7c3aed;
                font-weight: 600;
            }
            
            .spf-color-select {
                width: 100%;
                padding: 5px 4px;
                border: 1px solid #e9d5ff;
                border-radius: 5px;
                font-size: 10px;
                background: #faf5ff;
                color: #6b21a8;
                box-sizing: border-box;
            }
            
            .form-table .spf-attribute-values {
                max-width: 100%;
            }
            
            .button-primary {
                width: 100%;
                padding: 14px 24px !important;
            }
            
            /* CHANGE: تصویر اصلی به نصف سایز و 2 عکس در یک ردیف */
            #spf_main_image_preview {
                max-width: 60px;
            }
            
            /* CHANGE: تصاویر اضافی به نصف سایز و 2 عکس در یک ردیف */
            .spf-additional-image {
                display: inline-block;
                width: calc(50% - 4px);
                margin: 0 4px 8px 0;
            }
            
            .spf-additional-image:nth-child(2n) {
                margin-right: 0;
            }
            
            .spf-additional-image img {
                max-width: 100%;
                width: 100%;
            }
        }

        /* Removed duplicate 480px media query that was stacking fields */

        /* انیمیشن‌های ظریف */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .form-table tr {
            animation: fadeIn 0.3s ease;
        }
    ";
    wp_add_inline_style('wp-admin', $custom_css);
}

// نمایش فرم افزودن محصول
function spf_display_product_form() {
    if (isset($_GET['product_added']) && $_GET['product_added'] == 1) {
        echo '<div class="updated"><p>محصول با موفقیت اضافه شد!</p></div>';
    }

    $attribute_taxonomies = wc_get_attribute_taxonomies();
    $product_cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
    $channels = array_filter(array_map('trim', preg_split('/\s+/', get_option('spf_telegram_chat_ids', ''))));

    $default_sku = 1;
    $sku_query = new WP_Query([
        'post_type' => 'product',
        'posts_per_page' => 1,
        'meta_key' => '_sku',
        'orderby' => 'meta_value_num',
        'order' => 'DESC',
        'meta_query' => [['key' => '_sku', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC']]
    ]);
    if ($sku_query->have_posts()) {
        while ($sku_query->have_posts()) {
            $sku_query->the_post();
            $default_sku = intval(spf_convert_persian_to_english(get_post_meta(get_the_ID(), '_sku', true))) + 1;
        }
        wp_reset_postdata();
    }

    $last_products = get_posts([
        'post_type' => 'product',
        'posts_per_page' => 3,
        'post_status' => 'publish',
        'orderby' => 'date',
        'order' => 'DESC'
    ]);
    ?>
    <div class="wrap">
        <h1>افزودن محصول سفارشی جدید</h1>
        
        <!-- Adding AI generation button -->
        <button id="spf_open_ai_modal" class="button button-primary" style="margin-bottom: 20px; font-size: 16px; padding: 10px 20px;">
            🤖 تولید محتوا با هوش مصنوعی
        </button>
        <span id="spf_ai_image_count_display" style="margin-left: 20px; color: #666; font-weight: 500;"></span>

        <form method="post" action="" enctype="multipart/form-data">
            <div class="spf-form-container">
                <!-- تبدیل به لی‌اوت گرید -->
                <div class="spf-form-grid">
                    <!-- نام محصول - عرض کامل -->
                    <div class="spf-field spf-field-full">
                        <label for="spf_product_name">نام محصول:</label>
                        <input type="text" id="spf_product_name" name="spf_product_name" placeholder="نام محصول را وارد کنید" />
                        <span class="spf-field-help">اگر در فایل JSON نام محصول مشخص شده باشد، این فیلد نادیده گرفته می‌شود.</span>
                    </div>
                    
                    <!-- نوع محصول و دسته‌بندی - نصف عرض -->
                    <div class="spf-field spf-field-half">
                        <label for="spf_product_type">نوع محصول:</label>
                        <select id="spf_product_type" name="spf_product_type" class="spf-select-field">
                            <option value="variable" selected>محصول متغیر</option>
                            <option value="simple">محصول ساده</option>
                        </select>
                    </div>
                    
                    <div class="spf-field spf-field-half">
                        <label for="spf_product_category">دسته‌بندی محصول:</label>
                        <select id="spf_product_category" name="spf_product_category" class="spf-select-field">
                            <option value="">انتخاب کنید</option>
                            <?php foreach ($product_cats as $cat) : ?>
                                <option value="<?php echo esc_attr($cat->term_id); ?>"><?php echo esc_html($cat->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- کد محصول، قیمت، موجودی - سه ستون -->
                    <div class="spf-field spf-field-third">
                        <label for="spf_sku">کد محصول (SKU):</label>
                        <input type="text" id="spf_sku" name="spf_sku" value="<?php echo esc_attr($default_sku); ?>" />
                    </div>
                    
                    <div class="spf-field spf-field-third">
                        <label for="spf_price">قیمت (تومان):</label>
                        <input type="number" id="spf_price" name="spf_price" step="0.01" placeholder="قیمت" />
                    </div>
                    
                    <div class="spf-field spf-field-third">
                        <label for="spf_stock">موجودی کل:</label>
                        <input type="number" id="spf_stock" name="spf_stock" value="0" min="0" />
                    </div>
                    
                    <!-- فیلدهای محصول ساده -->
                    <div class="spf-field spf-field-half simple-only">
                        <label for="spf_quantity_options">گزینه‌های تعداد (عددی):</label>
                        <input type="text" id="spf_quantity_options" name="spf_quantity_options" placeholder="مثال: 4.8.12" />
                        <span class="spf-field-help">مقادیر را با نقطه جدا کنید (مثال: 4.8.12).</span>
                    </div>
                    
                    <div class="spf-field spf-field-half simple-only">
                        <label for="spf_min_quantity">حداقل تعداد خرید:</label>
                        <input type="number" id="spf_min_quantity" name="spf_min_quantity" value="4" min="1" />
                    </div>
                    
                    <!-- آپلود JSON - عرض کامل -->
                    <div class="spf-field spf-field-full">
                        <label>آپلود فایل JSON سئو:</label>
                        <div id="spf_json_upload_dropzone" class="spf-dropzone">
                            <p>فایل JSON را اینجا بکشید یا کلیک کنید</p>
                        </div>
                        <input type="file" id="spf_json_upload" name="spf_json_upload" accept=".json" style="display:none;" />
                        <div id="spf_json_validation_box"></div>
                    </div>
                    
                    <!-- توضیحات محصول سایت - عرض کامل -->
                    <div class="spf-field spf-field-full">
                        <label for="spf_site_description">توضیحات محصول سایت:</label>
                        <textarea id="spf_site_description" name="spf_site_description" placeholder="توضیحات محصول را برای سایت وارد کنید"></textarea>
                        <span class="spf-field-help">این توضیحات فقط برای سایت استفاده می‌شود و جایگزین توضیحات JSON می‌شود.</span>
                    </div>
                    
                    <!-- Added hidden field for SEO keyword -->
                    <input type="hidden" id="spf_focus_keyword" name="spf_focus_keyword" value="" />
                    
                    <!-- توضیحات تلگرام - عرض کامل -->
                    <div class="spf-field spf-field-full">
                        <label for="spf_telegram_description">شرح برای تلگرام:</label>
                        <textarea id="spf_telegram_description" name="spf_telegram_description" placeholder="شرح مختصری برای ارسال به تلگرام وارد کنید"></textarea>
                        <span class="spf-field-help">این شرح برای ارسال به کانال‌های تلگرام استفاده می‌شود و می‌تواند با شرح اصلی محصول متفاوت باشد.</span>
                    </div>
                    
                    <!-- ویژگی‌های متغیر - عرض کامل -->
                    <div class="spf-field spf-field-full variable-only">
                        <label>ویژگی‌های متغیر:</label>
                        <?php if ($attribute_taxonomies) : ?>
                            <div class="spf-attributes-container">
                                <?php foreach ($attribute_taxonomies as $index => $tax) :
                                    $attribute_taxonomy_name = wc_attribute_taxonomy_name($tax->attribute_name);
                                ?>
                                    <div class="spf-attribute-item">
                                        <label>
                                            <input type="checkbox" name="attributes[<?php echo esc_attr($index); ?>][enabled]" value="1" class="spf-attribute-checkbox" data-attribute-name="<?php echo esc_attr($attribute_taxonomy_name); ?>" data-attribute-label="<?php echo esc_attr($tax->attribute_label); ?>" />
                                            <?php echo esc_html($tax->attribute_label); ?>
                                        </label>
                                        <input type="hidden" name="attributes[<?php echo esc_attr($index); ?>][name]" value="<?php echo esc_attr($attribute_taxonomy_name); ?>" />
                                        <input type="text" name="attributes[<?php echo esc_attr($index); ?>][values]" placeholder="مقادیر را وارد کنید (با نقطه جدا)" class="spf-attribute-values" data-attribute-name="<?php echo esc_attr($attribute_taxonomy_name); ?>" />
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <p>هیچ ویژگی‌ای تعریف نشده است.</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- تصویر اصلی - نصف عرض -->
                    <div class="spf-field spf-field-half">
                        <label>تصویر اصلی:</label>
                        <div id="spf_main_image_dropzone" class="spf-dropzone">
                            <p>تصویر را اینجا بکشید یا کلیک کنید</p>
                        </div>
                        <img id="spf_main_image_preview" src="/placeholder.svg" class="spf-image-preview" style="display:none;" title="برای حذف کلیک کنید" />
                        <input type="hidden" id="spf_main_image" name="spf_main_image" value="" />
                    </div>
                    
                    <!-- تصاویر اضافی - نصف عرض -->
                    <div class="spf-field spf-field-half">
                        <label>تصاویر اضافی:</label>
                        <div id="spf_additional_images_dropzone" class="spf-dropzone">
                            <p>تصاویر را اینجا بکشید یا کلیک کنید</p>
                        </div>
                        <div id="spf_additional_images_preview" style="margin-top:10px;"></div>
                        <input type="hidden" id="spf_additional_images" name="spf_additional_images" value="" />
                    </div>
                    
                    <!-- نقشه‌برداری رنگ - عرض کامل -->
                    <div class="spf-field spf-field-full variable-only">
                        <label>تخصیص رنگ به تصاویر:</label>
                        <div id="spf_color_image_mapping_section">
                            <p class="spf-field-help">برای هر تصویر، رنگ‌های مرتبط را انتخاب کنید. این رنگ‌ها به واریاسیون‌های مربوطه اختصاص داده می‌شوند.</p>
                            <div id="spf_color_image_mapping_container" class="spf-color-mapping-container"></div>
                            <input type="hidden" id="spf_color_image_mapping" name="spf_color_image_mapping" value="" />
                        </div>
                    </div>
                    
                    <!-- CHANGE: اضافه کردن بخش ویدیو محصول پس از فیلدهای تصاویر -->
                    <!-- ویدیو محصول - عرض کامل -->
                    <div class="spf-field spf-field-full">
                        <label>ویدیو محصول:</label>
                        <div class="spf-video-section">
                            <style>
                                .spf-video-section { border: 1px solid #ddd; padding: 15px; border-radius: 5px; background: #f9f9f9; }
                                .spf-video-type { margin-bottom: 15px; }
                                .spf-video-type label { display: inline-block; margin-right: 20px; margin-bottom: 0; font-weight: normal; }
                                .spf-video-field { display: none; margin-bottom: 15px; }
                                .spf-video-field.active { display: block; }
                                .spf-video-field label { display: block; margin-bottom: 8px; font-weight: 600; }
                                .spf-video-field input[type="url"], 
                                .spf-video-field input[type="text"] { width: 100%; margin-bottom: 8px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
                                .spf-video-preview { margin-top: 15px; padding: 10px; background: white; border: 1px solid #ddd; border-radius: 4px; }
                                .spf-video-preview video, 
                                .spf-video-preview iframe { max-width: 100%; height: auto; max-height: 300px; }
                                .spf-remove-video { display: inline-block; margin-top: 10px; color: #d63638; cursor: pointer; }
                                .spf-help-text { font-size: 12px; color: #666; margin-top: 5px; }
                            </style>
                            
                            <div class="spf-video-type">
                                <label>
                                    <input type="radio" name="spf_video_type" value="media" checked>
                                    انتخاب ویدیو از کتابخانه رسانه
                                </label>
                                <label>
                                    <input type="radio" name="spf_video_type" value="external">
                                    درج لینک خارجی
                                </label>
                            </div>
                            
                            <!-- کتابخانه رسانه -->
                            <div class="spf-video-field media-field active">
                                <label>انتخاب ویدیو:</label>
                                <button type="button" class="button spf-select-video-btn">انتخاب ویدیو</button>
                                <input type="hidden" id="spf_video_media_id" name="spf_video_media_id" value="">
                                <div class="spf-video-preview" id="spf-video-media-preview" style="display: none;">
                                    <video controls width="100%">
                                        <source src="" type="video/mp4">
                                    </video>
                                    <div class="spf-remove-video" onclick="document.getElementById('spf_video_media_id').value=''; document.getElementById('spf-video-media-preview').style.display='none';">حذف ویدیو</div>
                                </div>
                            </div>
                            
                            <!-- لینک خارجی -->
                            <div class="spf-video-field external-field">
                                <label>لینک ویدیو:</label>
                                <input type="url" id="spf_video_url" name="spf_video_url" placeholder="https://youtube.com/... یا https://vimeo.com/... یا لینک مستقیم">
                                <div class="spf-help-text">پشتیبانی از: YouTube, Vimeo, Aparat, یا لینک مستقیم MP4</div>
                                <div class="spf-video-preview" id="spf-video-external-preview" style="display: none;"></div>
                            </div>
                            
                            <div class="spf-help-text" style="margin-top: 15px;">
                                <strong>نکات:</strong><br>
                                • ویدیوها برای سئو بهینه‌سازی می‌شوند<br>
                                • Schema.org Structured Data به‌طور خودکار اضافه می‌شود<br>
                                • ویدیوها در Video Sitemap برای Google قرار می‌گیرند
                            </div>
                        </div>
                    </div>

                    <!-- کانال‌های تلگرام - عرض کامل -->
                    <div class="spf-field spf-field-full">
                        <label>انتخاب کانال‌های تلگرام:</label>
                        <?php if (!empty($channels)) : ?>
                            <div class="spf-channels-container">
                                <?php foreach ($channels as $channel) : ?>
                                    <div class="spf-channel-item">
                                        <input type="checkbox" name="spf_selected_channels[]" value="<?php echo esc_attr($channel); ?>" id="channel_<?php echo esc_attr(sanitize_title($channel)); ?>">
                                        <label for="channel_<?php echo esc_attr(sanitize_title($channel)); ?>"><?php echo esc_html($channel); ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <p class="spf-field-help">تنظیماتی جهت نمایش کانال وجود ندارد.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- دکمه ارسال -->
                <div class="spf-submit-container">
                    <?php wp_nonce_field('spf_product_form', 'spf_product_nonce'); ?>
                    <input type="submit" name="spf_submit_product" class="button-primary" value="افزودن محصول" />
                </div>
            </div>
        </form>
    </div>

    <!-- AI Modal -->
    <div id="spf-ai-modal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); align-items: flex-start; padding-top: 60px;">
        <div id="spf-ai-modal-content" style="background-color: #fefefe; margin: 0 auto; padding: 30px; border: 1px solid #888; width: 90%; max-width: 900px; border-radius: 8px; max-height: calc(90vh - 60px); overflow-y: auto;">
            <style>
                /* بهبود ریسپانسیو بودن مودال با حاشیه‌های مناسب */
                @media (max-width: 1024px) {
                    #spf-ai-modal-content {
                        width: 85% !important;
                        max-width: 700px !important;
                        margin: 3% auto !important;
                        padding: 25px !important;
                    }
                }
                @media (max-width: 768px) {
                    #spf-ai-modal-content {
                        width: 80% !important;
                        max-width: 600px !important;
                        margin: 5% auto !important;
                        padding: 20px !important;
                    }
                }
                @media (max-width: 480px) {
                    #spf-ai-modal-content {
                        width: 85% !important;
                        margin: 5% auto !important;
                        padding: 15px !important;
                        max-height: 85vh !important;
                    }
                }
                @media (max-width: 360px) {
                    #spf-ai-modal-content {
                        width: 90% !important;
                        margin: 3% auto !important;
                        padding: 12px !important;
                    }
                }
            </style>
            <span id="spf_close_ai_modal" style="color: #aaa; float: left; font-size: 32px; font-weight: bold; cursor: pointer;">&times;</span>
            <h2 style="margin-top: 0;">تولید محتوا با هوش مصنوعی گروک</h2>
            
            <div id="spf-ai-form-section">
                <form id="spf-ai-generation-form">
                    <!-- Added responsive styles for mobile layout -->
                    <style>
                        .spf-ai-row {
                            display: flex;
                            gap: 10px;
                            margin-bottom: 15px;
                            flex-wrap: wrap;
                        }
                        .spf-ai-field {
                            flex: 1;
                            min-width: 150px;
                        }
                        .spf-ai-field label {
                            display: block;
                            font-weight: bold;
                            margin-bottom: 5px;
                            font-size: 13px;
                        }
                        .spf-ai-field input,
                        .spf-ai-field select,
                        .spf-ai-field textarea {
                            width: 100%;
                            padding: 6px;
                            box-sizing: border-box;
                        }
                        .spf-ai-field-full {
                            width: 100%;
                        }
                        .spf-ai-keyword-field {
                            background-color: #ffebee !important;
                            border: 2px solid #f44336 !important;
                        }
                        .spf-ai-keyword-label {
                            color: #f44336;
                        }
                        @media (max-width: 768px) {
                            .spf-ai-row {
                                gap: 8px;
                                margin-bottom: 10px;
                            }
                            .spf-ai-field label {
                                font-size: 12px;
                                margin-bottom: 3px;
                            }
                            .spf-ai-field input,
                            .spf-ai-field select {
                                padding: 5px;
                                font-size: 13px;
                            }
                            .spf-ai-field textarea {
                                padding: 5px;
                                font-size: 13px;
                                min-height: 50px;
                            }
                        }
                    </style>
                    
                    <!-- Row 1: Product name, SKU, Price -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field">
                            <label>نام محصول:</label>
                            <input type="text" id="spf_ai_product_name" readonly style="background: #f0f0f0;" />
                        </div>
                        <div class="spf-ai-field">
                            <label>کد محصول:</label>
                            <input type="text" id="spf_ai_sku" readonly style="background: #f0f0f0;" />
                        </div>
                        <div class="spf-ai-field">
                            <label>قیمت (تومان):</label>
                            <input type="text" id="spf_ai_price" readonly style="background: #f0f0f0;" />
                        </div>
                    </div>
                    
                    <!-- Row 2: Colors and Sizes -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field">
                            <label>رنگ‌بندی:</label>
                            <input type="text" id="spf_ai_colors" />
                        </div>
                        <div class="spf-ai-field">
                            <label>سایزبندی:</label>
                            <input type="text" id="spf_ai_sizes" />
                        </div>
                    </div>
                    
                    <!-- Size chart full width -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field spf-ai-field-full">
                            <label>جدول سایز:</label>
                            <textarea id="spf_ai_size_chart" rows="2"></textarea>
                        </div>
                    </div>
                    
                    <!-- Row 3: Material, Gender, Stock -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field">
                            <label>نوع جنس:</label>
                            <input type="text" id="spf_ai_material" />
                        </div>
                        <div class="spf-ai-field">
                            <label>جنسیت:</label>
                            <select id="spf_ai_gender">
                                <option value="">انتخاب کنید</option>
                                <option value="پسرانه">پسرانه</option>
                                <option value="دخترانه">دخترانه</option>
                                <option value="پسرانه و دخترانه">پسرانه و دخترانه</option>
                            </select>
                        </div>
                        <div class="spf-ai-field">
                            <label>موجودی:</label>
                            <input type="text" id="spf_ai_stock" readonly style="background: #f0f0f0;" />
                        </div>
                    </div>
                    
                    <!-- Links stay as they are - full width each -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field spf-ai-field-full">
                            <label>لینک محصول مرتبط ۱:</label>
                            <input type="url" id="spf_ai_related_1" value="<?php echo isset($last_products[0]) ? esc_url(get_permalink($last_products[0]->ID)) : ''; ?>" />
                        </div>
                    </div>
                    <div class="spf-ai-row">
                        <div class="spf-ai-field spf-ai-field-full">
                            <label>لینک محصول مرتبط ۲:</label>
                            <input type="url" id="spf_ai_related_2" value="<?php echo isset($last_products[1]) ? esc_url(get_permalink($last_products[1]->ID)) : ''; ?>" />
                        </div>
                    </div>
                    <div class="spf-ai-row">
                        <div class="spf-ai-field spf-ai-field-full">
                            <label>لینک محصول مرتبط ۳:</label>
                            <input type="url" id="spf_ai_related_3" value="<?php echo isset($last_products[2]) ? esc_url(get_permalink($last_products[2]->ID)) : ''; ?>" />
                        </div>
                    </div>
                    
                    <!-- CHANGE: Removed social network selector field -->
                    
                    <!-- CHANGE: Added separate Instagram link field below Telegram link -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field spf-ai-field-full">
                            <label>لینک تلگرام:</label>
                            <input type="url" id="spf_ai_telegram" value="https://t.me/khoshtipkocholo1" />
                        </div>
                    </div>
                    
                    <div class="spf-ai-row">
                        <div class="spf-ai-field spf-ai-field-full">
                            <label>لینک اینستاگرام:</label>
                            <input type="url" id="spf_ai_instagram" value="https://www.instagram.com/khoshtipkocholo/?utm_source=qr&igsh=MThnbXJwOWtybHY4dQ%3D%3D#" />
                        </div>
                    </div>

                    <!-- Main keyword with red background -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field spf-ai-field-full">
                            <label class="spf-ai-keyword-label">کلمه کلیدی اصلی (واجب):</label>
                            <input type="text" id="spf_ai_keyword" class="spf-ai-keyword-field" />
                        </div>
                    </div>
                    
                    <!-- Row 4: Review user, rating, platform -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field">
                            <label>نام کاربر (نظر):</label>
                            <input type="text" id="spf_ai_review_user" />
                        </div>
                        <div class="spf-ai-field">
                            <label>امتیاز:</label>
                            <select id="spf_ai_review_rating">
                                <option value="4">4</option>
                                <option value="5" selected>5</option>
                            </select>
                        </div>
                        <div class="spf-ai-field">
                            <label>محل نظر:</label>
                            <select id="spf_ai_review_platform">
                                <option value="instagram" selected>اینستاگرام</option>
                                <option value="telegram">تلگرام</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Review text with reduced vertical spacing -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field spf-ai-field-full">
                            <label>متن نظر:</label>
                            <textarea id="spf_ai_review_text" rows="2"></textarea>
                        </div>
                    </div>
                    
                    <!-- Row 5: Total rating and review count -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field">
                            <label>جمع امتیازها:</label>
                            <input type="number" id="spf_ai_total_rating" step="0.1" />
                        </div>
                        <div class="spf-ai-field">
                            <label>تعداد نظرات:</label>
                            <input type="number" id="spf_ai_review_count" />
                        </div>
                    </div>

                    <!-- Additional instructions -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field spf-ai-field-full">
                            <label>دستورالعمل‌های اضافی:</label>
                            <textarea id="spf_ai_extra_instructions" rows="2"></textarea>
                        </div>
                    </div>

                    <!-- Adding new fields for number of images, video URL, and social network selection -->
                    <!-- Number of images -->
                    <div class="spf-ai-row">
                        <div class="spf-ai-field">
                            <label>تعداد عکس‌ها در محتوا:</label>
                            <select id="spf_ai_image_count">
                                <option value="0">بدون عکس</option>
                                <option value="1">1 عکس</option>
                                <option value="2" selected>2 عکس</option>
                                <option value="3">3 عکس</option>
                                <option value="4">4 عکس</option>
                                <option value="5">5 عکس</option>
                                <option value="6">6 عکس</option>
                                <option value="7">7 عکس</option>
                                <option value="8">8 عکس</option>
                                <option value="9">9 عکس</option>
                                <option value="10">10 عکس</option>
                            </select>
                        </div>
                        <!-- CHANGE: Removed social network selector field -->
                    </div>

                    <!-- CHANGE: Removed video URL field completely -->
                    
                    <p style="text-align: center; margin-top: 20px;">
                        <button type="button" id="spf_generate_with_ai" class="button button-primary" style="font-size: 16px; padding: 10px 30px;">
                            ارسال به گروک و تولید محتوا
                        </button>
                    </p>
                </form>
            </div>

            <div id="spf-ai-result-section" style="display: none;">
                <h3>نتیجه تولید شده:</h3>
                <div style="background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <h4>توضیحات HTML (Description):</h4>
                    <textarea id="spf_ai_generated_description" rows="10" class="large-text" style="font-family: monospace; direction: ltr;"></textarea>
                </div>
                <div style="background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <h4>فایل JSON:</h4>
                    <textarea id="spf_ai_generated_json" rows="10" class="large-text" style="font-family: monospace; direction: ltr;"></textarea>
                </div>
                <p style="text-align: center;">
                    <button type="button" id="spf_apply_ai_content" class="button button-primary" style="font-size: 16px; padding: 10px 30px;">
                        اعمال محتوا در فرم
                    </button>
                    <button type="button" id="spf_regenerate_ai" class="button button-secondary" style="font-size: 16px; padding: 10px 30px; margin-right: 10px;">
                        تولید مجدد
                    </button>
                </p>
            </div>

            <div id="spf-ai-loading" style="display: none; text-align: center; padding: 40px;">
                <div style="font-size: 48px; margin-bottom: 20px;">⏳</div>
                <p style="font-size: 18px; color: #666;">در حال ارسال به گروک و تولید محتوا...</p>
                <p style="font-size: 14px; color: #999;">این فرآیند ممکن است 30-60 ثانیه طول بکشد.</p>
            </div>
        </div>
    </div>

    <script type="text/javascript">
    jQuery(document).ready(function($) {
        // AI Modal functionality
        var aiModal = $('#spf-ai-modal');
        var formSection = $('#spf-ai-form-section');
        var resultSection = $('#spf-ai-result-section');
        var loadingSection = $('#spf-ai-loading');
        var aiGeneratedData = {}; // To store generated data

        function getUploadedImageUrls() {
            var imageUrls = [];
            
            // تصویر اصلی
            var mainImgSrc = $('#spf_main_image_preview').attr('src');
            if (mainImgSrc && mainImgSrc !== '/placeholder.svg' && mainImgSrc !== '') {
                imageUrls.push(mainImgSrc);
            }
            
            // تصاویر اضافی
            $('#spf_additional_images_preview .spf-additional-image img').each(function() {
                var imgSrc = $(this).attr('src');
                if (imgSrc) {
                    imageUrls.push(imgSrc);
                }
            });
            
            return imageUrls;
        }

        $('#spf_open_ai_modal').click(function(e) {
            e.preventDefault();
            
            // Auto-fill fields from main form
            if ($('#spf_focus_keyword').val()) {
                $('#spf_ai_product_name').val($('#spf_focus_keyword').val());
            } else {
                $('#spf_ai_product_name').val($('#spf_product_name').val());
            }
            $('#spf_ai_sku').val($('#spf_sku').val());
            $('#spf_ai_price').val($('#spf_price').val());
            $('#spf_ai_stock').val($('#spf_stock').val());
            $('#spf_ai_keyword').val($('#spf_focus_keyword').val());
            
            // Auto-fill colors and sizes from attributes if variable product
            if ($('#spf_product_type').val() === 'variable') {
                $('.spf-attribute-checkbox:checked').each(function() {
                    var attrLabel = $(this).data('attribute-label');
                    var attrName = $(this).data('attribute-name');
                    var values = $('.spf-attribute-values[data-attribute-name="' + attrName + '"]').val();
                    
                    if (attrLabel.toLowerCase().includes('رنگ') || attrName.toLowerCase().includes('color')) {
                        $('#spf_ai_colors').val(values.replace(/\./g, '، '));
                    }
                    if (attrLabel.toLowerCase().includes('سایز') || attrName.toLowerCase().includes('size')) {
                        $('#spf_ai_sizes').val(values.replace(/\./g, '، '));
                    }
                });
            }
            
            var imageCount = getUploadedImageUrls().length;
            if (imageCount > 0) {
                $('#spf_ai_image_count_display').text('تعداد عکس‌های بارگذاری شده: ' + imageCount);
                $('#spf_ai_image_count_display').show();
            } else {
                $('#spf_ai_image_count_display').hide();
            }
            
            aiModal.show();
            formSection.show();
            resultSection.hide();
            loadingSection.hide();
        });

        $('#spf_close_ai_modal').click(function() {
            aiModal.hide();
        });

        $(window).click(function(e) {
            if (e.target.id === 'spf-ai-modal') {
                aiModal.hide();
            }
        });

        $('#spf_generate_with_ai').click(function(e) {
            e.preventDefault();
            
            // Validate required fields
            if (!$('#spf_ai_product_name').val()) {
                alert('لطفاً ابتدا نام محصول را در فرم اصلی وارد کنید.');
                return;
            }
            
            if (!$('#spf_ai_keyword').val()) {
                alert('لطفاً کلمه کلیدی اصلی را وارد کنید.');
                return;
            }
            
            formSection.hide();
            resultSection.hide();
            loadingSection.show();
            
            var aiData = {
                action: 'spf_connect_grok',
                _ajax_nonce: '<?php echo wp_create_nonce('spf_grok_nonce'); ?>',
                product_name: $('#spf_ai_product_name').val(),
                sku: $('#spf_ai_sku').val(),
                price: $('#spf_ai_price').val(),
                colors: $('#spf_ai_colors').val(),
                sizes: $('#spf_ai_sizes').val(),
                size_chart: $('#spf_ai_size_chart').val(),
                material: $('#spf_ai_material').val(),
                gender: $('#spf_ai_gender').val(),
                related_1: $('#spf_ai_related_1').val(),
                related_2: $('#spf_ai_related_2').val(),
                related_3: $('#spf_ai_related_3').val(),
                telegram: $('#spf_ai_telegram').val(),
                instagram: $('#spf_ai_instagram').val(), // Fixed field name
                keyword: $('#spf_ai_keyword').val(),
                stock: $('#spf_ai_stock').val(),
                review_user: $('#spf_ai_review_user').val(),
                review_rating: $('#spf_ai_review_rating').val(),
                review_platform: $('#spf_ai_review_platform').val(),
                review_text: $('#spf_ai_review_text').val(),
                total_rating: $('#spf_ai_total_rating').val(),
                review_count: $('#spf_ai_review_count').val(),
                extra_instructions: $('#spf_ai_extra_instructions').val(),
                image_count: $('#spf_ai_image_count').val(),
                image_urls: getUploadedImageUrls()
            };
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: aiData,
                timeout: 120000,
                success: function(response) {
                    loadingSection.hide();
                    
                    if (response.success) {
                        $('#spf_ai_generated_description').val(response.data.description);
                        $('#spf_ai_generated_json').val(JSON.stringify(response.data.json, null, 2));
                        aiGeneratedData = response.data;
                        resultSection.show();
                    } else {
                        alert('خطا: ' + response.data);
                        formSection.show();
                    }
                },
                error: function(xhr, status, error) {
                    loadingSection.hide();
                    formSection.show();
                    alert('خطا در ارتباط با سرور: ' + error);
                }
            });
        });

        $('#spf_regenerate_ai').click(function(e) {
            e.preventDefault();
            resultSection.hide();
            formSection.show();
        });

        // Function to apply AI generated content
        function applyAIContent() {
            const jsonData = aiGeneratedData.json;
            const htmlContent = aiGeneratedData.description; // Use 'description' for HTML content
            
            if (jsonData.focus_keyword) {
                $('#spf_product_name').val(jsonData.focus_keyword);
            }
            if (jsonData.sku) {
                $('#spf_sku').val(jsonData.sku);
            }
            if (jsonData.price) {
                $('#spf_price').val(jsonData.price);
            }
            if (jsonData.stock) {
                $('#spf_stock').val(jsonData.stock);
            }
            if (jsonData.focus_keyword) {
                $('#spf_focus_keyword').val(jsonData.focus_keyword);
            }
            
            // Fill JSON upload field
            const jsonBlob = new Blob([JSON.stringify(jsonData, null, 2)], { type: 'application/json' });
            const jsonFile = new File([jsonBlob], 'ai-generated.json', { type: 'application/json' });
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(jsonFile);
            document.getElementById('spf_json_upload').files = dataTransfer.files;
            $('#spf_json_upload').trigger('change');
            
            // Fill description field
            $('#spf_site_description').val(htmlContent);
            
            aiModal.hide();
            alert('محتوای تولید شده با موفقیت اعمال شد!');
        }

        $('#spf_apply_ai_content').click(function(e) {
            e.preventDefault();
            applyAIContent();
        });

        // Video section functionality
        // تغییر نوع ویدیو
        $('input[name="spf_video_type"]').on('change', function() {
            $('.spf-video-field').removeClass('active');
            if ($(this).val() === 'media') {
                $('.media-field').addClass('active');
            } else {
                $('.external-field').addClass('active');
            }
        });
        
        // انتخاب ویدیو از رسانه
        var videoFrame;
        $('.spf-select-video-btn').on('click', function(e) {
            e.preventDefault();
            
            if (videoFrame) {
                videoFrame.open();
                return;
            }
            
            videoFrame = wp.media({
                title: 'انتخاب ویدیو',
                button: { text: 'استفاده از این ویدیو' },
                library: { type: 'video' },
                multiple: false
            });
            
            videoFrame.on('select', function() {
                var attachment = videoFrame.state().get('selection').first().toJSON();
                $('#spf_video_media_id').val(attachment.id);
                $('#spf-video-media-preview video source').attr('src', attachment.url);
                $('#spf-video-media-preview video')[0].load();
                $('#spf-video-media-preview').show();
            });
            
            videoFrame.open();
        });
        
        // پیش‌نمایش لینک خارجی
        $('#spf_video_url').on('change input', function() { // Added 'input' for real-time preview
            var url = $(this).val().trim();
            if (!url) {
                $('#spf-video-external-preview').hide().html(''); // Clear previous content
                return;
            }
            
            var embedHtml = '';
            
            // YouTube
            if (url.includes('youtube.com') || url.includes('youtu.be')) {
                var videoId = url.match(/(?:youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S*?[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
                if (videoId && videoId[1]) {
                    embedHtml = '<iframe width="100%" height="300" src="https://www.youtube.com/embed/' + videoId[1] + '" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
                }
            }
            // Vimeo
            else if (url.includes('vimeo.com')) {
                var videoId = url.match(/vimeo\.com\/(\d+)/);
                if (videoId && videoId[1]) {
                    embedHtml = '<iframe width="100%" height="300" src="https://player.vimeo.com/video/' + videoId[1] + '" frameborder="0" allow="autoplay; fullscreen" allowfullscreen></iframe>';
                }
            }
            // Aparat
            else if (url.includes('aparat.com')) {
                var videoId = url.match(/aparat\.com\/v\/([a-zA-Z0-9]+)/);
                if (videoId && videoId[1]) {
                    embedHtml = '<iframe width="100%" height="300" src="https://www.aparat.com/video/video/embed/videohash/' + videoId[1] + '/vt/frame" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
                }
            }
            // لینک مستقیم
            else if (url.toLowerCase().includes('.mp4') || url.toLowerCase().includes('.webm') || url.toLowerCase().includes('.ogg')) {
                embedHtml = '<video controls width="100%" style="max-height: 300px;"><source src="' + url + '" type="video/mp4"></video>'; // Assuming mp4, adjust type if needed
            }
            
            if (embedHtml) {
                $('#spf-video-external-preview').html(embedHtml).show();
            } else {
                 $('#spf-video-external-preview').hide().html(''); // Clear if not recognized
            }
        });


        // Toggle fields based on product type
        function toggleFields() {
            var productType = $('#spf_product_type').val();
            $('.simple-only').toggle(productType === 'simple');
            $('.variable-only').toggle(productType === 'variable');
        }
        toggleFields();
        $('#spf_product_type').on('change', toggleFields);

        // Update color-image mapping section visibility and content
        function updateColorImageMapping() {
            var productType = $('#spf_product_type').val();
            if (productType !== 'variable') {
                $('#spf_color_image_mapping_section').hide();
                return;
            }

            // Find the color attribute
            var colorAttribute = null;
            var colorValues = [];
            
            $('.spf-attribute-checkbox:checked').each(function() {
                var attrName = $(this).data('attribute-name');
                var attrLabel = $(this).data('attribute-label');
                
                // Check if this attribute is 'color'
                if (attrLabel.toLowerCase().includes('رنگ') || attrName.toLowerCase().includes('color') || attrName.toLowerCase().includes('rang')) {
                    colorAttribute = {
                        name: attrName,
                        label: attrLabel
                    };
                    
                    var valuesInput = $('.spf-attribute-values[data-attribute-name="' + attrName + '"]').val();
                    if (valuesInput) {
                        colorValues = valuesInput.split('.').map(function(v) { return v.trim(); }).filter(function(v) { return v; });
                    }
                }
            });

            // Get all images (main + additional)
            var allImages = [];
            var mainImageId = $('#spf_main_image').val();
            var mainImageSrc = $('#spf_main_image_preview').attr('src');
            
            if (mainImageId && mainImageSrc && mainImageSrc !== '/placeholder.svg') { // Ensure a real image exists
                allImages.push({
                    id: mainImageId,
                    src: mainImageSrc,
                    label: 'تصویر اصلی'
                });
            }

            $('#spf_additional_images_preview .spf-additional-image').each(function(index) {
                var img = $(this).find('img');
                var imageId = $(this).find('.spf-remove-image').data('id');
                if (img.length && imageId) {
                    allImages.push({
                        id: imageId,
                        src: img.attr('src'),
                        label: 'تصویر ' + (index + 2)
                    });
                }
            });

            // Show or hide the section
            if (colorAttribute && colorValues.length > 0 && allImages.length > 0) {
                $('#spf_color_image_mapping_section').show();
                renderColorImageMapping(allImages, colorValues, colorAttribute);
            } else {
                $('#spf_color_image_mapping_section').hide();
            }
        }

        // Render the color-image mapping UI
        function renderColorImageMapping(images, colors, colorAttribute) {
            var container = $('#spf_color_image_mapping_container');
            container.empty();

            // Get current mapping (if any)
            var currentMapping = {};
            try {
                var mappingValue = $('#spf_color_image_mapping').val();
                if (mappingValue) {
                    currentMapping = JSON.parse(mappingValue);
                }
            } catch(e) {
                currentMapping = {};
            }

            images.forEach(function(image) {
                var itemDiv = $('<div class="spf-image-color-item"></div>');
                itemDiv.append('<img src="' + image.src + '" alt="' + image.label + '" />');
                itemDiv.append('<strong>' + image.label + '</strong>');
                
                // Create a select with multiple selection capability
                var select = $('<select multiple class="spf-color-select" data-image-id="' + image.id + '"></select>');
                
                // Add an empty option
                select.append('<option value="">-- انتخاب رنگ --</option>');
                
                // Add colors to the select
                colors.forEach(function(color) {
                    var isSelected = currentMapping[image.id] && currentMapping[image.id].includes(color);
                    var option = $('<option value="' + color + '" ' + (isSelected ? 'selected' : '') + '>' + color + '</option>');
                    select.append(option);
                });
                
                itemDiv.append(select);
                container.append(itemDiv);
            });

            container.on('change', '.spf-color-select', function() {
                saveColorImageMapping();
            });
        }

        // Save the color-image mapping to a hidden input
        function saveColorImageMapping() {
            var mapping = {};
            
            $('.spf-color-select').each(function() {
                var imageId = $(this).data('image-id').toString();
                var selectedColors = $(this).val(); // Array of selected colors
                
                if (selectedColors && selectedColors.length > 0) {
                    // Remove the empty option if present
                    mapping[imageId] = selectedColors.filter(function(color) {
                        return color !== '';
                    });
                }
            });
            
            $('#spf_color_image_mapping').val(JSON.stringify(mapping));
        }

        // Event listeners for updating mapping
        $('#spf_product_type').on('change', updateColorImageMapping);
        $('.spf-attribute-checkbox').on('change', updateColorImageMapping);
        $('.spf-attribute-values').on('input', updateColorImageMapping); // Update on input for immediate effect

        // JSON Upload setup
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
                                var statusClass = value ? 'valid' : 'invalid';
                                var statusIcon = value ? '✓' : '✗';
                                var bgColor = value ? '#ecfdf5' : '#fef2f2';
                                var textColor = value ? '#10b981' : '#ef4444';
                                html += '<div class="spf-field-status ' + statusClass + '" style="background:' + bgColor + '; color:' + textColor + '; padding:8px; border-radius:6px; margin:4px 0; font-weight:600;">' + statusIcon + ' ' + key + ': ' + (value ? 'پر شده' : 'خالی') + '</div>';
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

        // Image Upload setup
        function setupImageUpload(dropzoneId, previewId, inputId, multiple) {
            var dropzone = $(dropzoneId);
            var preview = $(previewId);
            var input = $(inputId);

            dropzone.on('click', function(e) {
                e.preventDefault();
                var media = wp.media({
                    title: 'انتخاب ' + (multiple ? 'تصاویر' : 'تصویر'),
                    button: { text: 'انتخاب' },
                    multiple: multiple
                }).on('select', function() {
                    var attachments = media.state().get('selection').toJSON();
                    handleImageSelection(attachments, preview, input, multiple);
                }).open();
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
                uploadImages(files, preview, input, multiple);
            });
        }

        // Handles image selection from media library or file drop
        function handleImageSelection(attachments, preview, input, multiple) {
            var ids = multiple ? input.val().split(',').filter(id => id) : [];
            var newPreviews = '';

            attachments.forEach(function(attachment) {
                if (!ids.includes(attachment.id.toString())) {
                    ids.push(attachment.id);
                    if (multiple) {
                        newPreviews += '<div class="spf-additional-image">';
                        newPreviews += '<img src="' + attachment.url + '" style="max-width:100px;" data-image-id="' + attachment.id + '"/>'; // Added data-image-id
                        newPreviews += '<span class="spf-remove-image" data-id="' + attachment.id + '">×</span>';
                        newPreviews += '</div>';
                    } else {
                        preview.attr('src', attachment.url).show();
                    }
                }
            });

            input.val(multiple ? ids.join(',') : (attachments[0] ? attachments[0].id : ''));

            if (multiple) {
                preview.append(newPreviews);
            }
            
            updateColorImageMapping(); // Update mapping after images are added
        }

        // Handles image upload via drag and drop
        function uploadImages(files, preview, input, multiple) {
            var formData = new FormData();
            for (var i = 0; i < files.length; i++) {
                formData.append('file[]', files[i]);
            }
            formData.append('action', 'spf_upload_images');
            formData.append('_ajax_nonce', '<?php echo wp_create_nonce('spf_upload_images_nonce'); ?>');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    if (response.success) {
                        handleImageSelection(response.data, preview, input, multiple);
                    } else {
                        alert('خطا در آپلود تصاویر: ' + response.data);
                    }
                },
                error: function() {
                    alert('خطا در ارتباط با سرور.');
                }
            });
        }

        // Event handler for removing additional images
        $('#spf_additional_images_preview').on('click', '.spf-remove-image', function(e) {
            e.preventDefault();
            var imageId = $(this).data('id').toString();
            $(this).closest('.spf-additional-image').remove();
            var currentIds = $('#spf_additional_images').val().split(',').filter(id => id && id !== imageId);
            $('#spf_additional_images').val(currentIds.join(','));
            updateColorImageMapping(); // Update mapping after image removal
        });

        // Event handler for removing the main image
        $('#spf_main_image_preview').on('click', function(e) {
            e.preventDefault();
            if (confirm('آیا می‌خواهید تصویر اصلی را حذف کنید؟')) {
                $(this).attr('src', '').hide();
                $('#spf_main_image').val('');
                updateColorImageMapping(); // Update mapping after image removal
            }
        });

        // Initialize upload functionalities
        setupJsonUpload();
        setupImageUpload('#spf_main_image_dropzone', '#spf_main_image_preview', '#spf_main_image', false);
        setupImageUpload('#spf_additional_images_dropzone', '#spf_additional_images_preview', '#spf_additional_images', true);
    });
    </script>
    <?php
    // Handle form submission
    if (isset($_POST['spf_submit_product'], $_POST['spf_product_nonce']) && wp_verify_nonce($_POST['spf_product_nonce'], 'spf_product_form')) {
        spf_handle_product_submission();
    }
}

