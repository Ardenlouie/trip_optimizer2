<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Session;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SalesReportItem extends Model
{
    use HasFactory;
    use SoftDeletes;

    public function getConnectionName()
    {
        return Session::get('db_connection', 'mysql'); // Default to 'mysql' if not set
    }

    protected $fillable = [
        'sales_report_id',
        'order_id',
        'item_sku',
        'item_name',
        'quantity_purchased',
        'discounted_price',
        'original_price',   
        'seller_discount',
        'selling_price',
        'gross_amount',
        'voucher_from_seller',
        'discount_from_voucher_seller',
        'final_shipping_fee',
        'commission_fee',
        'service_fee',
        'seller_transaction_fee',
        'order_ams_commission_fee',
        'ads_escrow_top_up_fee_or_technical_support_fee',
        'total_adjustment_amount',
        'withholding_tax',
        'delivery_seller_protection_fee_premium_amount',
        'seller_return_refund',
        'seller_lost_compensation',
        'escrow_amount',
        'wallet_amount',
        'transaction_id',
        'date_created',
    ];

    public function sales_report() {
        return $this->belongsTo('App\Models\SalesReport', 'sales_report_id', 'id');
    }
}
