<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('epay_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('epay_transaction_id')->nullable()->index();
            $table->string('invoice_id')->index();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('KZT');
            $table->string('status')->index(); // pending, paid, failed, canceled, refunded
            $table->string('terminal_id')->nullable();
            $table->string('card_mask')->nullable();
            $table->string('card_type')->nullable();
            $table->string('approval_code')->nullable();
            $table->string('reference')->nullable();
            $table->string('reason_code')->nullable();
            $table->text('reason')->nullable();
            $table->json('raw_data')->nullable(); // Store full callback data
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('epay_transactions');
    }
};

