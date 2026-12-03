<?php

namespace App\Models;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Services\StockService;
use App\Support\Money;
use App\Support\Phone;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\URL;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'customer_id',
        'status',
        'source',
        'fulfillment',
        'due_at',
        'subtotal',
        'discount',
        'total',
        'amount_paid',
        'payment_status',
        'payment_method',
        'paid_at',
        'material_cost',
        'machine_cost',
        'attachments',
        'customer_notes',
        'notes',
        'stock_deducted_at',
        'completed_at',
    ];

    protected $attributes = [
        'status' => 'baru',
        'source' => 'whatsapp',
        'fulfillment' => 'ambil',
        'payment_status' => 'belum_bayar',
        'subtotal' => 0,
        'discount' => 0,
        'total' => 0,
        'amount_paid' => 0,
        'material_cost' => 0,
        'machine_cost' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'source' => OrderSource::class,
            'fulfillment' => FulfillmentMethod::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'stock_deducted_at' => 'datetime',
            'completed_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'material_cost' => 'decimal:2',
            'machine_cost' => 'decimal:2',
            'attachments' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (blank($order->code)) {
                $order->code = static::generateCode();
            }
        });

        static::saving(function (Order $order): void {
            $order->payment_status = $order->resolvePaymentStatus();

            if ($order->payment_status === PaymentStatus::Dibayar && $order->paid_at === null) {
                $order->paid_at = now();
            }

            if ($order->status === OrderStatus::Selesai && $order->completed_at === null) {
                $order->completed_at = now();
            }
        });
    }

    public static function generateCode(): string
    {
        $prefix = 'ORD-'.now()->format('ym').'-';

        $last = static::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        do {
            $code = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class);
    }

    public function scopeNotCancelled(Builder $query): Builder
    {
        return $query->where('status', '!=', OrderStatus::Batal->value);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(fn (OrderStatus $status) => $status->value, OrderStatus::open()));
    }

    public function resolvePaymentStatus(): PaymentStatus
    {
        $paid = round((float) $this->amount_paid, 2);
        $total = round((float) $this->total, 2);

        if ($paid <= 0) {
            return $total <= 0 && $this->exists && $this->items()->exists()
                ? PaymentStatus::Dibayar
                : PaymentStatus::BelumBayar;
        }

        return $paid >= $total ? PaymentStatus::Dibayar : PaymentStatus::Separa;
    }

    /**
     * Kira semula jumlah, kos bahan dan simpanan mesin dari item order.
     */
    public function recalculateTotals(): static
    {
        $items = $this->items()->get();

        $subtotal = round((float) $items->sum('line_total'), 2);
        $material = round((float) $items->sum(fn (OrderItem $item) => $item->quantity * (float) $item->material_cost), 2);
        $machine = round((float) $items->sum(fn (OrderItem $item) => $item->quantity * (float) $item->machine_cost), 2);

        $this->subtotal = $subtotal;
        $this->total = max(0, round($subtotal - (float) $this->discount, 2));
        $this->material_cost = $material;
        $this->machine_cost = $machine;
        $this->save();

        return $this;
    }

    /**
     * Tukar status order dan selaraskan stok (tolak bila siap, pulangkan bila batal).
     */
    public function transitionTo(OrderStatus $status): static
    {
        $this->status = $status;
        $this->save();

        return $this->syncStock();
    }

    public function syncStock(): static
    {
        app(StockService::class)->syncForOrder($this);

        return $this;
    }

    public function balanceDue(): float
    {
        return max(0, round((float) $this->total - (float) $this->amount_paid, 2));
    }

    /**
     * Bahagian duit yang dah diterima ikut nisbah bayaran.
     *
     * @return array{received: float, stok: float, mesin: float, untung: float}
     */
    public function fundSplit(): array
    {
        $received = (float) $this->amount_paid;
        $total = (float) $this->total;
        $ratio = $total > 0 ? min(1, $received / $total) : 0;

        $stok = round((float) $this->material_cost * $ratio, 2);
        $mesin = round((float) $this->machine_cost * $ratio, 2);

        return [
            'received' => round($received, 2),
            'stok' => $stok,
            'mesin' => $mesin,
            'untung' => round($received - $stok - $mesin, 2),
        ];
    }

    public function receiptUrl(): string
    {
        return URL::signedRoute('orders.receipt', ['order' => $this->code]);
    }

    public function whatsAppMessage(): string
    {
        $this->loadMissing('items', 'customer');

        $lines = [
            'Salam '.($this->customer?->name ?? '').',',
            '',
            'Order '.$this->code.' ('.$this->status->getLabel().')',
        ];

        foreach ($this->items as $item) {
            $lines[] = '- '.$item->displayName().' x'.$item->quantity.' = '.Money::format($item->line_total);
        }

        $lines[] = '';
        $lines[] = 'Jumlah: '.Money::format($this->total);

        if ($this->balanceDue() > 0) {
            $lines[] = 'Baki perlu bayar: '.Money::format($this->balanceDue());
            $lines[] = Setting::get('payment_instructions') ?? '';
        }

        $lines[] = '';
        $lines[] = 'Resit: '.$this->receiptUrl();
        $lines[] = '';
        $lines[] = Setting::get('business_name') ?? '';

        return trim(implode("\n", $lines));
    }

    public function whatsAppUrl(): ?string
    {
        return Phone::whatsAppLink($this->customer?->phone, $this->whatsAppMessage());
    }
}
