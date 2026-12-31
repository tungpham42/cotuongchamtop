<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('panel_comments', function (Blueprint $table) {
            // Language of the page the thread is on. Existing comments become Vietnamese.
            $table->string('locale', 5)->default('vi')->after('id');
            $table->index(['locale', 'location', 'location_id', 'parent_id', 'id'], 'panel_comments_thread_index');
            $table->dropIndex('panel_comments_location_index');
        });
    }

    public function down(): void
    {
        Schema::table('panel_comments', function (Blueprint $table) {
            $table->index(['location', 'location_id', 'parent_id', 'id'], 'panel_comments_location_index');
            $table->dropIndex('panel_comments_thread_index');
            $table->dropColumn('locale');
        });
    }
};
