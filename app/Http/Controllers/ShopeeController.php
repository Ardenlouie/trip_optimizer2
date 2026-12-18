<?php

namespace App\Http\Controllers;

use App\Models\ApiCall;
use App\Models\SalesReport;
use App\Models\SalesReportItem;

use App\Exports\SalesReportExport;
use App\Exports\SalesOrderExport;
use Maatwebsite\Excel\Facades\Excel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

use App\Http\Traits\SettingTrait;
use App\Helpers\FileSavingHelper;
use Auth;

class ShopeeController extends Controller
{
    use SettingTrait;

    public function index(Request $request)
    {
        $search = trim($request->get('search'));

        $sales_reports = SalesReport::orderBy('created_at', 'DESC')
            ->when(! empty($search), function ($query) use ($search) {
                $query->where('control_number ', 'like', '%'.$search.'%');
            })
            ->paginate($this->getDataPerPage())
            ->appends(request()->query());

        return view('pages.shopee.index')->with([
            'search' => $search,
            'sales_reports' => $sales_reports,
        ]);

    }

    private function generateControlNumber() {
        $date_code = date('Y');
        do {
            $control_number = 'SHOPEE-SR-'.$date_code.'-001';

            $sales_report = SalesReport::withTrashed()->orderBy('control_number', 'DESC')->first();

            if(!empty($sales_report->control_number)) {
                $latest_control_number = $sales_report->control_number;
                list(, , $prev_year, $last_number) = explode('-', $latest_control_number);

                $number = ($prev_year == $date_code) ? ((int)$last_number + 1) : 1;

                $formatted_number = str_pad($number, 3, '0', STR_PAD_LEFT);

                $control_number = "SHOPEE-SR-$date_code-$formatted_number";
            }

        } while(SalesReport::withTrashed()->where('control_number', $control_number)->exists());

        return $control_number;
    }

    protected function getApiData($date_from, $date_to)
    {
        $baseUrl = env('SHOPEE_BASE_URL');
        $partnerId = env('SHOPEE_PARTNER_ID');
        $partnerKey = env('SHOPEE_PARTNER_KEY');
        $shopId = env('SHOPEE_SHOP_ID');
        $token_detail = ApiCall::where('prefix', 'access_token')->first();
        $access_token = $token_detail->access_token;
        $refresh_token = $token_detail->refresh_token;

        if (empty($date_from) || empty($date_to)) {
            return collect();
        }

        $allOrderSns = [];
        $cursor = '';

        $timestamp = time();
        $path = '/api/v2/order/get_order_list';
        $path2 = '/api/v2/payment/get_escrow_detail';
        $baseString = "{$partnerId}{$path}{$timestamp}{$access_token}{$shopId}";
        $baseString2 = "{$partnerId}{$path2}{$timestamp}{$access_token}{$shopId}";
        $sign = hash_hmac('sha256', $baseString, $partnerKey);
        $sign2 = hash_hmac('sha256', $baseString2, $partnerKey);

        $time_from = strtotime($date_from . ' 00:00:00');
        $time_to = strtotime($date_to . ' 00:00:00');

        do {
            $url = "{$baseUrl}{$path}?" . http_build_query([
                'partner_id'       => $partnerId,
                'timestamp'        => $timestamp,
                'access_token'     => $access_token,
                'shop_id'          => $shopId,
                'sign'             => $sign,
                'time_range_field' => 'create_time',
                'time_from'        => $time_from,
                'time_to'          => $time_to,
                'cursor'           => $cursor,
                'page_size'        => 100,
            ]);

            $response = Http::withoutVerifying()->get($url);
            $data = $response->json();

            if (!$response->successful() || !empty($data['error'])) {
                $errorCode = $data['error'] ?? 'http_' . $response->status();
                $errorMsg  = $data['message'] ?? $response->body();
                session()->flash('message_error', 'Shopee API Error ['.$errorCode.']:'.$errorMsg);
            }

            // Extract order_sn from this page and merge into $allOrderSns
            $pageOrderSns = data_get($data, 'response.order_list.*.order_sn', []);
            $allOrderSns = array_merge($allOrderSns, $pageOrderSns);

            // Check if more pages exist and update cursor for the next iteration
            $more   = (bool) data_get($data, 'response.more', false);
            $cursor = (string) data_get($data, 'response.next_cursor', '');

        } while ($more && $cursor !== '');

        if ($response->successful()){
            
            $combinedData = collect();

            foreach ($allOrderSns as $orderSn) {
                $timestamp = time();
                $baseString2 = "{$partnerId}{$path2}{$timestamp}{$access_token}{$shopId}";
                $sign2 = hash_hmac('sha256', $baseString2, $partnerKey);

                $url2 = "{$baseUrl}{$path2}?" . http_build_query([
                    'partner_id'                   => $partnerId,
                    'timestamp'                    => $timestamp,
                    'access_token'                 => $access_token,
                    'shop_id'                      => $shopId,
                    'sign'                         => $sign2,
                    'order_sn'                     => $orderSn,
                    'request_order_status_pending' => 'false',
                    'response_optional_fields'     => 'item_list',
                ]);

                $response = Http::withoutVerifying()->get($url2);
                $data = $response->json();

                if ($response->successful() && empty($data['error'])) {
                    // Push the 'response' payload (or full $data) into the collection
                    $combinedData->push($data['response'] ?? $data);
                }
            }
        }

        return collect($combinedData->all());
    }

