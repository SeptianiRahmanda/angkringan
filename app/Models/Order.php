<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Order extends Model {
    protected $guarded = [];
    protected $casts = ['subtotal'=>'float','discount'=>'float','tax'=>'float','total_amount'=>'float','voided_at'=>'datetime'];
    public function items(){ return $this->hasMany(OrderItem::class); }
    public function payments(){ return $this->hasMany(Payment::class); }
    public function table(){ return $this->belongsTo(RestoTable::class, 'table_id'); }
}
