<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blends', function (Blueprint $table) {
            // Extra pack sizes beyond the base pack (pieces_count / price / mrp):
            // [{pieces: int, price: int, mrp: int|null}]
            $table->json('pack_sizes')->nullable()->after('mrp');
        });
    }

    public function down(): void
    {
        Schema::table('blends', function (Blueprint $table) {
            $table->dropColumn('pack_sizes');
        });
    }
};
