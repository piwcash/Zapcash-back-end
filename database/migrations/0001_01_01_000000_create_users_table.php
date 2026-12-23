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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password');
            $table->string('social_id')->nullable();
            $table->string('social_type')->nullable();
            $table->string('deleted_email')->nullable();
            $table->string('deleted_social_id')->nullable();
            $table->integer('is_verify')->default(0);
            $table->string('otp')->nullable();
            $table->enum('role', ['user', 'agent'])->default('user');
            $table->integer('verification_request')->default(0)->comment("0 Pending, 1 Accepted, 2 Rejected,");
            $table->string('device_type')->nullable();
            $table->string('device_token')->nullable();
            $table->string('country_code')->nullable();
            $table->string('mobile_number')->nullable();
            $table->string('mobile_otp')->nullable();
            $table->timestamp('mobileotp_expire_at')->nullable();
            $table->tinyInteger('is_phone_verified')->default(0);
            $table->string('location')->nullable();
            $table->string('lat')->nullable();
            $table->string('long')->nullable();
            $table->longText('address_line_1')->nullable();
            $table->longText('address_line_2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->enum('account_ownership', ['us', 'caribbean'])->default('us')->nullable();
            $table->string('two_digit_country_code')->nullable();
            $table->string('postal_code')->nullable();
            $table->date('dob')->nullable();
            $table->string('photo')->nullable();
            $table->string('document_type')->nullable();
            $table->string('front_photo')->nullable();
            $table->string('back_photo')->nullable();
            $table->integer('is_biometric')->default(0)->comment("1 yes, 0 no");
            $table->integer('is_bank_details')->default(0)->comment("1 yes, 0 no");
            $table->decimal('wallet_amount', 10, 2)->default(0)->nullable();
            $table->string('currency')->default("USD")->nullable();
            $table->string('scan_pay_code', 100)->nullable()->unique();
            
            $table->string('stripe_account_id')->nullable();
            $table->string('customer_id')->nullable();
            $table->boolean('stripe_charges_enabled')->default(0);
            $table->boolean('stripe_payouts_enabled')->default(0);
            $table->boolean('stripe_details_submitted')->default(0);
            $table->text('stripe_requirements')->nullable();
            
            $table->integer('step')->default(1)->comment("1 signup,2 biometric,3 create profile,4 upload docs,5 add card,6 add bank");
            $table->integer('status')->default(1)->comment("0 Suspend, 1 Active, 2 Deleted,");
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
