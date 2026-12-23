<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $guarded = ['id','transaction_no'];
    
    public function sender()
    {
        return $this->belongsTo(User::class,'sender_user_id');
    }
    
    public function receiver()
    {
        return $this->belongsTo(User::class,'receiver_user_id');
    }
    
    public function agent()
    {
        return $this->belongsTo(User::class,'receiver_agent_id');
    }
    
    public function recipient()
    {
        return $this->belongsTo(Recipient::class,'recipient_id');
    }
    
    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class,'bank_account_id');
    }
    
    protected static function booted()
    {
        static::creating(function ($model) {

            $datetime = now()->format('is');
            $random = rand(1000,9999);
        
            $model->transaction_no = 'TX-'.$datetime. $random;
        
        });
    }
}
