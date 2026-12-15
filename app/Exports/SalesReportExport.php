<?php

namespace App\Exports;

use App\Models\SalesReportItem;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SalesReportExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(
        protected int $salesReportId,
    ) {}

    public function collection(): Collection
    {
        $itemsByTransaction = SalesReportItem::where('sales_report_id', $this->salesReportId)
            ->orderBy('order_id')
            ->get()
            ->groupBy(fn ($row) => $row->transaction_id ?: 'row_' . $row->id);

        $rows = collect();

        foreach ($itemsByTransaction as $txId => $items) {
            $firstItem = $items->first();

            foreach ($items as $index => $item) {
                $rows->push([
                    $item->order_id,
                    $item->item_sku ?: '-',
                    $item->item_name ?: '-',
                    $item->original_price ?: '',
                    $item->selling_price ?: '',
                    $item->quantity_purchased ?: '',
                    $item->original_price * $item->quantity_purchased ?: '',
                    $item->seller_discount ?: '',

                    $index === 0 ? (float) ($firstItem->voucher_from_seller ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->final_shipping_fee ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->commission_fee ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->service_fee ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->seller_transaction_fee ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->order_ams_commission_fee ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->withholding_tax ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->ads_escrow_top_up_fee_or_technical_support_fee ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->total_adjustment_amount ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->delivery_seller_protection_fee_premium_amount ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->seller_return_refund ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->seller_lost_compensation ?? 0) : '',

                    0 ?: '',
                    0 ?: '',

                    $index === 0 ? (float) ($firstItem->wallet_amount ?? 0) : '',
                    $index === 0 ? (float) ($firstItem->escrow_amount ?? 0) : '',
                ]);
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Order ID',
            'Parent SKU Reference No.',
            'Product Name',
            'Original Price',
            'Deal Price',
            'Quantity',
            'GROSS AMOUNT',
            'Price Discount(from Seller)(PHP)',
            'Seller Voucher(PHP)',
            'Shipping Fee',
            'Commission Fee',
            'Service Fee',
            'Transaction Fee',
            'AMS',
            'WHT',
            'Ads Sales Top Up Fee',
            'Wallet adjustment for order',
            'Wallet Adjustment Instant Delivery Seller Incentives for OSN ',
            'Return/ Refund',
            'Refund Compensation',
            'Compensation for Non-receipt Order',
            'Overpayment',
            'WALLET AMOUNT',
            'ESCROW AMOUNT',
        ];
    }

    // public function map($item): array
    // {
    //     return [
    //         $item->order_id,
    //         $item->item_sku,
    //         $item->item_name,
    //         $item->quantity_purchased,
    //         $item->seller_discount,
    //         $item->escrow_amount,
    //     ];
    // }
}