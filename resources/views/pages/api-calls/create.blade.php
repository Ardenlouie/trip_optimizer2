@extends('layouts.app')

{{-- Customize layout sections --}}
@section('subtitle', __('New API Call'))
@section('content_header_title', __('API Calls'))
@section('content_header_subtitle', __('New API Call'))


{{-- Content body: main page content --}}
@section('content_body')
    {{ html()->form('POST', route('api-call.store'))->open() }}

        <div class="card">
            <div class="card-header py-2">
                <div class="row">
                    <div class="col-lg-6 align-middle">
                        <strong class="text-lg">{{__('New API Call')}}</strong>
                    </div>
                    <div class="col-lg-6 text-right">
                        <a href="{{route('api-call.index')}}" class="btn btn-secondary btn-xs">
                            <i class="fa fa-caret-left"></i>
                            {{__('adminlte::utilities.back')}}
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-lg-4">
                        <div class="form-group">
                            {{ html()->label(__('Prefix'), 'prefix')->class(['mb-0']) }} <small class="text-danger font-italic text-bold">(required)</small>
                            {{ 
                                html()->text('prefix', '')
                                ->class(['form-control', 'form-control', 'is-invalid' => $errors->has('prefix')])
                                ->placeholder(__('Prefix'))
                            }}
                            <small class="text-danger">{{$errors->first('prefix')}}</small>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-group">
                            {{ html()->label(__('Get Name'), 'get_name')->class(['mb-0']) }} <small class="text-danger font-italic text-bold">(required)</small>
                            {{ 
                                html()->text('get_name', '')
                                ->class(['form-control', 'form-control', 'is-invalid' => $errors->has('get_name')])
                                ->placeholder(__('Get Name'))
                            }}
                            <small class="text-danger">{{$errors->first('get_name')}}</small>
                        </div>
                    </div>

                </div>

            </div>
            <div class="card-footer text-right">
                {{ html()->submit('<i class="fa fa-save"></i> '.__('Save API Call'))->class(['btn', 'btn-primary', 'btn-sm']) }}
            </div>
        </div>

    {{ html()->form()->close() }}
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
        });
    </script>
@endpush