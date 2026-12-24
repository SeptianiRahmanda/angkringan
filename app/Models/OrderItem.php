<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OrderItem extends Model {
    protected $guarded = [];
    protected $casts = ['price'=>'float','cost_price'=>'float'];
    protected $hidden = ['cost_price']; // HPP tidak perlu terlihat di layar kasir
    public function product(){ return $this->belongsTo(Product::class); }
    public function order(){ return $this->belongsTo(Order::class); }
}
