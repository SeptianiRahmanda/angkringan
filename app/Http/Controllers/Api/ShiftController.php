<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Services\BillingService as B;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function __construct(private B $b) {}

    /** Shift aktif + rekap berjalan, serta 10 shift terakhir yang sudah ditutup. */
    public function show(Request $r) {
        $s = Shift::where('user_id', $r->user()->id)->where('status', 'open')->latest()->first();
        return [
            'shift' => $s, 'summary' => $s ? $this->b->shiftSummary($s) : null,
            'recent' => Shift::where('user_id', $r->user()->id)->where('status', 'closed')->latest('closed_at')->limit(10)->get()
                ->map(fn ($x) => $x->toArray() + ['difference' => (float) $x->actual_cash - (float) $x->end_cash]),
        ];
    }
    public function open(Request $r) {
        $s = $this->b->openShift($r->user(), $r->validate(['start_cash' => 'required|numeric|min:0'])['start_cash']);
        return ['shift' => $s->fresh(), 'summary' => $this->b->shiftSummary($s)];
    }
    public function close(Request $r) {
        $actual = $r->validate(['actual_cash' => 'required|numeric|min:0'])['actual_cash'];
        $s = $this->b->currentShift($r->user());
        $summary = $this->b->shiftSummary($s);
        $result = $this->b->closeShift($s, $actual);
        return ['shift' => $s->fresh(), 'summary' => $summary, 'result' => $result];
    }
}
