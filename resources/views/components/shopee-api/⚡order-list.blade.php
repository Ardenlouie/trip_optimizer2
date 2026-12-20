<?php

use Livewire\Component;
use App\Models\ApiCall;
use App\Models\SalesReport;
use App\Models\SalesReportItem;

use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
use Illuminate\Pagination\LengthAwarePaginator;

use App\Http\Traits\SettingTrait;
use Livewire\WithPagination;
use Carbon\Carbon;

new class extends Component
{
    use SettingTrait;
    use WithPagination;
    protected $paginationTheme = 'bootstrap';
    public $code, $baseUrl, $partnerId, $partnerKey, $shopId, $access_token, $refresh_token, $date_from, $date_to, 
    $income_detail_token, $payout_time_from, $payout_time_to, $token_detail, $hoursPending, $data;

    protected $listeners = [
        'getToken' => 'getToken',
        'refreshToken' => 'refreshToken',
        'saveData' => 'saveData',
    ];

    public function mount($access_token) {
        $this->baseUrl = env('SHOPEE_BASE_URL');
        $this->partnerId = env('SHOPEE_PARTNER_ID');
        $this->partnerKey = env('SHOPEE_PARTNER_KEY');
        $this->shopId = env('SHOPEE_SHOP_ID');
        $this->token_detail = ApiCall::where('prefix', 'access_token')->first();
        $this->access_token = $access_token;
        $this->refresh_token = $this->token_detail->refresh_token;
        $this->hoursPending = $this->token_detail->updated_at->diffInHours(now());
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

    public function getToken()
    {
        $path = '/api/v2/auth/token/get';
        $timestamp = time();

        $baseString = "{$this->partnerId}{$path}{$timestamp}";
        $sign = hash_hmac('sha256', $baseString, $this->partnerKey);

        $url = "{$this->baseUrl}{$path}?" . http_build_query([
            'partner_id' => $this->partnerId,
            'timestamp'  => $timestamp,
            'sign'       => $sign,
        ]);

        $response = Http::withoutVerifying()
        ->post($url, [
            'code'       => $this->code,
            'shop_id'    => $this->shopId,
            'partner_id' => $this->partnerId,
        ]);

        $data = $response->json();

        if ($response->failed() || !empty($data['error'])) {

            $errorCode = $data['error'] ?? 'http_error';
            $errorMsg  = $data['message'] ?? $response->body();
            session()->flash('message_error', 'Shopee API Error ['.$errorCode.']:'.$errorMsg);

        } elseif ($response->successful()){

            $token_detail = $this->token_detail;

            $token_detail->update([
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
            ]);

            $this->access_token = $token_detail->access_token ?? '';
            $this->refresh_token = $token_detail->refresh_token ?? '';

            activity('updated')
                ->performedOn($token_detail)
                ->log(':causer.name has get token for ['.$token_detail->prefix.']');

            session()->flash('message_success', 'Shopee API Token Successfully Saved');

            // dd($data);

        }
        
    }

    public function refreshToken()
    {
        $path = '/api/v2/auth/access_token/get';
        $timestamp = time();

        $baseString = "{$this->partnerId}{$path}{$timestamp}";
        $sign = hash_hmac('sha256', $baseString, $this->partnerKey);

        $url = "{$this->baseUrl}{$path}?" . http_build_query([
            'partner_id' => $this->partnerId,
            'timestamp'  => $timestamp,
            'sign'       => $sign,
        ]);


        $response = Http::withoutVerifying()
        ->post($url, [
            'refresh_token' => $this->refresh_token,
            'partner_id'    => 2036808,
            'shop_id'       => 398215424,
        ]);



        $data = $response->json();

        if ($response->failed() || !empty($data['error'])) {

            $errorCode = $data['error'] ?? 'http_error';
            $errorMsg  = $data['message'] ?? $response->body();
            session()->flash('message_error', 'Shopee Refresh Token Error ['.$errorCode.']:'.$errorMsg);

        } elseif ($response->successful()){

            $token_detail = $this->token_detail;

            $token_detail->update([
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
            ]);

            $this->access_token = $token_detail->access_token ?? '';
            $this->refresh_token = $token_detail->refresh_token ?? '';

            activity('updated')
                ->performedOn($token_detail)
                ->log(':causer.name has refresh token for ['.$token_detail->prefix.']');

            $this->resetPage();

            return redirect()->route('shopee.sales_report')->with([
                'message_success' => __('Shopee API Token Successfully Refresh and Saved')
            ]);


        }
        
    }

    

    protected function getApiData()
    {
        if (empty($this->date_from) || empty($this->date_to)) {
            return [];
        }

        $timeFrom = Carbon::parse($this->date_from, 'Asia/Manila')->timestamp;
        $timeTo   = Carbon::parse($this->date_to, 'Asia/Manila')->timestamp;

        $walletPath = '/api/v2/payment/get_wallet_transaction_list';
        $transactions = [];
        $pageNo = 0;
        $pageSize = 100;

        do {
            $timestamp = time();
            $baseString = "{$this->partnerId}{$walletPath}{$timestamp}{$this->access_token}{$this->shopId}";
            $sign = hash_hmac('sha256', $baseString, $this->partnerKey);

            $url = "{$this->baseUrl}{$walletPath}?" . http_build_query([
                'partner_id'       => $this->partnerId,
                'timestamp'        => $timestamp,
                'access_token'     => $this->access_token,
                'shop_id'          => $this->shopId,
                'sign'             => $sign,
                'create_time_from' => $timeFrom,
                'create_time_to'   => $timeTo,
                'page_no'          => $pageNo,
                'page_size'        => $pageSize,
            ]);

            $response = Http::timeout(30)->withoutVerifying()->get($url);
            $data = $response->json();

            if (!$response->successful() || !empty($data['error'])) {
                $errorCode = $data['error'] ?? 'http_' . $response->status();
                $errorMsg  = $data['message'] ?? $response->body();
            }

            $pageItems = data_get($data, 'response.transaction_list', []);
            $transactions = array_merge($transactions, $pageItems);

            $more = (bool) data_get($data, 'response.more', false);
            $pageNo++;
        } while ($more && !empty($pageItems));

        if (empty($transactions)) {
            return [];
        }

        $transactions = collect($transactions)
        ->unique('transaction_id')
        ->values()
        ->all();

        $orderSns = collect($transactions)
            ->map(fn ($tx): string => (string) ($tx['order_sn'] ?? ''))
            ->filter(fn (string $sn): bool => $sn !== '')
            ->values()
            ->all();

        $escrowPath = '/api/v2/payment/get_escrow_detail_batch';
        $escrowCollection = collect();

        foreach (array_chunk($orderSns, 50) as $chunk) {
            $timestamp = time();
            $baseString = "{$this->partnerId}{$escrowPath}{$timestamp}{$this->access_token}{$this->shopId}";
            $sign = hash_hmac('sha256', $baseString, $this->partnerKey);

            $url = "{$this->baseUrl}{$escrowPath}?" . http_build_query([
                'partner_id'   => $this->partnerId,
                'timestamp'    => $timestamp,
                'access_token' => $this->access_token,
                'shop_id'      => $this->shopId,
                'sign'         => $sign,
            ]);

            $response = Http::timeout(30)
                ->retry(2, 500, throw: false)
                ->withoutVerifying()
                ->post($url, [
                    'order_sn_list' => array_values($chunk),
                ]);

            $data = $response->json();

            if (!$response->successful() || !empty($data['error'])) {
                $errorCode = $data['error'] ?? 'http_' . $response->status();
                $errorMsg  = $data['message'] ?? $response->body();
            }

            $escrowCollection = $escrowCollection->merge(data_get($data, 'response', []));
        }

        // dd($transactions);

        // Key escrow records by order_sn for O(1) lookup
        $escrowByOrderSn = $escrowCollection
            ->map(fn ($item) => $item['escrow_detail'] ?? $item)
            ->filter(fn ($item) => !empty($item['order_sn']))
            ->keyBy(fn ($item) => trim((string) $item['order_sn']));

        // 5. Combine wallet transactions with their matching escrow & product items
        return collect($transactions)->map(function ($tx) use ($escrowByOrderSn) {
            $orderSn = $tx['order_sn'] ?? null;
            if (empty($orderSn)) {
                $text = ($tx['description'] ?? '') . ' ' . ($tx['reason'] ?? '');
                // Shopee order_sn format is typically 14–15 alphanumeric characters (e.g. 241218ABCDEF12)
                if (preg_match('/\b([0-9]{6}[A-Z0-9]{8,9})\b/', $text, $matches)) {
                    $orderSn = $matches[1];
                }
            }

            $escrow = $orderSn !== '' ? $escrowByOrderSn->get($orderSn) : null;

            return [
                // Wallet Transaction Fields
                'transaction_id'      => $tx['transaction_id'] ?? null,
                'order_sn'            => $orderSn ?? '',
                'transaction_type'    => $tx['transaction_type'] ?? '',
                'status'              => $tx['status'] ?? '',
                'create_time'         => $tx['create_time'] ?? null,
                'wallet_amount'       => (float) ($tx['amount'] ?? 0),
                'current_balance'     => (float) ($tx['current_balance'] ?? 0),
                'transaction_tab_type'     => $tx['transaction_tab_type'] ?? '',
                'reason'     => $tx['reason'] ?? '',

                // Escrow Financial Breakdown & Products
                'buyer_user_name'     => data_get($escrow, 'buyer_user_name', '-'),
                'final_escrow_amount' => (float) data_get($escrow, 'order_income.escrow_amount', $tx['amount'] ?? 0),
                'buyer_total_amount'  => (float) data_get($escrow, 'order_income.buyer_total_amount', 0),
                'seller_discount'     => (float) data_get($escrow, 'order_income.seller_discount', 0),
                'commission_fee'      => (float) data_get($escrow, 'order_income.commission_fee', 0),
                'service_fee'         => (float) data_get($escrow, 'order_income.service_fee', 0),

                'voucher_from_seller'         => (float) data_get($escrow, 'order_income.voucher_from_seller', 0),
                'buyer_paid_shipping_fee'         => (float) data_get($escrow, 'order_income.buyer_paid_shipping_fee', 0),
                'shopee_shipping_rebate'         => (float) data_get($escrow, 'order_income.shopee_shipping_rebate', 0),
                'actual_shipping_fee'         => (float) data_get($escrow, 'order_income.actual_shipping_fee', 0),
                'final_shipping_fee'         => (float) data_get($escrow, 'order_income.final_shipping_fee', 0),
                'seller_transaction_fee'         => (float) data_get($escrow, 'order_income.seller_transaction_fee', 0),
                'order_ams_commission_fee'         => (float) data_get($escrow, 'order_income.order_ams_commission_fee', 0),
                'withholding_tax'         => (float) data_get($escrow, 'order_income.withholding_tax', 0),
                'ads_escrow_top_up_fee_or_technical_support_fee'         => (float) data_get($escrow, 'order_income.ads_escrow_top_up_fee_or_technical_support_fee', 0),
                'total_adjustment_amount'         => (float) data_get($escrow, 'order_income.order_adjustment.amount', 0),
                'delivery_seller_protection_fee_premium_amount'         => (float) data_get($escrow, 'order_income.delivery_seller_protection_fee_premium_amount', 0),
                'seller_return_refund'         => (float) data_get($escrow, 'order_income.seller_return_refund', 0),
                'seller_lost_compensation'         => (float) data_get($escrow, 'order_income.seller_lost_compensation', 0),
                'items'               => data_get($escrow, 'order_income.items', []),
            ];
        })->all();
    }

    public function getAllWalletTransactions($timeFrom, $timeTo)
    {
        $path = '/api/v2/payment/get_wallet_transaction_list';
        $allTransactions = [];
        $pageNo = 0; // Must start at 0 (0-indexed)
        $pageSize = 100; // Max allowed by Shopee

        do {
            $timestamp = time();
            $baseString = "{$this->partnerId}{$path}{$timestamp}{$this->access_token}{$this->shopId}";
            $sign = hash_hmac('sha256', $baseString, $this->partnerKey);

            $query = [
                'partner_id'   => $this->partnerId,
                'timestamp'    => $timestamp,
                'access_token' => $this->access_token,
                'shop_id'      => $this->shopId,
                'sign'         => $sign,
                'page_no'      => $pageNo,
                'page_size'    => $pageSize,
            ];

            if ($timeFrom !== null && $timeTo !== null) {
                $query['create_time_from'] = $timeFrom;
                $query['create_time_to']   = $timeTo;
            }

            $url = "{$this->baseUrl}{$path}?" . http_build_query($query);

            $response = Http::timeout(30)->withoutVerifying()->get($url);
            $data = $response->json();

            if (!$response->successful() || !empty($data['error'])) {
                $errorCode = $data['error'] ?? 'http_' . $response->status();
                $errorMsg  = $data['message'] ?? $response->body();
            }

            // Merge current page's transactions into the master list
            $transactions = data_get($data, 'response.transaction_list', []);
            $allTransactions = array_merge($allTransactions, $transactions);

            // Shopee returns 'more' => true if another page exists
            $more = (bool) data_get($data, 'response.more', false);
            $pageNo++;

        } while ($more && !empty($transactions));

        return $allTransactions;
    }

    public function getEscrowDetailBatch($orderSns)
    {
        // Clean, deduplicate, and cast all order_sn values to string[]
        $cleanOrderSns = collect($orderSns)
            ->filter()
            ->unique()
            ->map(fn ($sn): string => (string) $sn)
            ->values()
            ->all();

        if (empty($cleanOrderSns)) {
            return [];
        }

        $path = '/api/v2/payment/get_escrow_detail_batch';
        $combinedData = collect();

        // Shopee limits order_sn_list to 50 items per request
        foreach (array_chunk($cleanOrderSns, 50) as $chunk) {
            $timestamp = time();
            $baseString = "{$this->partnerId}{$path}{$timestamp}{$this->access_token}{$this->shopId}";
            $sign = hash_hmac('sha256', $baseString, $this->partnerKey);

            $url = "{$this->baseUrl}{$path}?" . http_build_query([
                'partner_id'   => $this->partnerId,
                'timestamp'    => $timestamp,
                'access_token' => $this->access_token,
                'shop_id'      => $this->shopId,
                'sign'         => $sign,
            ]);

            $response = Http::timeout(30)
                ->retry(2, 500, throw: false)
                ->withoutVerifying()
                ->post($url, [
                    'order_sn_list' => array_values($chunk),
                ]);

            $data = $response->json();

            if (!$response->successful() || !empty($data['error'])) {
                $errorCode = $data['error'] ?? 'http_' . $response->status();
                $errorMsg  = $data['message'] ?? $response->body();
            }

            $batchItems = data_get($data, 'response', []);
            $combinedData = $combinedData->merge($batchItems);
        }

        return $combinedData->all();
    }

    public function updatedDateto()
    {
        

    }

    public function saveData()
    {
        set_time_limit(1200);
        ini_set('memory_limit', '512M');
        
        $control_number = $this->generateControlNumber();
        $user = Auth::user();
        $date_submitted = date('Y-m-d');

        // $collection = collect($this->getApiData());

        $total_amount = 0;


        [$withdrawals, $orders] = collect($this->getApiData())
            ->partition(fn ($tx) => str_starts_with((string) ($tx['transaction_type'] ?? ''), 'WITHDRAWAL_CREATED'));

        $withdrawals = $withdrawals->values();
        $collection = $orders->values();


        $latest_balance = data_get(
            $withdrawals->sortByDesc('create_time')->first(),
            'current_balance',
            0
        );

        $first_balance = data_get(
            $withdrawals->sortBy('create_time')->first(),
            'current_balance',
            0
        );

        $total_amount = $collection->sum('wallet_amount') - $latest_balance + $first_balance;

        $order_count = $collection->count();

        $sales_report = new SalesReport([
            'control_number' => $control_number,
            'user_id' => $user->id,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'date_submitted' => $date_submitted,
            'status' => 'submitted',
            'total_amount' => $total_amount,
            'current_balance' => $latest_balance,
            'total_order' => $order_count,
        ]);
        $sales_report->save();
        
        $excludedSkus = [
            'GWP-0010',
        ];

        foreach ($collection as $order) {
            $items = !empty($order['items']) ? $order['items'] : [[]];
            $date = !empty($order['create_time'])
            ? date('Y-m-d H:i:s', (int) $order['create_time'])
            : null;

            foreach ($items as $index => $item){
                $gross_selling_price = $item['selling_price'] ?? 0;
                $gross_original_price = $item['original_price'] ?? 0;
                $quantity_purchased = $item['quantity_purchased'] ?? 0;

                $selling_price = $quantity_purchased > 0
                ? $gross_selling_price / $quantity_purchased
                : 0;

                $original_price = $quantity_purchased > 0
                ? $gross_original_price / $quantity_purchased
                : 0;

                $buyerPaidShipping   = $order['buyer_paid_shipping_fee'] ?? 0;
                $shopeeShippingRebate = $order['shopee_shipping_rebate'] ?? 0;
                $actualShippingFee   = $order['actual_shipping_fee'] ?? 0;

                $shippingFeeSubtotal = $buyerPaidShipping + $shopeeShippingRebate - $actualShippingFee;

                $sku = trim((string) ($item['item_sku'] ?? ''));

                if ($sku !== '' && in_array($sku, $excludedSkus, true)) {
                    continue;
                }

                $sales_report_items = new SalesReportItem([
                    'sales_report_id' => $sales_report->id,
                    'transaction_id' => $order['transaction_id'] ?? '',
                    'order_id' => $order['order_sn'] ?? '',
                    'item_sku'        => $sku ?? '',
                    'item_name' => $item['item_name'] ?? $order['reason'] ?? '',
                    'quantity_purchased' => $item['quantity_purchased'] ?? 0,
                    'selling_price' => $selling_price ?? 0,
                    'discounted_price' => $item['discounted_price'] ?? 0,
                    'original_price' => $original_price ?? 0,
                    'seller_discount' => $item['seller_discount'] ?? 0,
                    'gross_amount' => $item['original_price']?? 0,
                    'wallet_amount' => $order['wallet_amount'] ?? 0,
                    'discount_from_voucher_seller' => $item['discount_from_voucher_seller'] ?? 0,
                    'voucher_from_seller' => $order['voucher_from_seller'] ?? 0,
                    'final_shipping_fee' => $shippingFeeSubtotal ?? 0,
                    'commission_fee' => $order['commission_fee'] ?? 0,
                    'service_fee' => $order['service_fee'] ?? 0,
                    'seller_transaction_fee' => $order['seller_transaction_fee'] ?? 0,
                    'order_ams_commission_fee' => $order['order_ams_commission_fee'] ?? 0,
                    'withholding_tax' => $order['withholding_tax'] ?? 0,
                    'ads_escrow_top_up_fee_or_technical_support_fee' => $order['ads_escrow_top_up_fee_or_technical_support_fee'] ?? 0,
                    'total_adjustment_amount' => $order['total_adjustment_amount'] ?? 0,
                    'delivery_seller_protection_fee_premium_amount' => $order['delivery_seller_protection_fee_premium_amount'] ?? 0,
                    'seller_return_refund' => $order['seller_return_refund'] ?? 0,
                    'seller_lost_compensation' => $order['seller_lost_compensation'] ?? 0,
                    'escrow_amount' => $order['final_escrow_amount'] ?? 0,
                    'date_created' => $date ?? '',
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

    public function getPayoutInfoProperty()
    {
        $timestamp = time();
        $path = '/api/v2/payment/get_payout_info';
        $baseString = "{$this->partnerId}{$path}{$timestamp}{$this->access_token}{$this->shopId}";
        $sign = hash_hmac('sha256', $baseString, $this->partnerKey);

        $timestampFrom = strtotime($this->payout_time_from . ' 00:00:00');
        $timestampTo = strtotime($this->payout_time_to . ' 00:00:00');

        $url = "{$this->baseUrl}{$path}?" . http_build_query([
            'partner_id'   => $this->partnerId,
            'timestamp'    => $timestamp,
            'access_token' => $this->access_token,
            'shop_id'      => $this->shopId,
            'sign'         => $sign,
            'payout_time_from'         => $timestampFrom,
            'payout_time_to'         => $timestampTo,
            'cursor'         => '',
            'page_size'         => '30',
        ]);

        $response = Http::withoutVerifying()->get($url);

        if ($response->failed() || !empty($data['error'])) {
            $errorCode = $data['error'] ?? 'http_error';
            $errorMsg  = $data['message'] ?? $response->body();
            session()->flash('message_error', 'Shopee API Error ['.$errorCode.']:'.$errorMsg);
        }

        $collection = collect($response->json());


        $perPage = 10;
        $currentPage = $this->getPage();
        $currentItems = $collection->slice(($currentPage - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $currentItems,
            $collection->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );
    }

    public function getOrderListProperty()
    {
        // $collection = $this->getApiData();
        $collection = collect();
        // dd($this->getApiData());
        $perPage = 10;
        $currentPage = $this->getPage();
        $currentItems = $collection->slice(($currentPage - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $currentItems,
            $collection->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );
        
    }

    public function getIncomeInfoProperty()
    {
        $timestamp = time();
        $path = '/api/v2/payment/get_income_detail';
        $baseString = "{$this->partnerId}{$path}{$timestamp}{$this->access_token}{$this->shopId}";
        $sign = hash_hmac('sha256', $baseString, $this->partnerKey);


        $url = "{$this->baseUrl}{$path}?" . http_build_query([
            'partner_id'   => $this->partnerId,
            'timestamp'    => $timestamp,
            'access_token' => $this->access_token,
            'shop_id'      => $this->shopId,
            'sign'         => $sign,
            'date_from'         => $this->date_from,
            'date_to'         => $this->date_to,
            'income_status'         => '1',
            'cursor'         => '',
            'page_size'         => '30',
        ]);

        $response = Http::withoutVerifying()->get($url);

        if ($response->failed() || !empty($data['error'])) {
            $errorCode = $data['error'] ?? 'http_error';
            $errorMsg  = $data['message'] ?? $response->body();
            session()->flash('message_error', 'Shopee API Error ['.$errorCode.']:'.$errorMsg);
        }

        $collection = collect($response->json());
        // dd($collection);


        $perPage = 10;
        $currentPage = $this->getPage();
        $currentItems = $collection->slice(($currentPage - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $currentItems,
            $collection->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );
    }
};
?>

<div>
    <div class="card-body">
        @if(empty($access_token))
            <div class="text-center">
                <a class="btn-get-token btn btn-success btn-lg">
                    <i class="fa fa-key"></i>
                    GET ACCESS TOKEN
                </a>
            </div>
        @elseif($hoursPending > 4)
            <div class="text-center">
                <a class="btn-refresh-token btn btn-success btn-lg">
                    <i class="fa fa-key"></i>
                    REFRESH ACCESS TOKEN
                </a>
            </div>
            <i class="fa fa-spinner fa-spin" wire:loading></i>

        @else
        @endif
        @if($hoursPending < 4)
        <div class="row">
            <!-- <div class="col-6 text-center">
                <div class="form-group">
                    <h3 class="mb-3 text-bold">Payout Info 
                        <i class="fa fa-spinner fa-spin" wire:loading></i>
                    </h3>
                </div>
                
                <div class="form-group">
                    <label class="mb-0">Payout Date From <small class="text-danger font-italic text-bold">(required)</small></label>
                    <input type="date" class="form-control @error('payout_time_from') is-invalid @enderror" name="payout_time_from" wire:model.live="payout_time_from" id="payout_time_from" > 
                </div>
                <div class="form-group">
                    <label class="mb-0">Payout Date To <small class="text-danger font-italic text-bold">(required)</small></label>
                    <input type="date" class="form-control @error('payout_time_to') is-invalid @enderror" name="payout_time_to" wire:model.live="payout_time_to" id="payout_time_to" > 
                </div>
            </div> -->
            <div class="col-4 text-center">
                <div class="form-group">
                    <h3 class="mb-3 text-bold">Order List and Escrow Details
                        <i class="fa fa-spinner fa-spin" wire:loading></i>
                    </h3>
                </div>
        
                <div class="form-group">
                    <label class="mb-0">Date From <small class="text-danger font-italic text-bold">(required)</small></label>
                    <input type="datetime-local"
                        step="1"
                        class="form-control @error('date_from') is-invalid @enderror"
                        name="date_from"
                        wire:model.live="date_from"
                        id="date_from">
                </div>
                <div class="form-group">
                    <label class="mb-0">Date To <small class="text-danger font-italic text-bold">(required)</small></label>
                    <input type="datetime-local"
                        step="1"
                        class="form-control @error('date_to') is-invalid @enderror"
                        name="date_to"
                        wire:model.live="date_to"
                        id="date_to">
                </div>
                <div class="form-group">
                    <a href="#" title="save" class="btn-save btn btn-success"><i class="fa fa-save"></i> Save</a>
                </div>
            </div>
        </div>
        
        @endif
    </div>
    <div class="card-footer text-right">
    </div>
</div>