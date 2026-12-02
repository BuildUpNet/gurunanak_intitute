<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // 3rd gallery level: a sub category (e.g. "2026") can hold events ("Annual Fest").
    // parent_id = null → top level (year / group); set → event inside that sub category.
    // sort_order: 0 = automatic order (event date, newest first); 1, 2, 3 … = fixed position first.
    public function up(): void
    {
        Schema::table('gallery_sub_categories', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable()->after('gallery_category_id');
            $table->integer('sort_order')->default(0)->after('event_date');
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_sub_categories', function (Blueprint $table) {
            $table->dropIndex(['parent_id']);
            $table->dropColumn(['parent_id', 'sort_order']);
        });
    }
};
