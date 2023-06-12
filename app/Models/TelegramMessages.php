<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramMessages extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'telegram_messages';

    protected $primaryKey = 'id';

    protected $fillable = [
        'body',
        'only_dev'
    ];
}
