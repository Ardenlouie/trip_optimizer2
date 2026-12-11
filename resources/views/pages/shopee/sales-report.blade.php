@extends('layouts.app')

{{-- Customize layout sections --}}
@section('subtitle', __('Shopee API'))

{{-- Content body: main page content --}}
@section('content_header')
<div class="row">
    <div class="col-md-6">
        <h1></h1>
    </div>
</div>
@endsection

{{-- Content body: main page content --}}
@section('content_body')
<div class="card">
    <div class="card-header bg-navy">
        <div class="row">
            <div class="col-lg-1">
            </div>
            <div class="col-lg-10 text-center">
                <strong class="text-lg card-title float-none text-bold">SALES REPORT</strong>
            </div>
            <div class="col-lg-1 text-right">
                <a href="{{ route('shopee.index') }}" class="btn bg-red btn-sm">
                    <i class="fa fa-caret-left"></i>
                    Back
                </a>
            </div>
        </div>
    </div>
    <livewire:shopee-api.order-list />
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
        $('body').on('click', '.btn-get-token', function(e) {
            e.preventDefault();

            Swal.fire({
                title: "Final Confirmation",
                text: "Are you sure you want to get access token?",
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#0ba236",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, get it!",
                cancelButtonText: "No",
                }).then((result) => {
                if (result.isConfirmed) {
                    Livewire.dispatch('getToken');
                }
                });
        });
    });
</script>
<script>
    $(function() {
        $('body').on('click', '.btn-refresh-token', function(e) {
            e.preventDefault();

            Swal.fire({
                title: "Final Confirmation",
                text: "Are you sure you want to refresh the access token?",
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#0ba236",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, get it!",
                cancelButtonText: "No",
                }).then((result) => {
                if (result.isConfirmed) {
                    Livewire.dispatch('refreshToken');
                }
                });
        });
    });
</script>
<script>
    $(function() {
        $('body').on('click', '.btn-save', function(e) {
            e.preventDefault();

            Swal.fire({
                title: "Final Confirmation",
                text: "Are you sure you want to save this Shopee API Data?",
                icon: "question",
                showCancelButton: true,
                confirmButtonColor: "#0ba236",
                cancelButtonColor: "#d33",
                confirmButtonText: "Yes, save it!",
                cancelButtonText: "No",
                }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        allowOutsideClick: false,
                        title: "Saving..",
                    });

                    Swal.showLoading();
                    Livewire.dispatch('saveData');
                }
                });
        });
    });
</script>
@endpush
