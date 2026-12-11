@extends('layouts.app')

{{-- Customize layout sections --}}
@section('subtitle', __('API Calls'))
@section('content_header_title', __('API Calls'))
@section('content_header_subtitle', __('API Calls List'))

{{-- Content body: main page content --}}
@section('content_body')
    <div class="card">
        <div class="card-header py-2">
            <div class="row">
                <div class="col-lg-6 align-middle">
                    <strong class="text-lg">API Calls List</strong>
                </div>
                <div class="col-lg-6 text-right">
                    @can('role create')
                        <a href="{{route('api-call.create')}}" class="btn btn-primary btn-xs">
                            <i class="fa fa-file"></i>
                            New API Call
                        </a>
                    @endcan
                </div>
            </div>
        </div>
        <div class="card-body">

            {{ html()->form('GET', route('api-call.index'))->open() }}
                <div class="row mb-1">
                    <div class="col-lg-4">
                        <div class="form-group">
                            {{ html()->label(__('adminlte::utilities.search'), 'search')->class('mb-0') }}
                            {{ html()->input('text', 'search', $search)->placeholder(__('adminlte::utilities.name'))->class(['form-control', 'form-control-sm'])}}
                        </div>
                    </div>
                </div>
            {{ html()->form()->close() }}
            
            <div class="row">
                <div class="col-12 table-responsive">
                    <table class="table table-sm table-striped table-hover mb-0 rounded">
                        <thead class="tex-center bg-dark">
                            <tr class="text-center">
                                <th>Prefix</th>
                                <th>Get Name</th>
                                <th>Access Token</th>
                                <th>Refresh Token</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($api_calls as $api_call)
                                <tr>
                                    <td class="align-middle text-center">
                                        {{$api_call->prefix ?? ''}}
                                    </td>
                                    <td class="align-middle text-center">
                                        {{$api_call->get_name ?? ''}}
                                    </td>
                                    <td class="align-middle text-center">
                                        {{$api_call->access_token ?? ''}}
                                    </td>
                                    <td class="align-middle text-center">
                                        {{$api_call->refresh_token ?? ''}}
                                    </td>
                                    
                                    <td class="align-middle text-right p-0 pr-1">
                                        <a href="{{route('api-call.show', encrypt($api_call->id))}}" class="btn btn-info btn-xs mb-0 ml-0">
                                            <i class="fa fa-list"></i>
                                            {{__('adminlte::utilities.view')}}
                                        </a>
                                        @can('company edit')
                                            <a href="{{route('api-call.edit', encrypt($api_call->id))}}" class="btn btn-success btn-xs mb-0 ml-0">
                                                <i class="fa fa-pen-alt"></i>
                                                {{__('adminlte::utilities.edit')}}
                                            </a>
                                        @endcan
                                        @can('company delete')
                                            <a href="" class="btn btn-danger btn-xs mb-0 ml-0 btn-delete" data-id="{{encrypt($api_call->id)}}">
                                                <i class="fa fa-trash-alt"></i>
                                                {{__('adminlte::utilities.delete')}}
                                            </a>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
        <div class="card-footer">
            {{$api_calls->links()}}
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
        $(function() {
            $('body').on('click', '.btn-delete', function(e) {
                e.preventDefault();
                var id = $(this).data('id');
                Livewire.dispatch('setDeleteModel', {type: 'Truck', model_id: id});
                $('#modal-delete').modal('show');
            });
        });
    </script>
@endpush