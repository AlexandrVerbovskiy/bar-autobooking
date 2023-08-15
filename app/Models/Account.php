<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'accounts';

    protected $primaryKey = 'id';

    protected $fillable = [
        'email',
        'password',
        'date',
        'appointment_time',
        'priority',
        'city',
        'schedule_type',
        'link',
        'cookie',
        'prev_triggered_date',
        'time_available_date_changed_checking',
        'deactivated_on_site'
    ];

    public function checkResetRequestCount()
    {
        return $this->whereRaw("DATE_ADD(time_prev_reset_request_count, INTERVAL 1 HOUR) < NOW()");
    }
}
