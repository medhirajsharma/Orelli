<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Admin-editable SMTP settings used to email website inquiries to the team.
 * The seeder only runs on an empty database, so existing installs get the rows here.
 */
return new class extends Migration
{
    private const KEYS = [
        ['mail_enabled', '0', 'boolean', 'Email Inquiries to the Team', 'Turn on to email every Contact and Corporate inquiry. Inquiries are always saved in Admin > Inquiries too.'],
        ['mail_notify_to', '', 'text', 'Send Inquiries To (comma-separated emails)', 'Who receives the inquiry emails, e.g. info@yourdomain.com, sales@yourdomain.com'],
        ['mail_from_address', '', 'text', 'From Email Address', 'Usually the same as the SMTP username. Many providers reject other addresses.'],
        ['mail_from_name', 'Orelli Coffee', 'text', 'From Name', 'Name shown as the sender.'],
        ['smtp_host', '', 'text', 'SMTP Host', 'e.g. smtp.gmail.com, smtp.hostinger.com, smtp.zoho.in'],
        ['smtp_port', '587', 'number', 'SMTP Port', '587 for TLS, 465 for SSL.'],
        ['smtp_encryption', 'tls', 'text', 'SMTP Encryption', 'tls (port 587) or ssl (port 465).'],
        ['smtp_username', '', 'text', 'SMTP Username', 'Usually the full email address.'],
        ['smtp_password', '', 'text', 'SMTP Password', 'For Gmail / Google Workspace use an App Password, not the normal password.'],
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
                'group' => 'email',
                'label' => $label,
                'description' => $description,
                'sort_order' => 800 + $i,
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
