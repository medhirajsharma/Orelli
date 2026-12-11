<?php

namespace Database\Seeders;

use App\Models\Blend;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Origin;
use App\Models\QuizQuestion;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class OrelliDataSeeder extends Seeder
{
    public static function ensureSeeded(): void
    {
        if (Blend::query()->count() === 0 || SiteSetting::query()->count() === 0) {
            (new self)->run();
        }
    }

    public function run(): void
    {
        $this->seedSettings();
        $this->seedBlends();
        $this->seedOrigins();
        $this->seedFaqs();
        $this->seedCoupons();
        $this->seedQuizQuestions();
    }

    private function seedSettings(): void
    {
        $settings = [
            // Brand
            ['key' => 'brand_name', 'value' => 'Orelli', 'type' => 'text', 'group' => 'brand', 'label' => 'Brand Short Name'],
            ['key' => 'brand_full_name', 'value' => 'Orelli Coffee', 'type' => 'text', 'group' => 'brand', 'label' => 'Brand Full Name'],
            ['key' => 'logo_letter', 'value' => 'O', 'type' => 'text', 'group' => 'brand', 'label' => 'Logo Circle Letter (Fallback)'],
            ['key' => 'site_logo_light_url', 'value' => '', 'type' => 'text', 'group' => 'brand', 'label' => 'Site Logo Image (Day / Light Mode)'],
            ['key' => 'site_logo_dark_url', 'value' => '', 'type' => 'text', 'group' => 'brand', 'label' => 'Site Logo Image (Night / Dark Mode)'],
            ['key' => 'site_logo_height', 'value' => '34', 'type' => 'number', 'group' => 'brand', 'label' => 'Logo Image Height (px)'],
            ['key' => 'site_favicon_url', 'value' => '', 'type' => 'text', 'group' => 'brand', 'label' => 'Website Favicon Image'],
            ['key' => 'brand_tagline', 'value' => 'Born in London • Crafted for Your Daily Ritual', 'type' => 'text', 'group' => 'brand', 'label' => 'Brand Tagline'],
            ['key' => 'site_title', 'value' => 'Orelli Coffee: Nespresso® Compatible Recyclable Aluminium Capsules', 'type' => 'text', 'group' => 'brand', 'label' => 'SEO Page Title'],
            ['key' => 'meta_description', 'value' => 'Artisanal specialty coffee in 100% recyclable aluminium capsules for Nespresso® Original machines. 100% Vegetarian. Pan-India express 1-2 day delivery.', 'type' => 'textarea', 'group' => 'brand', 'label' => 'SEO Meta Description'],
            ['key' => 'canonical_url', 'value' => 'https://orellicoffee.com/', 'type' => 'text', 'group' => 'brand', 'label' => 'Canonical Website URL'],
            ['key' => 'default_theme', 'value' => 'light', 'type' => 'text', 'group' => 'brand', 'label' => 'Default Theme Mode (light / dark / system)'],
            ['key' => 'theme_toggle_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'brand', 'label' => 'Show Day / Night Theme Toggle on Storefront'],
            ['key' => 'color_brand', 'value' => '#154734', 'type' => 'color', 'group' => 'brand', 'label' => 'Day Primary Brand Color'],
            ['key' => 'color_accent', 'value' => '#D8A500', 'type' => 'color', 'group' => 'brand', 'label' => 'Accent Gold Color'],
            ['key' => 'color_brandred', 'value' => '#A82B11', 'type' => 'color', 'group' => 'brand', 'label' => 'Accent Red Color'],
            ['key' => 'color_bg_light', 'value' => '#F5F7F3', 'type' => 'color', 'group' => 'brand', 'label' => 'Day Mode Background Color'],
            ['key' => 'color_surface_light', 'value' => '#FFFFFF', 'type' => 'color', 'group' => 'brand', 'label' => 'Day Mode Card / Surface Color'],
            ['key' => 'color_ink_light', 'value' => '#11221A', 'type' => 'color', 'group' => 'brand', 'label' => 'Day Mode Text Color'],
            ['key' => 'color_brand_dark', 'value' => '#62B893', 'type' => 'color', 'group' => 'brand', 'label' => 'Dark Mode Brand Accent Color'],
            ['key' => 'color_bg_dark', 'value' => '#0D1913', 'type' => 'color', 'group' => 'brand', 'label' => 'Dark Mode Background Color'],
            ['key' => 'color_surface_dark', 'value' => '#14251D', 'type' => 'color', 'group' => 'brand', 'label' => 'Dark Mode Card / Surface Color'],

            // Announcement
            ['key' => 'announcement_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'announcement', 'label' => 'Show Top Announcement Bar'],
            ['key' => 'announcement_bold', 'value' => 'Pan India Express Shipping 1-2 Business Days', 'type' => 'text', 'group' => 'announcement', 'label' => 'Announcement Bold Lead'],
            ['key' => 'announcement_text', 'value' => 'Free delivery above ₹899 (Standard shipping ₹139) • Code', 'type' => 'text', 'group' => 'announcement', 'label' => 'Announcement Middle Text'],
            ['key' => 'announcement_code', 'value' => 'WELCOME10', 'type' => 'text', 'group' => 'announcement', 'label' => 'Announcement Promo Code Badge'],

            // Hero & Trust Strip
            ['key' => 'hero_slides_json', 'value' => '[]', 'type' => 'json', 'group' => 'hero', 'label' => 'Hero Banner Slider (Full Width)'],
            ['key' => 'hero_slide_interval', 'value' => '5', 'type' => 'number', 'group' => 'hero', 'label' => 'Slider Auto-Play Speed (seconds)'],
            ['key' => 'hero_badge_1', 'value' => 'Nespresso® Compatible', 'type' => 'text', 'group' => 'hero', 'label' => 'Hero Badge 1'],
            ['key' => 'hero_badge_2', 'value' => 'Vegetarian', 'type' => 'text', 'group' => 'hero', 'label' => 'Hero Badge 2'],
            ['key' => 'hero_badge_3', 'value' => '⚡ 1-2 Day Express Delivery', 'type' => 'text', 'group' => 'hero', 'label' => 'Hero Badge 3'],
            ['key' => 'hero_title_line', 'value' => 'Your 11 AM café break,', 'type' => 'text', 'group' => 'hero', 'label' => 'Hero Heading Main'],
            ['key' => 'hero_title_italic', 'value' => 'at home.', 'type' => 'text', 'group' => 'hero', 'label' => 'Hero Heading Italic Accent'],
            ['key' => 'hero_subtitle', 'value' => 'Artisanal specialty coffee roasted in small batches, nitrogen-sealed in 100% recyclable aluminium capsules. Precision 1-13 intensity calibrated. Ready in 30 seconds.', 'type' => 'textarea', 'group' => 'hero', 'label' => 'Hero Subtitle'],
            ['key' => 'hero_primary_cta', 'value' => 'Shop Capsules', 'type' => 'text', 'group' => 'hero', 'label' => 'Primary CTA Label'],
            ['key' => 'hero_secondary_cta', 'value' => 'Build Custom Pack', 'type' => 'text', 'group' => 'hero', 'label' => 'Secondary CTA Label'],
            ['key' => 'hero_quiz_cta', 'value' => 'Find My Blend (45s Quiz)', 'type' => 'text', 'group' => 'hero', 'label' => 'Quiz CTA Label'],
            ['key' => 'hero_social_proof', 'value' => '☕ Over 250,000+ recyclable capsules brewed across India', 'type' => 'text', 'group' => 'hero', 'label' => 'Hero Social Proof Text'],
            ['key' => 'hero_image_pill', 'value' => '10 Pods + 1 on us ✨', 'type' => 'text', 'group' => 'hero', 'label' => 'Hero Visual Floating Pill'],
            ['key' => 'hero_image_url', 'value' => '', 'type' => 'text', 'group' => 'hero', 'label' => 'Custom Hero Image URL (Optional)'],
            [
                'key' => 'trust_pillars_json',
                'value' => json_encode([
                    ['icon' => '☕', 'title' => 'Nespresso® Compatible', 'subtitle' => 'Fits all OriginalLine machines', 'highlight' => false, 'veg' => false],
                    ['icon' => '♻️', 'title' => 'Recyclable Aluminium', 'subtitle' => 'Airtight aroma • Zero plastic', 'highlight' => false, 'veg' => false],
                    ['icon' => '', 'title' => '100% Vegetarian', 'subtitle' => 'Pure roasted certified beans', 'highlight' => false, 'veg' => true],
                    ['icon' => '⚡🚚', 'title' => 'Pan India Express', 'subtitle' => '1–2 Business Days', 'highlight' => true, 'veg' => false],
                    ['icon' => '📊', 'title' => 'Coffee Intensity Scale', 'subtitle' => 'Calibrated 1 to 13 rating', 'highlight' => false, 'veg' => false],
                ], JSON_UNESCAPED_UNICODE),
                'type' => 'json',
                'group' => 'hero',
                'label' => '5 Value Pillars Strip (JSON)',
            ],

            // Catalog & Sections
            ['key' => 'series_title', 'value' => 'Our 5 Signature Blends', 'type' => 'text', 'group' => 'sections', 'label' => 'Series Section Title'],
            ['key' => 'series_subtitle', 'value' => 'Crafted for distinct flavour notes, exact intensity scales (1 to 13), and optimal serving extractions.', 'type' => 'textarea', 'group' => 'sections', 'label' => 'Series Section Subtitle'],
            ['key' => 'variant_3_title', 'value' => 'Shop Signature Capsules', 'type' => 'text', 'group' => 'sections', 'label' => 'Shop Capsules Section Heading'],
            ['key' => 'variant_3_subtitle', 'value' => 'Calibrated intensity, single-origin precision, and Subscribe & Save convenience.', 'type' => 'textarea', 'group' => 'sections', 'label' => 'Shop Capsules Section Subtitle'],
            ['key' => 'build_promo_badge', 'value' => 'Save up to 15%', 'type' => 'text', 'group' => 'sections', 'label' => 'Custom Pack Banner Badge'],
            ['key' => 'build_promo_title', 'value' => 'Build your custom capsule box', 'type' => 'text', 'group' => 'sections', 'label' => 'Custom Pack Banner Heading'],
            ['key' => 'build_promo_subtitle', 'value' => 'Pick any 20, 30 or 50 capsules across Torino Cacao, Nordic Biscotti, Lisboa Glaze, Sidamo Berry and Andes Tostado.', 'type' => 'textarea', 'group' => 'sections', 'label' => 'Custom Pack Banner Description'],
            ['key' => 'build_promo_cta', 'value' => 'Start Building Your Box', 'type' => 'text', 'group' => 'sections', 'label' => 'Custom Pack Banner CTA'],

            // Bundles Customizer & Pack Tiers
            ['key' => 'builder_title', 'value' => 'Build your own pack', 'type' => 'text', 'group' => 'bundles', 'label' => 'Builder Page Heading'],
            ['key' => 'builder_subtitle', 'value' => 'Pick your favorite combination of capsules across our artisanal blends.', 'type' => 'textarea', 'group' => 'bundles', 'label' => 'Builder Page Subtitle'],
            ['key' => 'builder_autofill_label', 'value' => '⚡ Auto-fill for me', 'type' => 'text', 'group' => 'bundles', 'label' => 'Auto-fill Button Label'],
            ['key' => 'builder_clear_label', 'value' => '🗑️ Clear all', 'type' => 'text', 'group' => 'bundles', 'label' => 'Clear Box Button Label'],
            ['key' => 'builder_step1_title', 'value' => 'Step 1: Choose pack size', 'type' => 'text', 'group' => 'bundles', 'label' => 'Step 1 Heading'],
            ['key' => 'builder_step2_title', 'value' => 'Step 2: Add your blend quantities', 'type' => 'text', 'group' => 'bundles', 'label' => 'Step 2 Heading'],
            ['key' => 'builder_step3_title', 'value' => 'Step 3: Select delivery frequency', 'type' => 'text', 'group' => 'bundles', 'label' => 'Step 3 Heading'],
            [
                'key' => 'pack_options_json',
                'value' => json_encode([
                    ['n' => 10, 'm' => 1.0, 'disc' => 'Standard'],
                    ['n' => 30, 'm' => 2.7, 'disc' => 'Save 10%'],
                    ['n' => 55, 'm' => 4.5, 'disc' => 'Save 18%'],
                ]),
                'type' => 'json',
                'group' => 'bundles',
                'label' => 'Product Pack Size Options',
            ],
            [
                'key' => 'builder_sizes_json',
                'value' => json_encode([
                    ['n' => 20, 'd' => 0.05, 'label' => 'Save 5%'],
                    ['n' => 30, 'd' => 0.10, 'label' => 'Save 10% (Popular)'],
                    ['n' => 50, 'd' => 0.15, 'label' => 'Save 15% (Best Value)'],
                ]),
                'type' => 'json',
                'group' => 'bundles',
                'label' => 'Custom Builder Box Tiers',
            ],

            // Subscribe & Purchase Type
            ['key' => 'subscription_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'subscriptions', 'label' => 'Enable Subscribe & Save Across Website'],
            ['key' => 'subscription_discount_percent', 'value' => '10', 'type' => 'number', 'group' => 'subscriptions', 'label' => 'Single Product (10 pods) Subscribe & Save (%)'],
            ['key' => 'subscription_group_discount_percent', 'value' => '10', 'type' => 'number', 'group' => 'subscriptions', 'label' => 'Group Pack (30/55 pods) Subscribe & Save (%)'],
            ['key' => 'subscription_builder_discount_percent', 'value' => '10', 'type' => 'number', 'group' => 'subscriptions', 'label' => 'Custom Box Builder Subscribe & Save (%)'],
            ['key' => 'subscription_once_title', 'value' => 'One-time purchase', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'One-time Option Heading'],
            ['key' => 'subscription_once_short_title', 'value' => 'One-time', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'One-time Summary Card Label'],
            ['key' => 'subscription_once_desc', 'value' => 'Single delivery', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'One-time Short Subtitle'],
            ['key' => 'subscription_once_builder_desc', 'value' => 'Order once whenever you need', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'One-time Builder Subtitle'],
            ['key' => 'subscription_sub_title', 'value' => 'Subscribe & Save', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'Subscribe Card Heading Prefix (auto appends %)'],
            ['key' => 'subscription_sub_short_title', 'value' => 'Subscribe', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'Subscribe Summary Card Label'],
            ['key' => 'subscription_sub_short_desc', 'value' => 'Auto-refill', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'Subscribe Summary Short Subtitle'],
            ['key' => 'subscription_sub_desc', 'value' => 'Auto-refill to your door • Cancel anytime', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'Subscribe Builder Subtitle'],
            ['key' => 'subscription_sub_product_desc', 'value' => 'Skip or cancel anytime', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'Subscribe Product Page Subtitle'],
            ['key' => 'subscription_cadence_note', 'value' => '✓ Skip, pause or cancel anytime in 1-click', 'type' => 'text', 'group' => 'subscriptions', 'label' => 'Cadence Assurance Note'],
            [
                'key' => 'subscription_frequencies_json',
                'value' => json_encode([
                    'Every 2 weeks',
                    'Every 4 weeks (Most Popular)',
                    'Every 8 weeks',
                ], JSON_UNESCAPED_UNICODE),
                'type' => 'json',
                'group' => 'subscriptions',
                'label' => 'Subscription Delivery Cadences',
            ],

            // Cart, Checkout & Store Policies
            ['key' => 'free_shipping_threshold', 'value' => '899', 'type' => 'number', 'group' => 'cart_policies', 'label' => 'Free Express Shipping Threshold (INR)'],
            ['key' => 'standard_shipping_fee', 'value' => '139', 'type' => 'number', 'group' => 'cart_policies', 'label' => 'Standard Shipping Fee Under Threshold (INR)'],
            ['key' => 'cart_title', 'value' => 'Your Shopping Cart', 'type' => 'text', 'group' => 'cart_policies', 'label' => 'Cart Drawer Heading'],
            ['key' => 'cart_shipping_label', 'value' => 'Pan-India Express (1-2 Days)', 'type' => 'text', 'group' => 'cart_policies', 'label' => 'Cart Shipping Line Label'],
            ['key' => 'cart_coupons_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'Show Promo Code Box in Cart'],
            ['key' => 'cart_whatsapp_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'Show Order via WhatsApp Button in Cart'],
            ['key' => 'cart_whatsapp_label', 'value' => 'Order via WhatsApp', 'type' => 'text', 'group' => 'cart_policies', 'label' => 'Cart WhatsApp Button Label'],
            ['key' => 'cart_policy_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'Show Cart Policy Notice Inside Cart Drawer'],
            ['key' => 'cart_policy_title', 'value' => 'Shipping & Return Guarantee', 'type' => 'text', 'group' => 'cart_policies', 'label' => 'Cart Policy Box Title'],
            ['key' => 'cart_policy_text', 'value' => 'Dispatched within 1-2 business days • 7-day sealed sleeve replacement • 100% Vegetarian & Recyclable', 'type' => 'textarea', 'group' => 'cart_policies', 'label' => 'Cart Policy Box Text'],
            ['key' => 'checkout_enable_upi', 'value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'Allow UPI / QR Payment at Checkout'],
            ['key' => 'checkout_enable_card', 'value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'Allow Cards / Net Banking at Checkout'],
            ['key' => 'checkout_enable_cod', 'value' => '0', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'Allow Cash on Delivery (COD) at Checkout'],
            ['key' => 'razorpay_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'Enable Razorpay Online Checkout (UPI / Cards / Wallets)'],
            ['key' => 'razorpay_key_id', 'value' => '', 'type' => 'text', 'group' => 'cart_policies', 'label' => 'Razorpay Key ID (rzp_test_... or rzp_live_...)'],
            ['key' => 'razorpay_key_secret', 'value' => '', 'type' => 'text', 'group' => 'cart_policies', 'label' => 'Razorpay Key Secret (Server-Side Signature Verification)'],
            ['key' => 'otp_test_mode', 'value' => '0', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'Customer OTP Test Mode (Shows OTP in Toast when SMS Webhook unset)'],
            ['key' => 'otp_sms_webhook_url', 'value' => '', 'type' => 'text', 'group' => 'cart_policies', 'label' => 'Customer OTP SMS Webhook URL (Optional Production Gateway)'],
            ['key' => 'checkout_tax_note', 'value' => 'Includes all taxes and Pan-India Express shipping (1-2 days).', 'type' => 'textarea', 'group' => 'cart_policies', 'label' => 'Checkout Summary Tax & Shipping Note'],
            ['key' => 'quiz_duo_enabled', 'value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'Enable Quiz Duo Bundle Offer'],
            ['key' => 'quiz_duo_title', 'value' => 'Taste The Duo Bundle (Rank #1 + #2)', 'type' => 'text', 'group' => 'cart_policies', 'label' => 'Quiz Duo Bundle Title'],
            ['key' => 'quiz_duo_discount_percent', 'value' => '10', 'type' => 'number', 'group' => 'cart_policies', 'label' => 'Quiz Duo Bundle Discount (%)'],
            ['key' => 'quiz_duo_subtitle', 'value' => 'Explore both signature profiles together. Unlocks FREE Pan-India Express Delivery + 10% discount!', 'type' => 'textarea', 'group' => 'cart_policies', 'label' => 'Quiz Duo Bundle Description'],

            // Origins & Roastery
            ['key' => 'origins_badge', 'value' => "Sourced from the World's Best Terroirs", 'type' => 'text', 'group' => 'origins', 'label' => 'Origins Badge'],
            ['key' => 'origins_title', 'value' => 'Coffee Origins', 'type' => 'text', 'group' => 'origins', 'label' => 'Origins Section Title'],
            ['key' => 'origins_quote', 'value' => 'Good coffee starts long before the capsule.', 'type' => 'text', 'group' => 'origins', 'label' => 'Origins Italic Subtitle'],
            ['key' => 'origins_description', 'value' => 'High-altitude volcanic soil, pure mountain air, and generations of farming heritage—true quality begins at the source. We carefully select only 100% specialty grade green Arabica beans from the world’s most renowned coffee origins, working with growers who share our relentless commitment to excellence. Before a single bean is chosen, it is hand-picked, cupped, and evaluated to ensure it meets our exacting standards for density, sweetness, and complex aromatic potential.', 'type' => 'textarea', 'group' => 'origins', 'label' => 'Origins Intro Paragraph'],
            ['key' => 'roastery_badge', 'value' => 'Artisan Precision', 'type' => 'text', 'group' => 'origins', 'label' => 'Roastery Callout Badge'],
            ['key' => 'roastery_title', 'value' => 'Master Roasting, Single Facility Care', 'type' => 'text', 'group' => 'origins', 'label' => 'Roastery Callout Title'],
            ['key' => 'roastery_description', 'value' => 'To honor these extraordinary origins, every batch is master-roasted in our state-of-the-art, single roasting facility. Bringing all roasting under one roof allows us to maintain complete artisan control over roast profiles, temperature curves, and degassing times. By combining precision technology with human craftsmanship, we lock in peak freshness and flavor integrity, ensuring every capsule delivers a pristine, cafe-quality extraction in your cup.', 'type' => 'textarea', 'group' => 'origins', 'label' => 'Roastery Callout Description'],

            // Story
            ['key' => 'why_pillars_title', 'value' => 'Why coffee lovers choose Orelli', 'type' => 'text', 'group' => 'story', 'label' => '3 Pillars Section Title'],
            [
                'key' => 'why_pillars_json',
                'value' => json_encode([
                    ['kicker' => '01 / Craft', 'title' => 'Small Batch Drum Roasting', 'body' => 'Every lot is drum-roasted to bring out nuanced terroir notes, nitrogen-flushed, and sealed in airtight aluminium capsules.'],
                    ['kicker' => '02 / Pure', 'title' => '100% Vegetarian Certified', 'body' => 'Pure estate beans roasted and packed under strict food safety standards. Certified vegetarian with zero artificial fillers.'],
                    ['kicker' => '03 / Planet', 'title' => 'Closed-Loop Aluminium Recycling', 'body' => 'Zero plastic waste. Send your empty pods back in our prepaid return pouches for closed-loop recycling into new aluminium products.'],
                ]),
                'type' => 'json',
                'group' => 'story',
                'label' => '3 Pillars Cards (JSON)',
            ],
            ['key' => 'story_top_badge', 'value' => "India's First Nespresso® Capsule with Gourmet Coffees from Around the World", 'type' => 'text', 'group' => 'story', 'label' => 'Why Orelli Badge'],
            ['key' => 'story_heading', 'value' => 'Why Orelli?', 'type' => 'text', 'group' => 'story', 'label' => 'Why Orelli Heading'],
            ['key' => 'story_heading_accent', 'value' => 'Beyond the Horizon', 'type' => 'text', 'group' => 'story', 'label' => 'Why Orelli Italic Accent'],
            [
                'key' => 'story_paragraphs_json',
                'value' => json_encode([
                    'India produces incredible, world-class coffees—yet local beans represent just one small corner of a vast and vibrant coffee universe.',
                    'At Orelli, we believe your morning cup should be a passport, not a loop. We cross oceans to hand-select high-altitude 100% Arabica beans from the world’s most coveted growing regions: the lush highlands of Sidamo, the volcanic peaks of Colombia, and the heritage estates of Central America and East Africa.',
                    'To honor these global origins, every batch is master-roasted in a state-of-the-art facility right here in India, locking in peak freshness while crafting precise flavor profiles inspired by iconic global roasts. From the dark, brooding ristrettos of Northern Italy to the smooth, comforting brews of Scandinavia, Orelli brings the world’s finest coffee rituals straight to your home, one capsule at a time.',
                ], JSON_UNESCAPED_UNICODE),
                'type' => 'json',
                'group' => 'story',
                'label' => 'Why Orelli Paragraphs',
            ],
            ['key' => 'founders_title', 'value' => 'Founders Harsh & Sahil', 'type' => 'text', 'group' => 'story', 'label' => 'Founders Card Title'],
            ['key' => 'founders_quote', 'value' => '"We realised that coffee wasn\'t just a caffeine delivery system—it was an experience, a memory of a place, and a daily moment of connection."', 'type' => 'textarea', 'group' => 'story', 'label' => 'Founders Quote'],
            ['key' => 'founders_company', 'value' => 'Orelli Specialty Coffee Roasters', 'type' => 'text', 'group' => 'story', 'label' => 'Founders Card Brand Title'],
            ['key' => 'founders_location', 'value' => 'London Inspiration • Indian Roasting Excellence', 'type' => 'text', 'group' => 'story', 'label' => 'Founders Card Sub-caption'],
            ['key' => 'coffee_story_badge', 'value' => 'The Coffee Story', 'type' => 'text', 'group' => 'story', 'label' => 'Coffee Story Badge'],
            ['key' => 'coffee_story_heading', 'value' => 'Born in London, Crafted for Your Daily Ritual', 'type' => 'text', 'group' => 'story', 'label' => 'Coffee Story Heading'],
            [
                'key' => 'coffee_story_paragraphs_json',
                'value' => json_encode([
                    'The Orelli story didn’t begin in a boardroom—it began in a tiny London kitchen over a freshly pulled morning espresso.',
                    'Founders Harsh and Sahil first met as college mates, a friendship that eventually led them to live together in London. Though their careers pulled them into entirely different industries and gruelling schedules, one constant held their days together: the non-negotiable morning coffee ritual.',
                    'Living in one of the world’s most vibrant coffee capitals exposed Harsh and Sahil to a breathtaking spectrum of origins, roast profiles, and preparation styles. They realised that coffee wasn\'t just a caffeine delivery system—it was an experience, a memory of a place, and a daily moment of connection.',
                    'When they returned to India, they noticed a gap. While the domestic coffee landscape was growing, coffee lovers were largely restricted to single-origin local beans, missing out on the world\'s most iconic coffee cultures.',
                    'Driven by their shared passion and firsthand exposure to global coffee houses, Orelli was born. Harsh and Sahil set out with a simple mission: to curate, roast, and package the world\'s finest specialty Arabicas into effortless, Nespresso-compatible pods. An invitation to slow down, explore new horizons, and make your morning ritual extraordinary.',
                ], JSON_UNESCAPED_UNICODE),
                'type' => 'json',
                'group' => 'story',
                'label' => 'Founders Story Paragraphs',
            ],

            // Sustainability
            ['key' => 'sustain_badge', 'value' => 'Conscious Coffee', 'type' => 'text', 'group' => 'sustainability', 'label' => 'Sustainability Badge'],
            ['key' => 'sustain_title', 'value' => 'Sustainability', 'type' => 'text', 'group' => 'sustainability', 'label' => 'Sustainability Title'],
            ['key' => 'sustain_subtitle', 'value' => 'Good Coffee Should Leave a Good Impression.', 'type' => 'text', 'group' => 'sustainability', 'label' => 'Sustainability Italic Subtitle'],
            ['key' => 'sustain_intro', 'value' => 'At Orelli, we believe the best things in life are worth slowing down for. A beautifully brewed espresso, the aroma of freshly roasted beans, a moment to yourself before the day begins. These small pleasures matter, and so do the choices behind them.', 'type' => 'textarea', 'group' => 'sustainability', 'label' => 'Sustainability Intro'],
            [
                'key' => 'sustain_cards_json',
                'value' => json_encode([
                    ['icon' => '🌱', 'title' => 'Every Cup Has a Story. So Does Its Footprint.', 'body' => "Coffee travels a remarkable journey before it reaches your cup. We believe that appreciating great coffee also means paying attention to how it is sourced, prepared, packaged and enjoyed. Sustainability isn't a single decision; it's a series of thoughtful choices made along the way.", 'footer' => 'Thoughtfully Sourced →'],
                    ['icon' => '🎯', 'title' => 'Nothing Extra. Just Exceptional Coffee.', 'body' => 'Our capsules are designed around one simple idea: a great cup, precisely portioned. Brewing one serving at a time gives you control over how much coffee you prepare, helping avoid leftover brewed coffee and unnecessary waste.', 'footer' => 'Zero Brewed Waste →'],
                    ['icon' => '♻️', 'title' => 'Protecting What Matters.', 'body' => 'The character of a coffee lies in its aroma, flavour and the nuances that make each origin unique. Our aluminium capsules help protect these qualities from oxygen, light and moisture, keeping the coffee sealed until the moment you brew. Aluminium can also be recycled repeatedly without losing its fundamental properties.', 'footer' => '100% Recyclable Aluminium →'],
                ], JSON_UNESCAPED_UNICODE),
                'type' => 'json',
                'group' => 'sustainability',
                'label' => 'Sustainability 3 Cards',
            ],
            ['key' => 'sustain_manifesto_title', 'value' => 'A More Considered Kind of Everyday Luxury', 'type' => 'text', 'group' => 'sustainability', 'label' => 'Manifesto Heading'],
            ['key' => 'sustain_manifesto_body', 'value' => "We don't believe enjoying exceptional coffee and making thoughtful choices need to be mutually exclusive. For us, progress lies in questioning conventions, choosing materials with care and continually looking for ways to do better. We may begin with a capsule, but our ambition extends beyond it: to make discovering the world's coffee cultures a daily pleasure that feels as considered as it tastes.", 'type' => 'textarea', 'group' => 'sustainability', 'label' => 'Manifesto Body'],
            ['key' => 'sustain_manifesto_signoff', 'value' => 'Orelli. Extraordinary coffee, thoughtfully enjoyed.', 'type' => 'text', 'group' => 'sustainability', 'label' => 'Manifesto Sign-off'],

            // Contact, Social & Banners
            ['key' => 'whatsapp_number', 'value' => '918356946128', 'type' => 'text', 'group' => 'contact_social', 'label' => 'WhatsApp Number (With Country Code, No +)'],
            ['key' => 'whatsapp_display', 'value' => '+91 8356946128', 'type' => 'text', 'group' => 'contact_social', 'label' => 'WhatsApp Display Text'],
            ['key' => 'whatsapp_hours', 'value' => 'Instant response (9 AM - 8 PM)', 'type' => 'text', 'group' => 'contact_social', 'label' => 'WhatsApp Concierge Hours'],
            ['key' => 'support_email', 'value' => 'info@ecomirai.co', 'type' => 'text', 'group' => 'contact_social', 'label' => 'Customer Support Email'],
            ['key' => 'corporate_email', 'value' => 'info@ecomirai.co', 'type' => 'text', 'group' => 'contact_social', 'label' => 'Corporate Support Email'],
            ['key' => 'support_email_sla', 'value' => 'Within 4 business hours', 'type' => 'text', 'group' => 'contact_social', 'label' => 'Email Response Time'],
            ['key' => 'instagram_handle', 'value' => '@orelli_coffee', 'type' => 'text', 'group' => 'contact_social', 'label' => 'Instagram Handle'],
            ['key' => 'instagram_url', 'value' => 'https://www.instagram.com/orelli_coffee/', 'type' => 'text', 'group' => 'contact_social', 'label' => 'Instagram Profile URL'],
            ['key' => 'company_legal_name', 'value' => 'ORELLI (ECOMIRAI LLP)', 'type' => 'text', 'group' => 'contact_social', 'label' => 'Company Legal Name'],
            ['key' => 'address', 'value' => 'Unit 1 Karishma Industrial Estate, Waliv, Dhumal Nagar, Vasai East, Maharashtra 401208', 'type' => 'textarea', 'group' => 'contact_social', 'label' => 'Physical Address'],
            ['key' => 'contact_heading', 'value' => 'Get in touch with Orelli', 'type' => 'text', 'group' => 'contact_social', 'label' => 'Contact Page Heading'],
            ['key' => 'contact_subtitle', 'value' => 'Have a question about our roasts, your delivery, recycling pickup, or customized corporate orders? We’d love to assist you.', 'type' => 'textarea', 'group' => 'contact_social', 'label' => 'Contact Page Subtitle'],
            ['key' => 'b2b_badge', 'value' => 'Corporate & Hospitality', 'type' => 'text', 'group' => 'contact_social', 'label' => 'B2B Banner Badge'],
            ['key' => 'b2b_title', 'value' => 'Coffee for your office or café', 'type' => 'text', 'group' => 'contact_social', 'label' => 'B2B Banner Heading'],
            ['key' => 'b2b_subtitle', 'value' => 'Special wholesale pricing, weekly automated refills, and curated tasting boxes for modern workspaces and boutique hotels.', 'type' => 'textarea', 'group' => 'contact_social', 'label' => 'B2B Banner Subtitle'],
            ['key' => 'newsletter_title', 'value' => 'Join the Orelli Coffee Club', 'type' => 'text', 'group' => 'contact_social', 'label' => 'Newsletter Section Heading'],
            ['key' => 'newsletter_subtitle', 'value' => 'Unlock exclusive limited-edition micro-lot alerts and 10% off your first box (use code WELCOME10).', 'type' => 'textarea', 'group' => 'contact_social', 'label' => 'Newsletter Section Subtitle'],
            ['key' => 'newsletter_coupon_code', 'value' => 'WELCOME10', 'type' => 'text', 'group' => 'contact_social', 'label' => 'Newsletter Signup Coupon Code (must be an active coupon)'],
            ['key' => 'mail_enabled', 'value' => '0', 'type' => 'boolean', 'group' => 'email', 'label' => 'Email Inquiries to the Team'],
            ['key' => 'mail_notify_to', 'value' => '', 'type' => 'text', 'group' => 'email', 'label' => 'Send Inquiries To (comma-separated emails)'],
            ['key' => 'mail_from_address', 'value' => '', 'type' => 'text', 'group' => 'email', 'label' => 'From Email Address'],
            ['key' => 'mail_from_name', 'value' => 'Orelli Coffee', 'type' => 'text', 'group' => 'email', 'label' => 'From Name'],
            ['key' => 'smtp_host', 'value' => '', 'type' => 'text', 'group' => 'email', 'label' => 'SMTP Host'],
            ['key' => 'smtp_port', 'value' => '587', 'type' => 'number', 'group' => 'email', 'label' => 'SMTP Port'],
            ['key' => 'smtp_encryption', 'value' => 'tls', 'type' => 'text', 'group' => 'email', 'label' => 'SMTP Encryption'],
            ['key' => 'smtp_username', 'value' => '', 'type' => 'text', 'group' => 'email', 'label' => 'SMTP Username'],
            ['key' => 'smtp_password', 'value' => '', 'type' => 'text', 'group' => 'email', 'label' => 'SMTP Password'],

            // Legal & Footer
            ['key' => 'legal_effective_date', 'value' => 'November 2026', 'type' => 'text', 'group' => 'legal', 'label' => 'Legal Effective Date'],
            ['key' => 'legal_jurisdiction', 'value' => 'Mumbai, Maharashtra', 'type' => 'text', 'group' => 'legal', 'label' => 'Governing Jurisdiction'],
            ['key' => 'grievance_officer_name', 'value' => 'Sahil Nathani', 'type' => 'text', 'group' => 'legal', 'label' => 'Grievance Officer Name'],
            ['key' => 'grievance_officer_email', 'value' => 'info@ecomirai.co ; sahil@ecomirai.co', 'type' => 'text', 'group' => 'legal', 'label' => 'Grievance Officer Email(s)'],
            [
                'key' => 'terms_sections_json',
                'value' => json_encode([
                    ['title' => '1. General & Intellectual Property', 'body' => 'All content on this website—including brand names, logos, product names, packaging designs, text, graphics, and imagery—is the exclusive intellectual property of ORELLI and is protected under applicable Indian copyright and trademark laws. Nespresso® is a registered trademark of Société des Produits Nestlé S.A.'],
                    ['title' => '2. Product Information & Pricing', 'body' => 'All prices listed on the website are in Indian Rupees (INR) and are inclusive of applicable Goods and Services Tax (GST), unless stated otherwise. Slight variations in roast color or flavor perception are natural to specialty agricultural products.'],
                    ['title' => '3. Orders & Payments', 'body' => 'Placing an order constitutes an offer to purchase, subject to acceptance and stock availability. Payments are processed securely through verified payment gateways supporting UPI, Credit/Debit Cards, Net Banking, and Cash on Delivery (where eligible).'],
                    ['title' => '4. Shipping & Delivery Policy', 'body' => 'Orders are typically dispatched within 1–2 business days from our facility. Standard express transit takes 2–5 business days depending on destination pin code across India.'],
                    ['title' => '5. Returns, Replacements & Refunds Policy', 'body' => 'Because coffee is a consumable food product, returns or replacements are eligible within 7 days of delivery only if outer capsule sleeves remain sealed and unopened, or if capsules arrive damaged with punctured seals in transit (report within 48 hours with unboxing photos). Approved refunds are processed within 5–7 business days.'],
                    ['title' => '6. Limitation of Liability', 'body' => 'ORELLI shall not be liable for indirect or consequential damages arising from improper use of third-party brewing machines. Always follow your machine manufacturer instructions.'],
                    ['title' => '7. Governing Law & Jurisdiction', 'body' => 'These Terms & Conditions shall be governed by the laws of India under the exclusive jurisdiction of the courts located in the jurisdiction listed above.'],
                ], JSON_UNESCAPED_UNICODE),
                'type' => 'json',
                'group' => 'legal',
                'label' => 'Terms, Shipping & Refund Policy Sections',
            ],
            [
                'key' => 'privacy_sections_json',
                'value' => json_encode([
                    ['title' => '1. Information We Collect', 'body' => 'Contact & Delivery Information (name, email, phone, shipping address), Transaction Details (order history and payment status; no card/UPI PINs stored), and technical cookie data for cart state and site performance.'],
                    ['title' => '2. How We Use Your Information', 'body' => 'Fulfilling and shipping your coffee orders, sending transactional updates, managing subscriptions and support queries, and sending newsletters if opted in.'],
                    ['title' => '3. Sharing of Information with Third Parties', 'body' => 'We never sell personal data. We share necessary delivery and payment data strictly with verified logistics couriers, payment gateways, and analytics providers.'],
                    ['title' => '4. Cookies & Tracking Technologies', 'body' => 'Essential cookies preserve shopping cart items and theme/login preferences.'],
                    ['title' => '5. Data Security', 'body' => 'Industry-standard SSL encryption and security protocols safeguard your data against unauthorized access.'],
                    ['title' => '6. Your Rights Under Indian Law (DPDP Act 2023)', 'body' => 'You have the right to request access, correction, or deletion of personal data and withdraw marketing consent anytime.'],
                ], JSON_UNESCAPED_UNICODE),
                'type' => 'json',
                'group' => 'legal',
                'label' => 'Privacy Policy Sections (DPDP Compliant)',
            ],
            ['key' => 'footer_description', 'value' => 'Nespresso® compatible recyclable aluminium coffee capsules. 100% Vegetarian. Pan-India express delivery in 1-2 business days.', 'type' => 'textarea', 'group' => 'legal', 'label' => 'Footer Brand Description'],
            ['key' => 'footer_copyright', 'value' => '© 2026 Orelli Coffee (orellicoffee.com). All rights reserved. Nespresso® is a registered trademark of Société des Produits Nestlé S.A. Orelli is not affiliated with Nestlé.', 'type' => 'textarea', 'group' => 'legal', 'label' => 'Footer Copyright Line'],
        ];

        SiteSetting::query()
            ->whereIn('key', [
                'show_variant_1',
                'show_variant_2',
                'show_variant_3',
                'variant_1_title',
                'variant_1_subtitle',
                'variant_2_title',
                'variant_2_subtitle',
            ])
            ->delete();

        foreach ($settings as $idx => $s) {
            $existing = SiteSetting::query()->where('key', $s['key'])->first();
            if ($existing) {
                $updates = [
                    'type' => $s['type'],
                    'group' => $s['group'],
                    'label' => $s['label'],
                    'sort_order' => $idx + 1,
                ];
                if (
                    ($s['key'] === 'variant_3_title' && str_contains((string) $existing->value, 'Variant 3'))
                    || ($s['key'] === 'variant_3_subtitle' && (str_contains((string) $existing->value, 'Editorial rounded showcase') || str_contains((string) $existing->value, 'Modern luxury coffee boutique design')))
                ) {
                    $updates['value'] = $s['value'];
                }
                $existing->update($updates);
            } else {
                SiteSetting::query()->create([
                    'key' => $s['key'],
                    'value' => $s['value'],
                    'type' => $s['type'],
                    'group' => $s['group'],
                    'label' => $s['label'],
                    'sort_order' => $idx + 1,
                ]);
            }
        }
    }

    private function seedBlends(): void
    {
        $blends = [
            [
                'slug' => 'torino-cacao',
                'name' => 'Torino Cacao',
                'color' => '#154734',
                'price' => 499,
                'intensity' => 10,
                'roast' => 'Dark Roast',
                'tasting_notes' => 'Dark Chocolate • Cacao Nibs • Velvety',
                'description' => 'Inspired by the historic espresso bars of northern Italy, Torino Cacao celebrates the timeless art of the dark roast. We masterfully blended select Arabicas from Latin America, East Africa, and South Asia to craft a velvety, full-bodied cup. Enjoyed black, it reveals rich natural notes of bittersweet dark chocolate, roasted cacao nibs, and a lingering, syrupy finish. Pure Italian cafe indulgence, captured in every effortless pour.',
                'in_stock' => true,
                'tag' => 'Italian Heritage',
                'bg_class' => 'img-box1',
                'serve_labels' => ['Espresso (40ml)', 'With Milk / Cappuccino'],
                'serve_icons' => ['espresso', 'milk'],
                'quiz_key' => 'torino',
                'quiz_badge' => 'Italian Heritage',
                'quiz_notes' => 'Dark Chocolate • Roasted Hazelnuts • Dense Velvet Body',
                'quiz_desc' => 'Crafted for lovers of bold, dark roasts with rich midnight cocoa depth. Perfect for authentic Italian espressos and intense morning kicks.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'nordic-biscotti',
                'name' => 'Nordic Biscotti',
                'color' => '#D8A500',
                'price' => 519,
                'intensity' => 7,
                'roast' => 'Medium Roast',
                'tasting_notes' => 'Milk Chocolate • Malty • Biscuit • Hazelnut',
                'description' => 'In the quiet cafes of Scandinavia, coffee is an art of comfort and balance. Inspired by smooth Nordic roast profiles, we blended gentle Arabicas to craft a cup that blooms effortlessly when paired with milk. Rich yet low in bitterness, it delivers comforting natural notes of creamy milk chocolate, malted grain, toasted hazelnut, and freshly baked biscuit. It is your everyday morning latte, refined to pure perfection.',
                'in_stock' => true,
                'tag' => 'Nordic Roast',
                'bg_class' => 'img-box2',
                'serve_labels' => ['Lungo (110ml)', 'Espresso (40ml)'],
                'serve_icons' => ['lungo', 'espresso'],
                'quiz_key' => 'nordic',
                'quiz_badge' => 'Nordic Roast',
                'quiz_notes' => 'Milk Chocolate • Malty • Baked Biscotti • Honey Warmth',
                'quiz_desc' => 'Smooth, balanced, and deeply comforting. Inspired by Swedish bakery cafes, it shines as a silky latte, cappuccino, or relaxed morning brew.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'lisboa-glaze',
                'name' => 'Lisboa Glaze',
                'color' => '#C67D28',
                'price' => 499,
                'intensity' => 6,
                'roast' => 'Medium-Light Roast',
                'tasting_notes' => 'Floral • Orange Citrus • Toffee',
                'description' => 'During our global tasting sessions, the distinct, intoxicating floral aroma of this singular blend immediately stood out—a true masterpiece we knew our drinkers had to experience. Inspired by Lisbon’s vibrant coffee houses, it offers a clean cup designed to transform with milk. Rare Arabicas from Latin America and Africa intertwine to reveal delicate floral notes, a sweet sparkle of orange citrus, and a rich, buttery toffee finish. A personal favourite from our curation journey, crafted to bring pure joy to your daily coffee ritual.',
                'in_stock' => true,
                'tag' => 'Smooth & Sweet',
                'bg_class' => 'img-box3',
                'serve_labels' => ['Lungo (110ml)', 'With Milk / Latte'],
                'serve_icons' => ['lungo', 'milk'],
                'quiz_key' => 'lisboa',
                'quiz_badge' => 'Smooth & Sweet',
                'quiz_notes' => 'Pastel de Nata Pastry • Brown Sugar Glaze • Candied Citrus',
                'quiz_desc' => 'Bright, sweet, and approachable with vibrant European terrace charm. Delivers a delicate caramel glaze finish that is smooth from first sip to last.',
                'sort_order' => 3,
            ],
            [
                'slug' => 'sidamo-berry',
                'name' => 'Sidamo Berry',
                'color' => '#A82B11',
                'price' => 549,
                'intensity' => 9,
                'roast' => 'Light-Medium Roast',
                'tasting_notes' => 'Prunes • Wild Berry • Dark Chocolate',
                'description' => 'Sourced directly from Sidamo in the Ethiopian highlands, this single-origin Arabica thrives in volcanic soil to produce world-renowned wild aromatics. Hand-selected for its vibrant complexity, this coffee offers a juicy, syrupy texture that coats the palate. Served black, it unlocks striking natural notes of sweet prunes, sun-ripened wild berries, and a lingering dark chocolate finish. An extraordinary specialty coffee journey, brewed at the simple touch of a button.',
                'in_stock' => true,
                'tag' => 'Single Origin',
                'bg_class' => 'img-box4',
                'serve_labels' => ['Espresso (40ml)', 'Ristretto (25ml)'],
                'serve_icons' => ['espresso', 'ristretto'],
                'quiz_key' => 'sidamo',
                'quiz_badge' => 'Single Origin',
                'quiz_notes' => 'Wild Blackberry • Prunes • Floral Jasmine • Vibrant Acidity',
                'quiz_desc' => 'Exotic Ethiopian single-origin high-altitude beans. Crisp, juicy, and expressive, perfect for aromatic black cups and refreshing iced Americanos.',
                'sort_order' => 4,
            ],
            [
                'slug' => 'andes-tostado',
                'name' => 'Andes Tostado',
                'color' => '#202B24',
                'price' => 529,
                'intensity' => 11,
                'roast' => 'Intense Dark Roast',
                'tasting_notes' => 'Cinnamon • Smoky • Oaky • Malty • Caramel',
                'description' => "Traversing the high-altitude volcanic peaks of Colombia's Andes, these gourmet Arabica beans absorb the rugged character of mountain air. Master-roasted to reveal a brooding complexity, this versatile blend balances dark oakwood smoke with warming spice. Expect an intriguing cup layered with natural notes of aromatic cinnamon, toasted malt, and a smooth caramelized finish. Distinctive, bold, and memorable—whether enjoyed as a crisp black espresso or a velvety flat white.",
                'in_stock' => true,
                'tag' => 'High Intensity',
                'bg_class' => 'img-box5',
                'serve_labels' => ['Ristretto (25ml)', 'Espresso (40ml)', 'With Milk'],
                'serve_icons' => ['ristretto', 'espresso', 'milk'],
                'quiz_key' => 'andes',
                'quiz_badge' => 'High Intensity',
                'quiz_notes' => 'Cinnamon • Smoky Oak • High Altitude Complexity',
                'quiz_desc' => 'Grown on steep Colombian Andean slopes. A masterclass in spicy warmth, oak complexity, and commanding intensity that handles both milk and black extractions flawlessly.',
                'sort_order' => 5,
            ],
        ];

        foreach ($blends as $b) {
            Blend::query()->updateOrCreate(['slug' => $b['slug']], $b);
        }
    }

    private function seedOrigins(): void
    {
        $origins = [
            [
                'country' => 'Guatemala',
                'flag' => '🇬🇹',
                'region' => 'Antigua & Huehuetenango',
                'elevation' => '1,500m – 1,900m',
                'soil' => 'Rich volcanic valley soil & microclimates',
                'character' => 'Candied orange citrus, delicate floral notes, sweet buttery toffee finish.',
                'blends_used' => 'Featured in Lisboa Glaze & Torino Cacao',
                'badge' => 'Volcanic Soil',
                'pin_x' => 249,
                'pin_y' => 209,
                'pin_label' => '🇬🇹 Guatemala',
                'sort_order' => 1,
            ],
            [
                'country' => 'Honduras',
                'flag' => '🇭🇳',
                'region' => 'Montecillos & Marcala',
                'elevation' => '1,400m – 1,700m',
                'soil' => 'Highland mountainous loam',
                'character' => 'Smooth caramelized sweetness, brown sugar, vibrant citrus sparkle.',
                'blends_used' => 'Featured in Lisboa Glaze',
                'badge' => 'High-Grown Arabica',
                'pin_x' => 260,
                'pin_y' => 214,
                'pin_label' => '🇭🇳 Honduras',
                'sort_order' => 2,
            ],
            [
                'country' => 'Colombia',
                'flag' => '🇨🇴',
                'region' => 'Andes Volcanic Peaks',
                'elevation' => '1,700m – 2,100m',
                'soil' => 'High-altitude volcanic Andean slopes',
                'character' => 'Brooding complexity, aromatic cinnamon spice, toasted malt, dark oakwood smoke.',
                'blends_used' => 'Featured in Andes Tostado & Torino Cacao',
                'badge' => 'High Altitude Andes',
                'pin_x' => 290,
                'pin_y' => 242,
                'pin_label' => '🇨🇴 Colombia',
                'sort_order' => 3,
            ],
            [
                'country' => 'Brazil',
                'flag' => '🇧🇷',
                'region' => 'Cerrado Mineiro & Sul de Minas',
                'elevation' => '950m – 1,250m',
                'soil' => 'Sun-drenched plateau terroir',
                'character' => 'Creamy milk chocolate, malted grain, toasted hazelnut, velvet body.',
                'blends_used' => 'Featured in Torino Cacao & Nordic Biscotti',
                'badge' => 'Heritage Arabica',
                'pin_x' => 371,
                'pin_y' => 301,
                'pin_label' => '🇧🇷 Brazil',
                'sort_order' => 4,
            ],
            [
                'country' => 'Ethiopia',
                'flag' => '🇪🇹',
                'region' => 'Sidamo Highlands',
                'elevation' => '1,800m – 2,200m',
                'soil' => 'Fertile volcanic highland soil',
                'character' => 'Wild sun-ripened berries, sweet prunes, floral jasmine aromatics, dark chocolate finish.',
                'blends_used' => 'Single Origin: Sidamo Berry',
                'badge' => 'Single Origin Heirloom',
                'pin_x' => 607,
                'pin_y' => 232,
                'pin_label' => '🇪🇹 Ethiopia',
                'sort_order' => 5,
            ],
            [
                'country' => 'Premium Indian Arabica',
                'flag' => '🇮🇳',
                'region' => 'Western Ghats (Chikkamagaluru & Baba Budan)',
                'elevation' => '1,100m – 1,450m',
                'soil' => 'Biodiverse forest shade canopy & tropical rain mist',
                'character' => 'Dense velvety body, roasted cacao nibs, subtle warming spice, thick golden crema.',
                'blends_used' => 'Featured in Torino Cacao & Master Roasts',
                'badge' => 'Shade-Grown Heritage',
                'pin_x' => 710,
                'pin_y' => 225,
                'pin_label' => '🇮🇳 Premium Indian Arabica',
                'sort_order' => 6,
            ],
        ];

        foreach ($origins as $o) {
            Origin::query()->updateOrCreate(['country' => $o['country']], $o);
        }
    }

    private function seedFaqs(): void
    {
        $faqs = [
            [
                'question' => 'Will Orelli capsules work with my Nespresso machine?',
                'answer' => 'Yes. Orelli capsules are engineered to be 100% compatible with all original Nespresso® machine models (including Inissia, Pixie, Essenza Mini, Citiz, Lattissima, and Atelier). Technically, any capsule machine designed for Nespresso® OriginalLine pods will work seamlessly with Orelli.',
                'category' => 'coffee',
                'show_on_home' => true,
                'is_default_open' => true,
                'sort_order' => 1,
            ],
            [
                'question' => 'Can I make both black and milk-based coffee?',
                'answer' => "Absolutely. Enjoy your coffee as an espresso or lungo, drink it black, or add milk to make your favourite cappuccino, latte or flat white. Check each blend's recommended serving size.",
                'category' => 'coffee',
                'show_on_home' => true,
                'is_default_open' => false,
                'sort_order' => 2,
            ],
            [
                'question' => 'How do I choose the right coffee?',
                'answer' => 'Start with your taste. Prefer something smooth and mellow, or bold and intense? Explore our blend descriptions and intensity guides to find your match.',
                'category' => 'coffee',
                'show_on_home' => false,
                'is_default_open' => false,
                'sort_order' => 3,
            ],
            [
                'question' => 'How should I store my coffee pods?',
                'answer' => 'Keep your pods in a cool, dry place away from direct sunlight and strong odours. Follow the storage instructions on the packaging.',
                'category' => 'coffee',
                'show_on_home' => false,
                'is_default_open' => false,
                'sort_order' => 4,
            ],
            [
                'question' => 'Can I reuse a coffee pod?',
                'answer' => 'Our pods are designed for single use. Reusing a pod can result in a weaker, less consistent cup.',
                'category' => 'coffee',
                'show_on_home' => false,
                'is_default_open' => false,
                'sort_order' => 5,
            ],
            [
                'question' => 'Are your pods recyclable or compostable?',
                'answer' => 'Please refer to the packaging and product page for the specific pod material and disposal instructions. Recycling and compostability depend on the material and available local facilities.',
                'category' => 'coffee',
                'show_on_home' => false,
                'is_default_open' => false,
                'sort_order' => 6,
            ],
            [
                'question' => 'How long will my order take to arrive?',
                'answer' => "Delivery timelines depend on your location. You'll find the estimated delivery time at checkout or in your order confirmation.",
                'category' => 'orders',
                'show_on_home' => true,
                'is_default_open' => false,
                'sort_order' => 7,
            ],
            [
                'question' => 'Can I track my order?',
                'answer' => "If tracking is available for your shipment, we'll share the tracking details once your order has been dispatched.",
                'category' => 'orders',
                'show_on_home' => false,
                'is_default_open' => false,
                'sort_order' => 8,
            ],
            [
                'question' => 'Can I return or exchange my order?',
                'answer' => 'For food-safety reasons, returns of opened coffee products may be restricted. Please refer to our Returns Policy for eligibility and details on damaged or incorrect orders.',
                'category' => 'orders',
                'show_on_home' => false,
                'is_default_open' => false,
                'sort_order' => 9,
            ],
            [
                'question' => 'Can I subscribe to my favourite coffee pods?',
                'answer' => 'If a subscription option is available, you can choose a delivery frequency that suits your routine and enjoy regular coffee deliveries.',
                'category' => 'subs',
                'show_on_home' => true,
                'is_default_open' => false,
                'sort_order' => 10,
            ],
            [
                'question' => 'Can I skip or pause a delivery?',
                'answer' => 'Yes, subject to the terms of your subscription. Manage your upcoming deliveries through your account before the stated cut-off time.',
                'category' => 'subs',
                'show_on_home' => false,
                'is_default_open' => false,
                'sort_order' => 11,
            ],
        ];

        foreach ($faqs as $f) {
            Faq::query()->updateOrCreate(['question' => $f['question']], $f);
        }
    }

    private function seedCoupons(): void
    {
        Coupon::query()->updateOrCreate(
            ['code' => 'WELCOME10'],
            [
                'discount_percent' => 10,
                'min_order_amount' => 0,
                'description' => '10% welcome discount on your coffee box',
                'is_active' => true,
            ]
        );
    }

    private function seedQuizQuestions(): void
    {
        $questions = [
            [
                'question_key' => 'q1',
                'topic' => 'Brew Style',
                'category_label' => 'Question 1 of 5 • Extraction Ritual',
                'question_text' => 'How do you usually take your coffee?',
                'sort_order' => 1,
                'options_json' => [
                    ['code' => 'A', 'title' => 'Hot & Black', 'subtitle' => 'Espresso, Lungo, or Americano (No milk, pure terroir)', 'scores' => ['torino' => 4, 'nordic' => 0, 'lisboa' => 0, 'sidamo' => 4, 'andes' => 2]],
                    ['code' => 'B', 'title' => 'Hot with Milk', 'subtitle' => 'Creamy Lattes, Cappuccinos, or Flat Whites', 'scores' => ['torino' => 0, 'nordic' => 4, 'lisboa' => 4, 'sidamo' => 0, 'andes' => 2]],
                    ['code' => 'C', 'title' => 'Iced & Black', 'subtitle' => 'Crisp Iced Americano or Espresso over ice', 'scores' => ['torino' => 3, 'nordic' => 0, 'lisboa' => 0, 'sidamo' => 4, 'andes' => 2]],
                    ['code' => 'D', 'title' => 'Iced with Milk', 'subtitle' => 'Chilled Iced Lattes or cold milk brews', 'scores' => ['torino' => 0, 'nordic' => 4, 'lisboa' => 4, 'sidamo' => 0, 'andes' => 2]],
                    ['code' => 'E', 'title' => 'A bit of everything', 'subtitle' => 'Depends on my mood, weather, or time of day', 'scores' => ['torino' => 1, 'nordic' => 1, 'lisboa' => 1, 'sidamo' => 1, 'andes' => 4]],
                ],
            ],
            [
                'question_key' => 'q2',
                'topic' => 'Guilty Pleasure',
                'category_label' => 'Question 2 of 5 • Flavor Palette',
                'question_text' => 'Which of these sounds most like your guilty pleasure?',
                'sort_order' => 2,
                'options_json' => [
                    ['code' => 'A', 'title' => 'Dark chocolate at midnight', 'subtitle' => 'Decadent 85% cocoa, dense & bittersweet', 'scores' => ['torino' => 5, 'nordic' => 1, 'lisboa' => 0, 'sidamo' => 1, 'andes' => 1]],
                    ['code' => 'B', 'title' => 'Caramel popcorn at the movies', 'subtitle' => 'Buttery, golden caramel with sweet warmth', 'scores' => ['torino' => 0, 'nordic' => 4, 'lisboa' => 4, 'sidamo' => 0, 'andes' => 1]],
                    ['code' => 'C', 'title' => 'Fresh berries on a summer afternoon', 'subtitle' => 'Juicy blackberries, tart cherries & vibrant sweetness', 'scores' => ['torino' => 0, 'nordic' => 0, 'lisboa' => 2, 'sidamo' => 5, 'andes' => 0]],
                    ['code' => 'D', 'title' => 'Warm cinnamon rolls on a rainy day', 'subtitle' => 'Spiced bakery crust, brown sugar & comforting warmth', 'scores' => ['torino' => 1, 'nordic' => 3, 'lisboa' => 1, 'sidamo' => 0, 'andes' => 5]],
                ],
            ],
            [
                'question_key' => 'q3',
                'topic' => 'Roast Body',
                'category_label' => 'Question 3 of 5 • Roast Intensity',
                'question_text' => 'How intense do you like your roast?',
                'sort_order' => 3,
                'options_json' => [
                    ['code' => 'A', 'title' => 'Bold & full-bodied', 'subtitle' => 'Give me that commanding, authentic Italian café kick', 'scores' => ['torino' => 3, 'nordic' => 0, 'lisboa' => 0, 'sidamo' => 0, 'andes' => 3]],
                    ['code' => 'B', 'title' => 'Smooth & balanced', 'subtitle' => 'Rich comforting flavor without harsh bitterness', 'scores' => ['torino' => 1, 'nordic' => 3, 'lisboa' => 3, 'sidamo' => 1, 'andes' => 2]],
                    ['code' => 'C', 'title' => 'Juicy, crisp & aromatic', 'subtitle' => 'Nuanced, floral, and complex rather than heavy', 'scores' => ['torino' => 0, 'nordic' => 1, 'lisboa' => 3, 'sidamo' => 3, 'andes' => 1]],
                ],
            ],
            [
                'question_key' => 'q4',
                'topic' => 'Destination',
                'category_label' => 'Question 4 of 5 • Terroir Vibe',
                'question_text' => 'Imagine your dream morning coffee spot. Where are you?',
                'sort_order' => 4,
                'options_json' => [
                    ['code' => 'A', 'title' => 'A classic standing espresso bar in Milan or Turin', 'subtitle' => 'Fast-paced, copper counter, thick crema', 'scores' => ['torino' => 3, 'nordic' => 0, 'lisboa' => 0, 'sidamo' => 0, 'andes' => 0]],
                    ['code' => 'B', 'title' => 'A cozy, sunlit bakery-café in Stockholm', 'subtitle' => 'Fika tradition, warm wood, cardamoms & pastries', 'scores' => ['torino' => 0, 'nordic' => 3, 'lisboa' => 0, 'sidamo' => 0, 'andes' => 0]],
                    ['code' => 'C', 'title' => 'A vibrant terrace overlooking Lisbon’s tiled streets', 'subtitle' => 'Breezy mornings, pastel de nata & sweet sun', 'scores' => ['torino' => 0, 'nordic' => 0, 'lisboa' => 3, 'sidamo' => 0, 'andes' => 0]],
                    ['code' => 'D', 'title' => 'A crisp mountain lodge high in the Colombian Andes', 'subtitle' => 'Clean air, misty ridges, rich earthy roast', 'scores' => ['torino' => 0, 'nordic' => 0, 'lisboa' => 0, 'sidamo' => 0, 'andes' => 3]],
                    ['code' => 'E', 'title' => 'A specialty pour-over bar exploring rare African origins', 'subtitle' => 'Artisanal single origins, floral notes & sensory focus', 'scores' => ['torino' => 0, 'nordic' => 0, 'lisboa' => 0, 'sidamo' => 3, 'andes' => 0]],
                ],
            ],
            [
                'question_key' => 'q5',
                'topic' => 'Coffee Personality',
                'category_label' => 'Question 5 of 5 • Coffee Character',
                'question_text' => 'If your ideal coffee had a personality, what would it be?',
                'sort_order' => 5,
                'options_json' => [
                    ['code' => 'A', 'title' => 'Bold & intense', 'subtitle' => 'Makes an unforgettable, authoritative first impression', 'scores' => ['torino' => 3, 'nordic' => 0, 'lisboa' => 0, 'sidamo' => 1, 'andes' => 2]],
                    ['code' => 'B', 'title' => 'Smooth & comforting', 'subtitle' => 'Warm, approachable, friendly, and easy to love daily', 'scores' => ['torino' => 1, 'nordic' => 3, 'lisboa' => 3, 'sidamo' => 0, 'andes' => 1]],
                    ['code' => 'C', 'title' => 'Intriguing & complex', 'subtitle' => 'Layered with smoky, unexpected depth and character', 'scores' => ['torino' => 1, 'nordic' => 1, 'lisboa' => 1, 'sidamo' => 1, 'andes' => 3]],
                    ['code' => 'D', 'title' => 'Vibrant & expressive', 'subtitle' => 'Bright, lively, playful, and full of surprises', 'scores' => ['torino' => 0, 'nordic' => 0, 'lisboa' => 2, 'sidamo' => 3, 'andes' => 1]],
                ],
            ],
        ];

        foreach ($questions as $q) {
            QuizQuestion::query()->updateOrCreate(['question_key' => $q['question_key']], $q);
        }
    }
}
