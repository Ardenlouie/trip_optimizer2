<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Session;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class SalesReport extends Model
{
    use HasFactory;
    use SoftDeletes;

    public function getConnectionName()
    {
        return Session::get('db_connection', 'mysql'); // Default to 'mysql' if not set
    }


    protected $fillable = [
        'control_number',
        'user_id',
        'total_amount',
        'current_balance',
        'total_order',
        'date_from',
        'date_to',
        'date_submitted',
        'status',
    ];

    public function sales_report_item() {
        return $this->hasMany('App\Models\SalesReportItem', 'sales_report_id', 'id');
    }

    public function user() {
        return $this->belongsTo('App\Models\User');
    }



}
