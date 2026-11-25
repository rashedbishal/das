<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Brings the client's WhatsApp and Messenger contact details to every
 * environment. Values an admin has already set are kept, except the Messenger
 * URL, which is replaced with the client's page this one time. Like any
 * migration it runs once per database, so later admin edits are never touched.
 */
return new class extends Migration
{
    /** @var array<string, array<string, string>> */
    private const FILL_BLANKS = [
        'whatsapp' => [
            'enabled' => '1',
            'phone' => '01821144599',
            'message' => 'Hello, I\'m interested in your products.',
        ],
        'messenger' => [
            'enabled' => '1',
        ],
    ];

    private const MESSENGER_URL = 'https://m.me/dressy.dressy.18';

    public function up(): void
    {
        foreach (self::FILL_BLANKS as $group => $values) {
            foreach ($values as $key => $value) {
                $current = DB::table('settings')->where('group', $group)->where('key', $key)->value('value');
                $decoded = is_string($current) ? json_decode($current, true) : null;

                if ($decoded === null || $decoded === '') {
                    $this->write($group, $key, $value);
                }
            }
        }

        $this->write('messenger', 'page_url', self::MESSENGER_URL);

        Cache::forget('settings.all');
    }

    /**
     * Nothing to undo: the migration can't tell its own values from ones an
     * admin entered.
     */
    public function down(): void {}

    private function write(string $group, string $key, string $value): void
    {
        $now = now();
        $row = DB::table('settings')->where('group', $group)->where('key', $key);

        if ($row->exists()) {
            $row->update(['value' => json_encode($value), 'updated_at' => $now]);

            return;
        }

        DB::table('settings')->insert([
            'group' => $group,
            'key' => $key,
            'value' => json_encode($value),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
