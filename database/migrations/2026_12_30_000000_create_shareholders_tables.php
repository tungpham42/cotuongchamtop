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
            $table->unsignedBigInteger('amount'); // VND
            $table->dateTime('paid_at')->nullable(); // date of the latest payment
            $table->timestamps();
            $table->softDeletes(); // keep payout history
        });

        Schema::create('shareholder_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shareholder_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            // Snapshot of where the money went, so later edits don't rewrite history.
            $table->string('bank_name');
            $table->string('bank_bin', 6);
            $table->string('bank_account', 19);
            $table->string('status', 10)->default('pending')->index();
            $table->string('transaction_ref', 100)->nullable();
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('shareholder_notified_at')->nullable();
            $table->dateTime('admin_notified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shareholder_payments');
        Schema::dropIfExists('shareholders');
    }
};
