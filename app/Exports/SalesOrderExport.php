<?php

namespace App\Exports;

use App\Models\SalesReport;
use App\Models\SalesReportItem;
use App\Models\Product;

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
            $skuMap = [
                'DF01011x3'  => 'DF99004',
                'DF01012x3'  => 'DF99005',
                'DF01013x3'  => 'DF99006',
                'DF01011x6'  => 'DF01047',
                'DF01014x6'  => 'DF01050',
                'DF01012x6'  => 'DF01048',
                'DF01010x6'  => 'DF01046',
                'DF01005x2'  => 'DF96001',
                'DF01014x3'  => 'DF99011',
                'DN25002x2'  => 'DN25004',

                'DF20015x6'  => 'DF01040',
                'DF20001x2'  => 'DF20026',
                'DF20001x3'  => 'DF20027',
                'DF20001x6'  => 'DF20028',
                'DF20001x12' => 'DF20029',
                'DF20002x2'  => 'DF20030',
                'DF20002x3'  => 'DF20031',
                'DF20002x6'  => 'DF20032',
                'DF20002x12' => 'DF20033',
                'DF20003x2'  => 'DF20034',
                'DF20003x3'  => 'DF20035',
                'DF20003x6'  => 'DF20036',
                'DF20003x12' => 'DF20037',
                'DF20015x2'  => 'DF20038',
                'DF20015x3'  => 'DF20039',
                'DF20015x12' => 'DF20041',
                'DN19013x2'  => 'DN19019',
                'DN19014x2'  => 'DN19020',
                'DN19015x2'  => 'DN19021',
                'DN19016x2'  => 'DN19022',
                'DN19017x2'  => 'DN19023',
                'DN19018x2'  => 'DN19024',
                'DN25003x2'  => 'DN25003',
                'DN25004x2'  => 'DN25004',
                'KM01004x2'  => 'KM01008',
                'KM01004x3'  => 'KM01009',
                'KM01004x6'  => 'KM01010',
                'KM01005x2'  => 'KM01011',
                'KM01005x3'  => 'KM01012',
                'KM01005x6'  => 'KM01013',
                'KM05002x2'  => 'KM05004',
                'KM09003x2'  => 'KM09007',
                'KM09004x2'  => 'KM09008',
                'KS01035x2'  => 'KS01067',
                'KS01035x3'  => 'KS01068',
                'KS01035x6'  => 'KS01069',
                'KS01036x2'  => 'KS01070',
                'KS01036x3'  => 'KS01071',
                'KS01036x6'  => 'KS01072',
                'KS01028x2'  => 'KS01073',
                'KS01028x3'  => 'KS01074',
                'KS01028x6'  => 'KS01075',
                'KS01029x2'  => 'KS01076',
                'KS01029x3'  => 'KS01077',
                'KS01029x6'  => 'KS01078',
                'KS01052x2'  => 'KS01079',
                'KS01052x3'  => 'KS01080',
                'KS01052x6'  => 'KS01081',
                'KS01055x2'  => 'KS01082',
                'KS01055x3'  => 'KS01083',
                'KS01055x4'  => 'KS01084',
                'KS01054x2'  => 'KS01085',
                'KS01054x3'  => 'KS01086',
                'KS01054x6'  => 'KS01087',
                'KS01053x2'  => 'KS01088',
                'KS01053x3'  => 'KS01089',
                'KS01053x6'  => 'KS01090',
                'KS02008x2'  => 'KS02014',
                'KS96015x2'  => 'KS03014',
                'KS03004x2'  => 'KS03015',
                'KS03009x2'  => 'KS03016',
                'KS04013x2'  => 'KS04024',
                'KS04014x2'  => 'KS04025',
                'KS04017x2'  => 'KS04026',
                'KS04016x2'  => 'KS04027',
                'KS04015x2'  => 'KS04028',
                'KS04009x2'  => 'KS04029',
                'KS04010x2'  => 'KS04030',
                'KS04012x2'  => 'KS04031',
                'KS05002x2'  => 'KS05004',
                'KS09002x2'  => 'KS09011',
                'KS24002x2'  => 'KS24005',
                'KS95001'    => 'KS95001',
                'KS95002'    => 'KS95002',
                'KS95003'    => 'KS95003',
                'KS95004'    => 'KS95004',
                'KS95005'    => 'KS95005',
                'SC19013x2'  => 'SC19019',
                'SC19014x2'  => 'SC19020',
                'SC19015x2'  => 'SC19021',
                'SC19016x2'  => 'SC19022',
                'SC19017x2'  => 'SC19023',
                'SC19018x2'  => 'SC19024',
                'SC19013x3'  => 'SC19025',
                'SC19014x3'  => 'SC19026',
                'SC19015x3'  => 'SC19027',
                'SC19016x3'  => 'SC19028',
                'SC19017x3'  => 'SC19029',
                'SC19018x3'  => 'SC19030',
                'SC19013x6'  => 'SC19031',
            ];

            // Load all Product UOMs once, keyed by SKU
            $productUoms = Product::select('stock_code', 'stock_uom')
                ->get()
                ->mapWithKeys(fn ($p) => [strtoupper(trim((string) $p->stock_code)) => $p->stock_uom]);

            // Inside your map() or foreach loop:
            $rawSku    = trim((string) ($items['item_sku'] ?? ''));
            $mappedSku = $skuMap[$rawSku] ?? $rawSku;

            // Pull UOM strictly from Product (mapped SKU first, then raw SKU, otherwise null)
            $uom = $productUoms[strtoupper($mappedSku)]
                ?? $productUoms[strtoupper($rawSku)]
                ?? 'PCS';

            $rows->push([
                $sales_report->control_number ?: '-',
                $sales_report->date_submitted ?: '-',
                '-',
                $mappedSku ?: '-',
                $items['total_quantity'] ?: '-',
                $uom ?: '-',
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

}
