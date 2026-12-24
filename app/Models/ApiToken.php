<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiToken extends Model {
    protected $guarded = [];
    protected $casts = ['last_used_at' => 'datetime'];
    public function user(){ return $this->belongsTo(User::class); }

    /** Buat token baru; yang disimpan hanya hash-nya, teks asli dikembalikan sekali ke klien. */
    public static function issue(User $u, ?string $name = null): string {
        $plain = Str::random(60);
        static::create(['user_id' => $u->id, 'name' => $name, 'token' => hash('sha256', $plain)]);
        return $plain;
    }
    public static function findByPlain(?string $plain): ?self {
        return $plain ? static::with('user')->where('token', hash('sha256', $plain))->first() : null;
    }
}
