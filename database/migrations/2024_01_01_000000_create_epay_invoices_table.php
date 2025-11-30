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
        Schema::create('epay_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('epay_id')->nullable()->index();
            $table->string('shop_id')->nullable();
            $table->string('invoice_id')->unique()->index();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3)->default('KZT');
            $table->string('status')->default('ACTIVE')->index();
            $table->text('invoice_url')->nullable();
            $table->string('terminal_id')->nullable();
            $table->text('description')->nullable();
            $table->string('account_id')->nullable();
            $table->string('recipient_contact')->nullable();
            $table->string('recipient_contact_sms')->nullable();
            $table->timestamp('expire_date')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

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
        Schema::dropIfExists('epay_invoices');
    }
};

