<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            if (!Schema::hasColumn('rooms', 'is_hidden_pieces')) {
                $table->boolean('is_hidden_pieces')->default(false)->after('fen');
            }
            // The secret shuffle of a Cờ úp room. Never sent to clients.
            if (!Schema::hasColumn('rooms', 'hidden_deal')) {
                $table->text('hidden_deal')->nullable()->after('is_hidden_pieces');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            foreach (['hidden_deal', 'is_hidden_pieces'] as $column) {
                if (Schema::hasColumn('rooms', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
