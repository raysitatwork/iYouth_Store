<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoteSeller extends Model
{
    protected $table = 'note_seller';

    protected $fillable = [
        'note_id',
        'seller_id',
    ];
}
