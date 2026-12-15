<?php

namespace App\Exports;

use App\Models\SalesReport;
use App\Models\SalesReportItem;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SalesOrderExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    public function __construct(
        protected int $salesReportId,
    ) {}

    public function collection(): Collection
    {
        $sales_report = SalesReport::where('id', $this->salesReportId)->first();
        $consolidatedItems = SalesReportItem::where('sales_report_id', $this->salesReportId)
            ->get()
            ->groupBy('order_id')
            ->flatMap(function ($orderRows, $orderId) {
                return $orderRows
                    ->groupBy(fn ($item) => $item->item_sku ?: $item->item_name)
                    ->map(function ($skuRows) use ($orderId) {
                        $first = $skuRows->first();

                        return [
                            'order_id'  => $orderId,
                            'item_sku'  => $first->item_sku ?: '-',
                            'original_price'  => $first->original_price ?: '-',
                            'quantity'  => $skuRows->sum('quantity_purchased'),
                        ];
                    })
                    ->values();
            })
            ->groupBy(fn ($row) => $row['item_sku'] !== '-' ? $row['item_sku'] : '')
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'item_sku'       => $first['item_sku'],
                    'total_quantity' => $group->sum('quantity'),
                    'value' => $first['original_price'] * $group->sum('quantity'),
                ];
            })
            ->sortByDesc('total_quantity')
            ->values();

        $rows = collect();

        foreach ($consolidatedItems as $orderId => $items) {
            $rows->push([
                $sales_report->control_number ?: '-',
                $sales_report->date_submitted ?: '-',
                '-',
                $items['item_sku'] ?: '-',
                $items['total_quantity'] ?: '-',
                'PCS',
                $items['value'] ?: '-',
                '-',
                '-',

            ]);
            
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'P.O NUMBER',
            'SHIP DATE',
            'SHIP TO ADDRESS',
            'SKU CODE',
            'QUANTITY',
            'UOM',
            'VALUE',
            'PAF NUMBER',
            'SHIPPING INSTRUCTION',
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
