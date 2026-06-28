<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderDriverNotification extends Model
{
    protected $guarded = [];

    public function deliveryMan()
    {
        return $this->belongsTo(DeliveryMan::class, 'delivery_man_id');
    }
}
