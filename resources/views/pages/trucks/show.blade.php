@extends('layouts.app')

{{-- Customize layout sections --}}
@section('subtitle', __('Trucks'))
@section('content_header_title', __('Trucks'))
@section('content_header_subtitle', __('Truck List'))

{{-- Content body: main page content --}}
@section('content_body')
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <div class="row">
                        <div class="col-lg-6 align-middle">
                            <strong class="text-lg">{{__('Truck Details')}}</strong>
                        </div>
                        <div class="col-lg-6 text-right">
                            <a href="{{route('truck.index')}}" class="btn btn-secondary btn-xs">
                                <i class="fa fa-caret-left"></i>
                                {{__('adminlte::utilities.back')}}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body py-1">
                    <div class="text-center">
                        <img class="img-fluid profile-img"
                                src="{{ asset($truck->picture) }}"
                                alt="Truck profile picture">
                    </div>

                    <ul class="list-group">
                        <li class="list-group-item py-1 border-top-0">
                            <b>{{__('adminlte::utilities.name')}}:</b>
                            <span class="float-right">{{$truck->truck_name ?? '-'}}</span>
                        </li>
                        <li class="list-group-item py-1 border-top-0">
                            <b>{{__('Weight Capacity (TONS)')}}:</b>
                            <span class="float-right">{{$truck->weight_cap ?? '-'}}</span>
                        </li>
                        <li class="list-group-item py-1 border-top-0">
                            <b>{{__('Volume Capacity (CBM)')}}:</b>
                            <span class="float-right">{{$truck->volume_cap ?? '-'}}</span>
                        </li>
                        <li class="list-group-item py-1 border-top-0">
                            <b>{{__('Pallet Capacity (PCS)')}}:</b>
                            <span class="float-right">{{$truck->pallet_cap ?? '-'}}</span>
                        </li>
                        <li class="list-group-item py-1 border-top-0">
                            <b>{{__('Price per Ton (PHP)')}}:</b>
                            <span class="float-right">{{$truck->price ?? '-'}}</span>
                        </li>
                        <li class="list-group-item py-1 border-top-0">
                            <b>{{__('Gasoline')}}:</b>
                            <span class="float-right">{{$truck->gasoline ?? '-'}}</span>
                        </li>
                        <li class="list-group-item py-1 border-top-0">
                            <b>{{__('Status')}}:</b>
                            <span class="float-right">{{$truck->status ?? '-'}}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <!--  -->
        <div class="col-lg-8">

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
    <script>
    </script>
@endpush
