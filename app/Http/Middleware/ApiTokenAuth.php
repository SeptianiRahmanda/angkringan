<?php
namespace App\Http\Middleware;
use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Autentikasi API via header "Authorization: Bearer <token>". */
class ApiTokenAuth
{
    public function handle(Request $r, Closure $next) {
        $t = ApiToken::findByPlain($r->bearerToken());
        if (!$t || !$t->user) return response()->json(['message' => 'Sesi berakhir, silakan login ulang.'], 401);
        if (!$t->last_used_at || $t->last_used_at->lt(now()->subMinute())) $t->forceFill(['last_used_at' => now()])->saveQuietly();
        Auth::setUser($t->user);
        $r->setUserResolver(fn () => $t->user);
        $r->attributes->set('api_token', $t);
        return $next($r);
    }
}
