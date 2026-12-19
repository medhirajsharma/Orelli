<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admin-editable settings for sending the login OTP on WhatsApp through WbJet.
 */
return new class extends Migration
{
    private const KEYS = [
        ['wa_otp_enabled', '0', 'boolean', 'Send Login OTP on WhatsApp', 'Turn on after the test message below reaches your phone.'],
        ['wbjet_api_token', '', 'text', 'WbJet API Token', 'WbJet > Developer Tools > Access Tokens. Keep it secret.'],
        ['wa_otp_template', 'otp', 'text', 'OTP Template Name', 'Exactly as shown in WbJet > Templates. The template must be Approved.'],
        ['wa_otp_language', 'en', 'text', 'Template Language Code', 'The language of that template: en, en_US, en_GB or hi.'],
        ['wa_otp_copy_button', '1', 'boolean', 'Template Has a "Copy Code" Button', 'Keep on for Authentication templates. Turn off if the template only has text.'],
        ['wa_otp_test_phone', '', 'text', 'Test Mobile Number', '10-digit WhatsApp number that receives the test OTP.'],
    ];

    public function up(): void
    {
        $now = now();
        foreach (self::KEYS as $i => [$key, $value, $type, $label, $description]) {
            if (DB::table('site_settings')->where('key', $key)->exists()) {
                continue;
            }
            DB::table('site_settings')->insert([
                'key' => $key,
                'value' => $value,
                'type' => $type,
                'group' => 'whatsapp_otp',
                'label' => $label,
                'description' => $description,
                'sort_order' => 850 + $i,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('site_settings')->whereIn('key', array_column(self::KEYS, 0))->delete();
    }
};
