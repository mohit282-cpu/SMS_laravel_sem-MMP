<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateBrandingToManmohanMemorialPolytechnic extends Migration
{
    /**
     * Update live institutional branding settings to Manmohan Memorial Polytechnic.
     */
    public function up()
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $updates = [
            'system_name' => 'Manmohan Memorial Polytechnic',
            'system_title' => 'Manmohan Memorial Polytechnic',
        ];

        foreach ($updates as $type => $description) {
            DB::table('settings')->updateOrInsert(
                ['type' => $type],
                ['description' => $description]
            );
        }

        if (class_exists(\App\Services\CacheService::class)) {
            app(\App\Services\CacheService::class)->forgetSettings();
        }
    }

    /**
     * Reverse is intentionally a no-op to avoid reverting production branding.
     */
    public function down()
    {
        //
    }
}
