<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaticModel extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'static';

    protected $primaryKey = 'id';

    protected $fillable = [
        'key',
        'value'
    ];
}
