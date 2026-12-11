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
        Schema::create('sales_report_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sales_report_id')->nullable();
            $table->string('order_id')->nullable();
            $table->string('item_sku')->nullable();
            $table->string('item_name')->nullable();
            $table->decimal('quantity_purchased', 10, 2)->nullable();
            $table->decimal('selling_price', 15, 2)->nullable();
            $table->decimal('discounted_price', 15, 2)->nullable();
            $table->decimal('original_price', 15, 2)->nullable();
            $table->decimal('seller_discount', 15, 2)->nullable();
            $table->decimal('voucher_from_seller', 15, 2)->nullable();
            $table->decimal('final_shipping_fee', 15, 2)->nullable();
            $table->decimal('commission_fee', 15, 2)->nullable();
            $table->decimal('service_fee', 15, 2)->nullable();
            $table->decimal('seller_transaction_fee', 15, 2)->nullable();
            $table->decimal('order_ams_commission_fee', 15, 2)->nullable();
            $table->decimal('withholding_tax', 15, 2)->nullable();
            $table->decimal('ads_escrow_top_up_fee_or_technical_support_fee', 15, 2)->nullable();
            $table->decimal('total_adjustment_amount', 15, 2)->nullable();
            $table->decimal('delivery_seller_protection_fee_premium_amount', 15, 2)->nullable();
            $table->decimal('seller_return_refund_pri', 15, 2)->nullable();
            $table->decimal('seller_lost_compensation', 15, 2)->nullable();
            $table->decimal('escrow_amount', 15, 2)->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_report_items');
    }
};
