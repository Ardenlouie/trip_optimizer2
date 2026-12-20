<?php

namespace App\Exports;

use App\Models\SalesReport;
use App\Models\SalesReportItem;
use Illuminate\Support\Collection;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithMapping;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;

class SalesReportExport implements FromCollection, ShouldAutoSize, WithStyles, WithEvents
{
    public function __construct(
        protected int $salesReportId,
    ) {}

   

    public function collection(): Collection
    {
        $sales_report = SalesReport::where('id', $this->salesReportId)->first();

        $details = [
            'Date From: ' . $sales_report->date_from,
            'Date to: ' . $sales_report->date_to,
        ];

        $amount = [
            'Shopee Balance: ' . $sales_report->current_balance,
            'Total Amount: ' . $sales_report->total_amount,
            'No. of Transactions: ' . $sales_report->total_order,
        ];
        
        $header = [
            'Order ID',
            'Transaction Date',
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

        $data = [];

  
        $itemsByTransaction = SalesReportItem::where('sales_report_id', $this->salesReportId)
            ->orderBy('order_id')
            ->get()
            ->groupBy(fn ($row) => $row->transaction_id ?: 'row_' . $row->id);
    

        foreach ($itemsByTransaction as $txId => $items) {
            $firstItem = $items->first();

            foreach ($items as $index => $item) {
                $data[] = [
                    $item->order_id,
                    $item->date_created ?: '-',
                    $item->item_sku ?: '-',
                    $item->item_name ?: '-',
                    $item->original_price ?: '',
                    $item->selling_price ?: '',
                    $item->quantity_purchased ?: '',
                    $item->gross_amount ?: '',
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
                ];
            }
        }


        return new Collection([
            ['BEVI SHOPEE API SALES REPORT'],
            $details,
            $amount,
            $header,
            $data
        ]);
    }


    public function styles(Worksheet $sheet): array
    {
        return [
            // Title
            1 => [
                'font' => ['bold' => true, 'size' => 15],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'color' => ['argb' => 'E7FDEC']
                ]
            ],
            // header
            4 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'color' => ['argb' => 'ddfffd']
                ]
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->getColumnDimension('P')->setWidth(15);

                $rowCount = SalesReportItem::where('sales_report_id', $this->salesReportId)
                    ->orderBy('order_id')
                    ->get()->count();

                for ($i = 4; $i <= $rowCount + 3; $i++) {
                    $sheet->getRowDimension($i)->setRowHeight(60);
                }
            },
        ];
    }

}