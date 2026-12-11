<table class="table table-striped table-hover mb-0 rounded">
    <thead class="text-center bg-navy">
        <tr class="text-center">
            <th>Control No.</th>
            <th>Date Range</th>
            <th>Created By</th>
            <th>Date Submitted</th>
            <th>Total Amount</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach($sales_reports as $sales_report)
            <tr>
                <td class="align-middle text-center">
                    <img src="{{asset('/images/shopee-logo.png')}}" alt="company-logo" class="product-img" height="50" width="100">
                    <br>
                    <b>{{$sales_report->control_number ?? ''}}</b>
                </td>
                <td class="align-middle text-center">
                    {{ date('M.d.Y', strtotime($sales_report->date_from))  ?? ''}} - {{ date('M.d.Y', strtotime($sales_report->date_to))  ?? ''}} 
                </td>
                <td class="align-middle text-center">
                    {{$sales_report->user->name ?? ''}} 
                </td>
                <td class="align-middle text-center">
                    {{ date('M-d-Y', strtotime($sales_report->date_submitted))  ?? ''}}
                </td>
                <td class="align-middle text-center">
                    <b>₱{{  number_format($sales_report->total_amount ?? 0.00 , 2) }}</b>
                </td>
                <td class="align-middle text-center">
                    @if($sales_report->status == 'draft')
                        <span class="badge badge-secondary"><b>DRAFT</b></span>
                    @elseif($sales_report->status == 'submitted')
                        <span class="badge badge-info"><b>Submitted</b></span>
                    @else
                        <span class="badge bg-dark"><b>Pending</b></span>
                    @endif
                </td>
                
                <td class="align-middle text-right">
                    <!-- <a href="#" title="view" data-id="" class="btn-view btn bg-dark btn-xs mb-0 ml-0">
                        <i class="fa fa-eye"></i> View
                    </a> -->
                    <a href="{{ route('shopee.show', encrypt($sales_report->id)) }}" title="show" class="btn bg-orange btn-xs mb-0 ml-0">
                        <i class="fa fa-file-contract"></i> Show
                    </a>

                </td>
            </tr>
        @endforeach
    </tbody>
</table>
{{ $sales_reports->appends(request()->query())->links() }}


