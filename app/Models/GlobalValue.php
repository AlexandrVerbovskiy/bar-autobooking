<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GlobalValue extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'global_values';

    protected $primaryKey = 'id';

    protected $fillable = [
        'key',
        'value'
    ];
}
