@extends('layouts.app')

{{-- Customize layout sections --}}

{{-- Content body: main page content --}}
@section('content_header')
<div class="row">
    <div class="col-md-6">
        <a href="{{route('shopee.index')}}" class="btn bg-red">
            <i class="fa fa-caret-left"></i>
            Back
        </a>
    </div>
</div>
@endsection
@section('content_body')
<div class="card">
    <div class="card-header">
        <h3 class="text-right text-uppercase">
            @if($sales_report->status == 'draft')
                <span class="badge badge-secondary"><b>DRAFT</b></span>
            @elseif($sales_report->status == 'submitted')
                <span class="badge badge-info"><b>Submitted</b></span>
            @else
                <span class="badge bg-dark"><b>Pending</b></span>
            @endif
        </h3>
        <div class="row">
            <div class="col-12">
                <img src="{{asset('/images/shopee-logo.png')}}" alt="company-logo" class="product-img" height="80" width="200">
                <h4 class="float-right">Control No.: <b>{{ $sales_report->control_number ?? ''}}</b></h4>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-6">
                <h4>Date From: <b>{{ date('F d, Y', strtotime($sales_report->date_from ?? '')) }}</b></h4>
                <h4>Date To: <b>{{ date('F d, Y', strtotime($sales_report->date_to ?? '')) }}</b></h4>
                <h4>Shopee Balance: <b>₱{{  number_format($sales_report->current_balance ?? 0.00 , 2) }}</b></h4>

            </div>
            <div class="col-6 text-right">
                @if(!empty($sales_report->date_submitted))
                <h4>Date Submitted: <b>{{ date('F d, Y', strtotime($sales_report->date_submitted ?? '')) }}</b></h4>
                @endif
                <h4>No. of Transactions: <b>{{  number_format($sales_report->total_order ?? 0.00 , 0) }}</b></h4>
                
                <h2>Total Amount: <b>₱{{  number_format($sales_report->total_amount ?? 0.00 , 2) }}</b></h2>
            </div>
        </div>
        <div class="col-md-12 mb-3">
            {{ html()->form('GET', route('shopee.show', $sales_report->id))->open() }}
                <div class="row mb-1">
                    <div class="col-lg-4">
                        <div class="form-group">
                            {{ html()->label(__('adminlte::utilities.search'), 'search')->class('mb-0') }}
                            {{ html()->input('text', 'search', $search)->placeholder(__('adminlte::utilities.name'))->class(['form-control', 'form-control-sm'])}}
                        </div>
                    </div>
                </div>
            {{ html()->form()->close() }}
            <label class="mb-0">Shopee API Data</label>
            <div class="table-responsive p-0">
                <table class="table table-bordered mb-0 rounded">
                    <thead class="text-center bg-navy">
                        <tr class="text-center">
                            <th>Order ID</th>
                            <th>Stock Code</th>
                            <th>Product Name</th>
                            <th>Original Price</th>
                            <th>Deal Price</th>
                            <th>Quantity</th>
                            <th>GROSS AMOUNT</th>
                            <th>Price Discount(from Seller)(PHP)</th>
                            <th>Seller Voucher(PHP)</th>
                            <th>Shipping Fee</th>
                            <th>Commission Fee</th>
                            <th>Service Fee</th>
                            <th>Transaction Fee</th>
                            <th>AMS</th>
                            <th>WHT</th>
                            <th>Ads Sales Top Up Fee</th>
                            <th>Wallet adjustment for order</th>
                            <th>Wallet Adjustment Instant Delivery Seller Incentives for OSN </th>
                            <th>Return/ Refund</th>
                            <th>Refund Compensation</th>
                            <th>Compensation for Non-receipt Order</th>
                            <th>Overpayment</th>
                            <th>PAID AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $items = $order->items;
                                $rowCount = max($items->count(), 1);
                                $firstItem = $items->first();
                            @endphp

                            @foreach ($items as $index => $item)
                                @php
                                    $gross_amount = $item->original_price * $item->quantity_purchased;
                                @endphp
                                <tr>
                                    @if ($index === 0)
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ $order->order_id }}</td>
                                    @endif

                                    <td class="align-middle text-center">
                                        <img src="{{ asset('images/AllProducts/'.$item['item_sku'].'.png') }}" alt="SKU IMAGE" height="60" width="60">
                                        {{ $item->item_sku }}
                                    </td>
                                    <td class="align-middle text-center">{{ $item->item_name }}</td>
                                    <td class="align-middle text-center">{{ $item->original_price }}</td>
                                    <td class="align-middle text-center">{{ $item->selling_price }}</td>
                                    <td class="align-middle text-center">{{ $item->quantity_purchased }}</td>
                                    <td class="align-middle text-center text-bold">{{ $gross_amount }}</td>
                                    <td class="align-middle text-center">{{ $item->seller_discount }}</td>

                                    @if ($index === 0)
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->voucher_from_seller ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->final_shipping_fee ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->commission_fee ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->service_fee ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->seller_transaction_fee ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->order_ams_commission_fee ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->withholding_tax ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->ads_escrow_top_up_fee_or_technical_support_fee ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->total_adjustment_amount ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->delivery_seller_protection_fee_premium_amount ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->seller_return_refund ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">{{ number_format($firstItem->seller_lost_compensation ?? 0, 2) }}</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">0.00</td>
                                        <td class="align-middle text-center" rowspan="{{ $rowCount }}">0.00</td>

                                        <td class="align-middle text-center text-bold" rowspan="{{ $rowCount }}">{{ number_format($firstItem->wallet_amount ?? 0, 2) }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="5">No sales report items found.</td>
                            </tr>
                        @endforelse
                    </tbody>    
                </table>
                {{ $orders->links() }}

            </div>
        </div>
        <div class="row">
            <div class="col-6">
                <a type="button" href="{{ route('shopee.export', $sales_report->id) }}" target="_blank" class="btn bg-success" style="margin-right: 5px;">
                    <i class="fa fa-file-export"></i> Generate Excel File
                </a>
                <a type="button" href="{{ route('shopee.sms', $sales_report->id) }}" target="_blank" class="btn bg-navy" style="margin-right: 5px;">
                    <i class="fa fa-dollar-sign"></i> Convert to SMS Sales Order
                </a>
            </div>
        </div>
    </div>
    <div class="card-footer">
        <div class="col-6">
            
        </div>
    </div>
</div>

@stop

{{-- Push extra CSS --}}

@push('css')
    {{-- Add here extra stylesheets --}}
    {{-- <link rel="stylesheet" href="/css/admin_custom.css"> --}}
@endpush

{{-- Push extra scripts --}}

@push('js')

@endpush
