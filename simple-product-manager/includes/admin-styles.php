<?php
/**
 * Admin Styles
 * 
 * تمام استایل‌های CSS مربوط به پنل مدیریت
 * 
 * @package Simple_Product_Manager
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

// اضافه کردن استایل‌های سفارشی به پنل مدیریت
function spf_add_admin_styles() {
    ?>
    <style>
        /* استایل‌های اصلی */
        .wrap {
            max-width: 1200px;
            margin: 40px auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        .wrap > h1 {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 24px 32px;
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        
        .spf-form-container {
            padding: 32px;
        }
        
        .spf-form-grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 20px;
            margin-bottom: 24px;
        }
        
        /* کلاس‌های عرض فیلدها */
        .spf-field-full {
            grid-column: span 12;
        }
        
        .spf-field-half {
            grid-column: span 6;
        }
        
        .spf-field-third {
            grid-column: span 4;
        }
        
        .spf-field-quarter {
            grid-column: span 3;
        }
        
        /* استایل فیلدها */
        .spf-field {
            display: flex;
            flex-direction: column;
        }
        
        .spf-field label {
            font-weight: 600;
            color: #334155;
            font-size: 14px;
            margin-bottom: 8px;
            display: block;
        }
        
        .spf-field input[type='text'],
        .spf-field input[type='number'],
        .spf-field textarea,
        .spf-field select {
            width: 100%;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 14px;
            transition: all 0.2s ease;
            background: #ffffff;
            color: #1e293b;
            font-family: inherit;
            box-sizing: border-box;
        }
        
        .spf-field input[type='text']:focus,
        .spf-field input[type='number']:focus,
        .spf-field textarea:focus,
        .spf-field select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        
        .spf-field textarea {
            min-height: 100px;
            resize: vertical;
            line-height: 1.6;
        }
        
        /* توضیحات سایت بزرگتر */
        .spf-field textarea#spf_site_description {
            min-height: 200px;
        }
        
        .spf-field-help {
            font-size: 12px;
            color: #64748b;
            margin-top: 6px;
            line-height: 1.4;
        }
        
        /* بخش ویژگی‌ها */
        .spf-attributes-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 16px;
        }
        
        .spf-attribute-item {
            background: #f8fafc;
            padding: 16px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
        }
        
        .spf-attribute-item label {
            display: flex;
            align-items: center;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
        }
        
        .spf-attribute-item input[type='checkbox'] {
            margin-left: 8px;
            width: 18px;
            height: 18px;
        }
        
        .spf-attribute-item input[type='text'] {
            width: 100%;
            margin-top: 8px;
            box-sizing: border-box;
        }
        
        /* بخش آپلود تصاویر */
        .spf-dropzone {
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            padding: 32px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #f8fafc;
            box-sizing: border-box;
        }
        
        .spf-dropzone:hover {
            border-color: #667eea;
            background: #f1f5f9;
        }
        
        .spf-dropzone p {
            margin: 0;
            color: #64748b;
            font-size: 14px;
        }
        
        .spf-image-preview {
            max-width: 120px;
            margin-top: 12px;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid #e2e8f0;
        }
        
        /* بخش نقشه‌برداری رنگ */
        .spf-color-mapping-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 16px;
        }
        
        .spf-image-color-item {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            text-align: center;
            box-sizing: border-box;
        }
        
        .spf-image-color-item img {
            width: 100%;
            height: 100px;
            object-fit: cover;
            border-radius: 6px;
            margin-bottom: 10px;
        }
        
        .spf-image-color-item select {
            width: 100%;
            padding: 8px;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            font-size: 13px;
            box-sizing: border-box;
        }
        
        /* کانال‌های تلگرام */
        .spf-channels-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
        }
        
        .spf-channel-item {
            display: flex;
            align-items: center;
            background: #f8fafc;
            padding: 12px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
            box-sizing: border-box;
        }
        
        .spf-channel-item input[type='checkbox'] {
            margin-left: 10px;
            width: 18px;
            height: 18px;
        }
        
        .spf-channel-item label {
            margin: 0;
            font-weight: 500;
            color: #334155;
        }
        
        /* دکمه ارسال */
        .spf-submit-container {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 2px solid #e2e8f0;
        }
        
        .button-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 14px 32px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        .button-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(102, 126, 234, 0.4);
        }
        
        .button {
            background: white;
            border: 2px solid #e2e8f0;
            color: #334155;
            padding: 10px 20px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-right: 8px;
        }
        
        .button:hover {
            border-color: #667eea;
            color: #667eea;
        }
        
        /* رسپانسیو موبایل با رفع مشکل overflow */
        @media (max-width: 768px) {
            /* Reduced margins to bring content closer to screen edges */
            .wrap {
                margin: 5px;
                border-radius: 8px;
            }
            
            .wrap > h1 {
                padding: 16px 12px;
                font-size: 18px;
            }
            
            /* Reduced padding significantly for mobile */
            .spf-form-container {
                padding: 16px 8px;
            }
            
            /* Keep product type and category in one row on mobile */
            .spf-field-half {
                grid-column: span 6;
            }
            
            /* Keep code, price, and inventory in one row on mobile - exactly like desktop */
            .spf-field-third {
                grid-column: span 4;
            }
            
            /* Other fields remain full width */
            .spf-field-quarter {
                grid-column: span 12;
            }
            
            .spf-form-grid {
                gap: 12px;
            }
            
            /* Make inputs smaller for mobile to fit in one row */
            .spf-field-third input[type='text'],
            .spf-field-third input[type='number'] {
                padding: 8px 6px;
                font-size: 12px;
            }
            
            .spf-field-third label {
                font-size: 12px;
                margin-bottom: 4px;
            }
            
            .spf-attributes-container {
                grid-template-columns: 1fr;
            }
            
            /* CHANGE: تخصیص رنگ به تصاویر: 3 عکس در یک ردیف با طراحی زیبا */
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
                box-shadow: 0 2px 6px rgba(139, 92, 246, 0.08);
            }
            
            .spf-image-color-item img {
                width: 100%;
                height: 60px;
                object-fit: cover;
                border-radius: 6px;
                margin-bottom: 6px;
                border: 1px solid #e9d5ff;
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
            }
            
            .spf-channels-container {
                grid-template-columns: 1fr;
            }
            
            .spf-dropzone {
                padding: 20px 12px;
            }
            
            .button-primary {
                width: 100%;
                padding: 12px 24px;
            }
            
            /* Adjust field inputs for smaller screens */
            .spf-field input[type='text'],
            .spf-field input[type='number'],
            .spf-field textarea,
            .spf-field select {
                padding: 8px 10px;
                font-size: 13px;
            }
            
            .spf-field label {
                font-size: 13px;
                margin-bottom: 6px;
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
        /* Additional mobile optimization for very small screens */
        @media (max-width: 480px) {
            .wrap {
                margin: 2px;
                border-radius: 6px;
            }
            
            .wrap > h1 {
                padding: 12px 8px;
                font-size: 16px;
            }
            
            .spf-form-container {
                padding: 12px 6px;
            }
            
            .spf-form-grid {
                gap: 8px;
            }
            
            /* Keep three fields in one row even on very small screens */
            .spf-field-third {
                grid-column: span 4;
            }
            
            /* Make inputs even smaller for very small screens */
            .spf-field-third input[type='text'],
            .spf-field-third input[type='number'] {
                padding: 6px 4px;
                font-size: 11px;
            }
            
            .spf-field-third label {
                font-size: 11px;
                margin-bottom: 3px;
            }
            
            .spf-field label {
                font-size: 12px;
            }
            
            .spf-field input[type='text'],
            .spf-field input[type='number'],
            .spf-field textarea,
            .spf-field select {
                padding: 7px 8px;
                font-size: 12px;
            }
            
            /* CHANGE: تخصیص رنگ به تصاویر: 3 عکس در یک ردیف با طراحی زیبا و منظم */
            .spf-color-mapping-container {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 6px;
                margin-top: 10px;
            }
            
            .spf-image-color-item {
                background: #ffffff;
                border: 2px solid #e9d5ff;
                border-radius: 6px;
                padding: 6px;
                text-align: center;
                box-shadow: 0 1px 4px rgba(139, 92, 246, 0.08);
            }
            
            .spf-image-color-item img {
                width: 100%;
                height: 50px;
                object-fit: cover;
                border-radius: 5px;
                margin-bottom: 5px;
                border: 1px solid #e9d5ff;
            }
            
            .spf-image-color-item strong {
                display: block;
                font-size: 9px;
                margin-bottom: 5px;
                color: #7c3aed;
                font-weight: 600;
            }
            
            .spf-color-select {
                width: 100%;
                padding: 4px 3px;
                border: 1px solid #e9d5ff;
                border-radius: 4px;
                font-size: 9px;
                background: #faf5ff;
                color: #6b21a8;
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

        /* پیام‌های سیستم */
        .updated, .error {
            max-width: 1200px;
            margin: 20px auto;
            padding: 16px 24px;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .updated {
            background: #d1fae5;
            color: #065f46;
            border-right: 4px solid #10b981;
        }
        
        .error {
            background: #fee2e2;
            color: #991b1b;
            border-right: 4px solid #ef4444;
        }
        
        /* رفع مشکل overflow در موبایل */
        @media (max-width: 768px) {
            .updated, .error {
                margin: 10px;
            }
        }
        
        /* مخفی کردن فیلدهای مشروط */
        .simple-only,
        .variable-only {
            display: none;
        }
        
        /* JSON Validation Box */
        #spf_json_validation_box {
            margin-top: 12px;
            padding: 12px;
            border-radius: 8px;
            font-size: 13px;
        }
        
        #spf_json_validation_box.valid {
            background: #d1fae5;
            color: #065f46;
            border: 2px solid #10b981;
        }
        
        #spf_json_validation_box.invalid {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #ef4444;
        }
    </style>
    <?php
}
add_action('admin_head', 'spf_add_admin_styles');


// TODO: کپی کردن محتوای خطوط 35-628
