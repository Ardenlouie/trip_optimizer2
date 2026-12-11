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

    public function mount() {
        $this->baseUrl = env('SHOPEE_BASE_URL');
        $this->partnerId = env('SHOPEE_PARTNER_ID');
        $this->partnerKey = env('SHOPEE_PARTNER_KEY');
        $this->shopId = env('SHOPEE_SHOP_ID');
        $this->token_detail = ApiCall::where('prefix', 'access_token')->first();
        $this->access_token = $this->token_detail->access_token;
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

        // dd($response);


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

            session()->flash('message_success', 'Shopee API Token Successfully Refresh and Saved');

            $this->resetPage();
            $this->js('window.location.reload()');

        }
        
    }

    

    protected function getApiData()
    {
        if (empty($this->date_from) || empty($this->date_to)) {
            return collect();
        }

        $allOrderSns = [];
        $cursor = '';

        $timestamp = time();
        $path = '/api/v2/order/get_order_list';
        $path2 = '/api/v2/payment/get_escrow_detail';
        $baseString = "{$this->partnerId}{$path}{$timestamp}{$this->access_token}{$this->shopId}";
        $baseString2 = "{$this->partnerId}{$path2}{$timestamp}{$this->access_token}{$this->shopId}";
        $sign = hash_hmac('sha256', $baseString, $this->partnerKey);
        $sign2 = hash_hmac('sha256', $baseString2, $this->partnerKey);

        $time_from = strtotime($this->date_from . ' 00:00:00');
        $time_to = strtotime($this->date_to . ' 00:00:00');

        do {
            $url = "{$this->baseUrl}{$path}?" . http_build_query([
                'partner_id'       => $this->partnerId,
                'timestamp'        => $timestamp,
                'access_token'     => $this->access_token,
                'shop_id'          => $this->shopId,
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
                $baseString2 = "{$this->partnerId}{$path2}{$timestamp}{$this->access_token}{$this->shopId}";
                $sign2 = hash_hmac('sha256', $baseString2, $this->partnerKey);

                $url2 = "{$this->baseUrl}{$path2}?" . http_build_query([
                    'partner_id'                   => $this->partnerId,
                    'timestamp'                    => $timestamp,
                    'access_token'                 => $this->access_token,
                    'shop_id'                      => $this->shopId,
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

    public function updatedDateto()
    {
        

        // $collection = $this->getApiData();




    }

    public function saveData()
    {
        set_time_limit(1200);
        ini_set('memory_limit', '512M');
        
        $control_number = $this->generateControlNumber();
        $user = Auth::user();
        $date_submitted = date('Y-m-d');

        $collection = $this->getApiData();

        $total_amount = $collection->sum('order_income.escrow_amount');

        $sales_report = new SalesReport([
            'control_number' => $control_number,
            'user_id' => $user->id,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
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
        @if(session()->has('message_success'))
            <div class="alert alert-success" role="alert">
                <i class="fa fa-check mr-1"></i> Success!
                <br>
                {{session('message_success')}}
            </div>
        @endif
        @if(session()->has('message_error'))
            <div class="alert alert-danger" role="alert">
                <i class="fa fa-exclamation mr-1"></i> Error!
                <br>
                {{session('message_error')}}
            </div>
        @endif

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
                    <input type="date" class="form-control @error('date_from') is-invalid @enderror" name="date_from" wire:model.live="date_from" id="date_from" > 
                </div>
                <div class="form-group">
                    <label class="mb-0">Date To <small class="text-danger font-italic text-bold">(required)</small></label>
                    <input type="date" class="form-control @error('date_to') is-invalid @enderror" name="date_to" wire:model.live="date_to" id="date_to" > 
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