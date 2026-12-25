<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Encrypt credential settings that were saved as plain text before
 * Setting::SECRET_KEYS existed.
 */
return new class extends Migration
{
    private const SECRET_KEYS = [
        'stripe_secret_key',
        'stripe_webhook_secret',
        'paypal_secret',
        'sslcommerz_store_password',
        'smtp_password',
    ];

    public function up(): void
    {
        DB::table('settings')
            ->whereIn('key', self::SECRET_KEYS)
            ->whereNotNull('value')
            ->where('type', '!=', 'encrypted')
            ->orderBy('id')
            ->each(function (object $row): void {
                DB::table('settings')->where('id', $row->id)->update([
                    'value' => Crypt::encryptString($row->value),
                    'type' => 'encrypted',
                ]);
            });
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('key', self::SECRET_KEYS)
            ->where('type', 'encrypted')
            ->orderBy('id')
            ->each(function (object $row): void {
                try {
                    $plain = Crypt::decryptString($row->value);
                } catch (DecryptException) {
                    return;
                }

                DB::table('settings')->where('id', $row->id)->update([
                    'value' => $plain,
                    'type' => 'string',
                ]);
            });
    }
};
