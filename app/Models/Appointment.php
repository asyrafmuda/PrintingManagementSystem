<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\FulfillmentMethod;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Support\Phone;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    protected $fillable = [
        'customer_id',
        'service_id',
        'order_id',
        'name',
        'phone',
        'scheduled_at',
        'duration_minutes',
        'status',
        'notes',
    ];

    protected $attributes = [
        'status' => 'dijadual',
        'duration_minutes' => 15,
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'duration_minutes' => 'integer',
            'status' => AppointmentStatus::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('scheduled_at', '>=', now()->startOfDay())
            ->where('status', AppointmentStatus::Dijadual->value)
            ->orderBy('scheduled_at');
    }

    public function endsAt(): CarbonInterface
    {
        return $this->scheduled_at->copy()->addMinutes($this->duration_minutes);
    }

    public function whatsAppReminderUrl(): ?string
    {
        $this->loadMissing('service');

        $lines = array_filter([
            'Salam '.$this->name.',',
            '',
            'Peringatan janji temu'.($this->service ? ' ('.$this->service->name.')' : '').':',
            $this->scheduled_at->translatedFormat('l, j F Y').', '.$this->scheduled_at->format('g:i A'),
            Setting::get('pickup_location') ? 'Lokasi: '.Setting::get('pickup_location') : null,
            '',
            'Terima kasih. '.Setting::get('business_name'),
        ], fn ($line) => $line !== null);

        return Phone::whatsAppLink($this->phone ?: $this->customer?->phone, implode("\n", $lines));
    }

    /**
     * Tukar janji temu kepada order (cipta pelanggan kalau belum ada).
     */
    public function createOrder(): Order
    {
        if ($this->order) {
            return $this->order;
        }

        return DB::transaction(function (): Order {
            $customer = $this->customer
                ?? ($this->phone ? Customer::query()->where('phone', $this->phone)->first() : null)
                ?? Customer::query()->create(['name' => $this->name, 'phone' => $this->phone]);

            $order = Order::query()->create([
                'customer_id' => $customer->id,
                'status' => OrderStatus::Diproses,
                'source' => OrderSource::WalkIn,
                'fulfillment' => FulfillmentMethod::Ambil,
                'notes' => 'Dari janji temu '.$this->scheduled_at->format('j/n/Y g:i A'),
            ]);

            if ($this->service) {
                $order->items()->create([
                    'service_id' => $this->service->id,
                    'quantity' => 1,
                    'unit_price' => $this->service->priceFor(1),
                ]);
            }

            $this->forceFill([
                'customer_id' => $customer->id,
                'order_id' => $order->id,
            ])->save();

            return $order->refresh();
        });
    }
}
