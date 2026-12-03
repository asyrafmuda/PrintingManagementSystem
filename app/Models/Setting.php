<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Nilai lalai untuk setiap tetapan bisnes.
     *
     * @var array<string, string|null>
     */
    public const DEFAULTS = [
        'business_name' => 'Printing Dari Rumah',
        'business_whatsapp' => '',
        'pickup_location' => 'Lobi kondo (ikut masa yang dipersetujui)',
        'payment_instructions' => 'Bayar melalui DuitNow QR atau online transfer. Hantar resit melalui WhatsApp.',
        'receipt_footer' => 'Terima kasih! Simpan resit ini sebagai bukti bayaran.',
        'slot_minutes' => '15',
        'weekday_start' => '20:00',
        'weekday_end' => '22:00',
        'weekend_start' => '10:00',
        'weekend_end' => '18:00',
        'booking_days_ahead' => '14',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('settings.all'));
        static::deleted(fn () => Cache::forget('settings.all'));
    }

    /**
     * @return array<string, string|null>
     */
    public static function allValues(): array
    {
        $stored = Cache::rememberForever('settings.all', fn (): array => static::query()->pluck('value', 'key')->all());

        return array_merge(self::DEFAULTS, array_filter($stored, fn ($value) => $value !== null));
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::allValues()[$key] ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::set($key, $value === null ? null : (string) $value);
        }
    }
}
