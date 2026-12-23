<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recipient extends Model
{
    protected $guarded = ['id'];
    
    protected $casts = [
        'account_number' => 'encrypted',
        'routing_number' => 'encrypted',
    ];
}
