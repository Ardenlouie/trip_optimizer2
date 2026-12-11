<?php

namespace App\Http\Controllers;

use App\Models\ApiCall;
use Illuminate\Http\Request;
use App\Http\Traits\SettingTrait;

class ApiCallController extends Controller
{
    use SettingTrait;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = trim($request->get('search'));

        $api_calls = ApiCall::orderBy('id', 'ASC')
            ->when(! empty($search), function ($query) use ($search) {
                $query->where('get_name', 'like', '%'.$search.'%');
            })
            ->paginate($this->getDataPerPage())
            ->appends(request()->query());

        return view('pages.api-calls.index')->with([
            'search' => $search,
            'api_calls' => $api_calls,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create() {
        return view('pages.api-calls.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $api_call = new ApiCall([
            'prefix' => $request->prefix,
            'get_name' => $request->get_name,
        ]);
        $api_call->save();

        // logs
        activity('created')
            ->performedOn($api_call)
            ->log(':causer.name has created api call :subject.prefix');

        return redirect()->route('api-call.index')->with([
            'message_success' => __('API Call '.$api_call->prefix.' was created')
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(ApiCall $apiCall)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ApiCall $apiCall)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ApiCall $apiCall)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ApiCall $apiCall)
    {
        //
    }
}
