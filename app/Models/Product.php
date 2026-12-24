<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Product extends Model {
    protected $guarded = [];
    protected $casts = ['price'=>'float','cost_price'=>'float','is_available'=>'boolean'];
    public function category(){ return $this->belongsTo(Category::class); }
}
