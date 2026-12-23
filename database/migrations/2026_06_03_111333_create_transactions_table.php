<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_no')->unique()->nullable();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('receiver_user_id')->nullable()->constrained('users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('sender_agent_id')->nullable()->constrained('users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('receiver_agent_id')->nullable()->constrained('users')->onDelete('cascade')->onUpdate('cascade');
            
            $table->foreignId('recipient_id')->nullable();
            $table->foreignId('bank_account_id')->nullable();
        
            $table->enum('type', [
                'wallet_topup',
                'pay_contact',
                'scan_pay',
                'bank_transfer',
                'pay_recipient',
                'manual_transfer',
                'manual_fund_transfer',
                'manual_agent_fund_transfer',
            ])->comment("wallet_topup,pay_contact,scan_pay,bank_transfer,pay_recipient,manual_transfer,manual_fund_transfer,manual_agent_fund_transfer");
        
            $table->enum('status', [
                'pending',
                'processing',
                'success',
                'failed',
                'cancelled',
                'refund'
            ])->default('pending')->nullable()->comment("pending,processing,success,failed,cancelled,refund");

            $table->decimal('send_amount', 15, 2)->default(0)->nullable();
            $table->string('send_currency')->nullable();
            $table->decimal('receive_amount', 15, 2)->nullable();
            $table->string('receive_currency')->nullable();
            $table->decimal('exchange_rate', 18, 8)->nullable();
            $table->decimal('platform_fee', 15, 2)->default(0);
            $table->decimal('stripe_fee', 15, 2)->default(0);
            $table->decimal('net_amount', 15, 2)->default(0);
            $table->decimal('agent_amount', 15, 2)->nullable();
            $table->string('agent_currency')->nullable();
            $table->decimal('agent_exchange_rate', 18, 8)->nullable();
            $table->string('description')->nullable();
            $table->string('stripe_payment_intent_id')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->integer('step')->default(1)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
