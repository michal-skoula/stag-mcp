<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Usage telemetry: one row per read of the shared STAG reference cache, to
     * see how often it answers on its own and when it had to serve old data.
     */
    public function up(): void
    {
        Schema::create('cache_lookups', function (Blueprint $table) {
            $table->id();
            $table->string('dataset', 50);
            $table->string('outcome', 8);
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['dataset', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_lookups');
    }
};
