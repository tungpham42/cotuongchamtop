<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shareholders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('bank_name');
            $table->string('bank_bin', 6);
            $table->string('bank_account', 19);
            $table->string('email');
            $table->timestamps();
            $table->softDeletes(); // keep payout history
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shareholders');
    }
};
