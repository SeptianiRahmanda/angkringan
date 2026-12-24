<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{ApiToken, Shift, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $r) {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required', 'device_name' => 'nullable|max:100']);
        $u = User::where('email', $d['email'])->first();
        if (!$u || !Hash::check($d['password'], $u->password))
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        return ['token' => ApiToken::issue($u, $d['device_name'] ?? 'mobile'), 'user' => $this->user($u)];
    }
    public function me(Request $r) { return ['user' => $this->user($r->user())]; }
    public function logout(Request $r) {
        $r->attributes->get('api_token')?->delete();
        return ['ok' => true];
    }
    private function user(User $u): array {
        $shift = Shift::where('user_id', $u->id)->where('status', 'open')->latest()->first();
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'shift' => $shift];
    }
}
