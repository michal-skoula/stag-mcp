<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_preferences', function (Blueprint $table) {
            /* The STAG login (`userName`) of the role to act as, for accounts
             * holding more than one. Null means pick automatically. */
            $table->string('stag_role')->nullable()->after('city');
            /* Whether that role teaches, kept so tool listing needs no STAG call. */
            $table->boolean('stag_role_teaches')->default(false)->after('stag_role');
            /* "cs" or "en" for the text STAG can translate. Null means Czech. */
            $table->string('language', 2)->nullable()->after('stag_role_teaches');
        });
    }

    public function down(): void
    {
        Schema::table('user_preferences', function (Blueprint $table) {
            $table->dropColumn(['stag_role', 'stag_role_teaches', 'language']);
        });
    }
};
