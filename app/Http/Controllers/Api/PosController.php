<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\{Category, Order, Product, RestoTable};
use App\Services\BillingService as B;
use Illuminate\Http\Request;

/** API kasir untuk aplikasi mobile; semua logika bisnis memakai BillingService yang sama dengan web. */
class PosController extends Controller
{
    const OPEN = ['unpaid', 'split'];

    public function __construct(private B $b) {}

    /** Detail tagihan + angka siap pakai (sudah dibayar, sisa, item per baris). */
    private function present(Order $o): array {
        $o = $o->fresh(['items.product:id,name,category_id,image', 'payments', 'table']);
        $paid = (float) $o->payments->sum('amount_paid');
        return $o->toArray() + [
            'paid' => $paid,
            'remaining' => max((float) $o->total_amount - $paid, 0),
            'parent_number' => $o->parent_id ? Order::whereKey($o->parent_id)->value('order_number') : null,
        ];
    }
    private function summary(Order $o): array {
        return ['id' => $o->id, 'order_number' => $o->order_number, 'status' => $o->status, 'order_type' => $o->order_type,
            'table_id' => $o->table_id, 'table_number' => $o->table->table_number ?? null,
            'total_amount' => (float) $o->total_amount, 'paid' => (float) ($o->payments_sum_amount_paid ?? 0),
            'items_count' => (int) ($o->items_sum_quantity ?? 0), 'created_at' => $o->created_at];
    }
    private function openOrders() {
        return Order::with('table')->withSum('payments', 'amount_paid')->withSum('items', 'quantity')
            ->whereIn('status', self::OPEN)->where('order_type', 'postpaid')->orderBy('id')->get();
    }

    public function catalog() {
        return [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'products' => Product::where('is_available', true)->orderBy('name')
                ->get(['id', 'category_id', 'name', 'price', 'image', 'stock', 'is_available']),
            'tax_rate' => B::TAX,
        ];
    }

    /** Denah meja: status + tagihan terbuka di tiap meja. */
    public function tables() {
        $open = $this->openOrders()->groupBy('table_id');
        return RestoTable::orderByRaw('LENGTH(table_number), table_number')->get()->map(fn ($t) => [
            'id' => $t->id, 'table_number' => $t->table_number, 'status' => $t->status,
            'orders' => ($open[$t->id] ?? collect())->map(fn ($o) => $this->summary($o))->values(),
        ]);
    }
    public function open() { return $this->openOrders()->map(fn ($o) => $this->summary($o))->values(); }

    public function show(Order $order) { return $this->present($order); }
    public function store(Request $r) {
        $d = $r->validate(['table_id' => 'nullable|exists:tables,id', 'type' => 'required|in:prepaid,postpaid',
            'items' => 'required|array|min:1', 'items.*.id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1', 'items.*.notes' => 'nullable|string|max:191']);
        return $this->present($this->b->placeOrder($r->user(), $d['table_id'] ?? null, $d['type'], $d['items']));
    }
    public function pay(Request $r, Order $order) {
        $d = $r->validate(['method' => 'required|in:cash,card', 'amount' => 'nullable|numeric|min:1']);
        return $this->present($this->b->pay($order, $r->user(), $d['method'], $d['amount'] ?? null));
    }
    public function splitItems(Request $r, Order $order) {
        $d = $r->validate(['items' => 'required|array']);
        $new = $this->b->splitByItems($order, $d['items']);
        return ['order' => $this->present($new), 'source' => $this->present($order)];
    }
    public function splitEqual(Request $r, Order $order) {
        $d = $r->validate(['methods' => 'required|array|min:2|max:20', 'methods.*' => 'in:cash,card']);
        return $this->present($this->b->splitEqual($order, $r->user(), $d['methods']));
    }
    public function merge(Request $r) {
        return $this->present($this->b->merge($r->validate(['ids' => 'required|array|min:2', 'ids.*' => 'integer'])['ids']));
    }
    public function discount(Request $r, Order $order) {
        $d = $r->validate(['type' => 'required|in:percent,nominal', 'value' => 'required|numeric|min:0']);
        return $this->present($this->b->setDiscount($order, $d['type'], $d['value']));
    }
    public function void(Request $r, Order $order) {
        $d = $r->validate(['reason' => 'required|max:200']);
        return $this->present($this->b->void($order, $r->user(), $d['reason']));
    }

    /** Riwayat 60 transaksi terakhir (sama dengan web), bisa difilter status. */
    public function history(Request $r) {
        $isAdmin = $r->user()->role === 'admin';
        return Order::with('table')->withSum('payments', 'amount_paid')->withSum('items', 'quantity')
            ->where('status', '!=', 'merged')
            ->when($r->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest('id')->limit(60)->get()
            ->map(fn ($o) => $this->summary($o) + ['void_reason' => $o->void_reason,
                'can_void' => $o->status !== 'void' && ($o->status !== 'paid' || $isAdmin)]);
    }
}
