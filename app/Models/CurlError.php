<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CurlError extends Model
{
    protected $table = 'curl_errors';

    protected $primaryKey = 'id';

    protected $fillable = [
        'account_id',
        'account_priority',
        'account_email',
        'account_mode',
        'account_type',
        'error_description'
    ];
}