    public function store(Request $request)
    {
        set_time_limit(600);
        ini_set('memory_limit', '512M');

        $control_number = $this->generateControlNumber();
        $user = Auth::user();
        $date_submitted = date('Y-m-d');
        $date_from = $request->date_from;
        $date_to = $request->date_to;

        $collection = $this->getApiData($date_from, $date_to);

        $total_amount = $collection->sum('order_income.escrow_amount');

        $sales_report = new SalesReport([
            'control_number' => $control_number,
            'user_id' => $user->id,
            'date_from' => $date_from,
            'date_to' => $date_to,
            'date_submitted' => $date_submitted,
            'status' => 'submitted',
            'total_amount' => $total_amount,
        ]);
        $sales_report->save();


        foreach ($collection as $order){
            $items = $order['order_income']['items'] ?? $order['item_list'] ?? [];
            $itemCount = max(count($items), 1);

            foreach ($items as $index => $item){
                $sales_report_items = new SalesReportItem([
                    'sales_report_id' => $sales_report->id,
                    'order_id' => $order['order_sn'] ?? '',
                    'item_sku' => $item['item_sku'] ?? '',
                    'item_name' => $item['item_name'] ?? '',
                    'quantity_purchased' => $item['quantity_purchased'] ?? 0,
                    'selling_price' => $item['selling_price'] ?? 0,
                    'discounted_price' => $item['discounted_price'] ?? 0,
                    'original_price' => $item['original_price'] ?? 0,
                    'seller_discount' => $order['order_income']['seller_discount'] ?? 0,
                    'voucher_from_seller' => $order['order_income']['voucher_from_seller'] ?? 0,
                    'final_shipping_fee' => $order['order_income']['final_shipping_fee'] ?? 0,
                    'commission_fee' => $order['order_income']['commission_fee'] ?? 0,
                    'service_fee' => $order['order_income']['service_fee'] ?? 0,
                    'seller_transaction_fee' => $order['order_income']['seller_transaction_fee'] ?? 0,
                    'order_ams_commission_fee' => $order['order_income']['order_ams_commission_fee'] ?? 0,
                    'withholding_tax' => $order['order_income']['withholding_tax'] ?? 0,
                    'ads_escrow_top_up_fee_or_technical_support_fee' => $order['order_income']['ads_escrow_top_up_fee_or_technical_support_fee'] ?? 0,
                    'total_adjustment_amount' => $order['order_income']['order_adjustment']['amount'] ?? 0,
                    'delivery_seller_protection_fee_premium_amount' => $order['order_income']['delivery_seller_protection_fee_premium_amount'] ?? 0,
                    'seller_return_refund_pri' => $order['order_income']['seller_return_refund_pri'] ?? 0,
                    'seller_lost_compensation' => $order['order_income']['seller_lost_compensation'] ?? 0,
                    'escrow_amount' => $order['order_income']['escrow_amount'] ?? 0,
                ]);
                $sales_report_items->save();
            }

        }

        activity('created')
            ->performedOn($sales_report)
            ->log(':causer.name has created sales_report :subject.name');

        return redirect()->route('shopee.index')->with([
            'message_success' => __('Sales Report '.$control_number.' was created')
        ]);
    }

    public function sales_report()
    {
        $token_detail = ApiCall::where('prefix', 'access_token')->first();
        $access_token = $token_detail->access_token;

        return view('pages.shopee.sales-report')->with([
            'access_token' => $access_token,
        ]);
    }

    public function show($id, Request $request)
    {
        $search = trim($request->get('search'));

        $sales_report = SalesReport::findOrFail($id);
        $user = Auth::user();

        $orders = SalesReportItem::query()
            ->select('order_id')
            ->where('sales_report_id', $sales_report->id)
            ->when($search !== '', function ($query) use ($search) {
                $query->where('order_id', 'like', '%' . $search . '%');
            })
            ->groupBy('order_id')
            ->paginate(10)
            ->withQueryString();


        $itemsByOrder = SalesReportItem::query()
            ->where('sales_report_id', $sales_report->id)
            ->whereIn('order_id', $orders->pluck('order_id'))
            ->get()
            ->groupBy('order_id');
            


        $orders->getCollection()->transform(function ($row) use ($itemsByOrder) {
            $row->items = $itemsByOrder->get($row->order_id, collect());
            return $row;
        });

        $totalEscrow = SalesReportItem::query()
            ->where('sales_report_id', $sales_report->id)
            ->select('order_id', 'escrow_amount')
            ->distinct()
            ->get()
            ->sum('escrow_amount');



        return view('pages.shopee.show')->with([
            'search' => $search,
            'sales_report' => $sales_report,
            'orders' => $orders,
            'itemsByOrder' => $itemsByOrder,
            'totalEscrow' => $totalEscrow,
            'user' => $user,
        ]);
    }

    public function export(Request $request, $id)
    {
        set_time_limit(1200);
        ini_set('memory_limit', '512M');
        $sales_report = SalesReport::findOrFail($id);
        $search = trim((string) $request->input('search', ''));

        $filename = $sales_report->control_number.'.xlsx';

        return Excel::download(new SalesReportExport($sales_report->id, $search), $filename);
    }

    public function sms_so(Request $request, $id)
    {
        set_time_limit(1200);
        ini_set('memory_limit', '512M');
        $sales_report = SalesReport::findOrFail($id);
        $search = trim((string) $request->input('search', ''));

        $filename = 'SMS SO Upload Format-' . $sales_report->control_number . '.xlsx';

        return Excel::download(new SalesOrderExport($sales_report->id, $search), $filename);
    }
}
