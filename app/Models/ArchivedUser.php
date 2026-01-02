<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ArchivedUser extends Model
{
    use HasFactory;

    protected $fillable = [
        'original_user_id', 'name', 'email', 'total_refunded_amount', 'deleted_at',"total_money"
    ];

    public function originalUser()
    {
        return $this->belongsTo(User::class, 'original_user_id');
    }
}
