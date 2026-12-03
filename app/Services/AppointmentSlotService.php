<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class AppointmentSlotService
{
    /**
     * Slot masa yang masih kosong untuk tarikh yang dipilih.
     *
     * @return array<string, string> "Y-m-d H:i:s" => "8:00 malam"
     */
    public function availableSlots(CarbonInterface|string $date, ?int $ignoreAppointmentId = null): array
    {
        $day = CarbonImmutable::parse($date)->startOfDay();

        if ($day->lt(CarbonImmutable::today()) || $day->gt(CarbonImmutable::today()->addDays($this->daysAhead()))) {
            return [];
        }

        [$start, $end] = $this->openingHours($day);
        $length = $this->slotMinutes();

        $booked = Appointment::query()
            ->whereDate('scheduled_at', $day->toDateString())
            ->whereIn('status', array_map(fn (AppointmentStatus $status) => $status->value, AppointmentStatus::blocking()))
            ->when($ignoreAppointmentId, fn ($query) => $query->whereKeyNot($ignoreAppointmentId))
            ->get(['scheduled_at', 'duration_minutes']);

        $slots = [];

        for ($slot = $start; $slot->addMinutes($length)->lte($end); $slot = $slot->addMinutes($length)) {
            if ($slot->lte(CarbonImmutable::now())) {
                continue;
            }

            $slotEnd = $slot->addMinutes($length);

            $clash = $booked->contains(function (Appointment $appointment) use ($slot, $slotEnd): bool {
                $bookedStart = CarbonImmutable::parse($appointment->scheduled_at);
                $bookedEnd = $bookedStart->addMinutes($appointment->duration_minutes);

                return $slot->lt($bookedEnd) && $slotEnd->gt($bookedStart);
            });

            if (! $clash) {
                $slots[$slot->format('Y-m-d H:i:s')] = $slot->format('g:i A');
            }
        }

        return $slots;
    }

    public function isAvailable(CarbonInterface|string $dateTime, ?int $ignoreAppointmentId = null): bool
    {
        $slot = CarbonImmutable::parse($dateTime);

        return array_key_exists($slot->format('Y-m-d H:i:s'), $this->availableSlots($slot, $ignoreAppointmentId));
    }

    /**
     * Semak sama ada masa ni bertindih dengan janji temu lain (tanpa kira waktu operasi).
     */
    public function overlaps(CarbonInterface|string $start, int $minutes, ?int $ignoreAppointmentId = null): bool
    {
        $start = CarbonImmutable::parse($start);
        $end = $start->addMinutes(max(1, $minutes));

        return Appointment::query()
            ->whereIn('status', array_map(fn (AppointmentStatus $status) => $status->value, AppointmentStatus::blocking()))
            ->whereBetween('scheduled_at', [$start->subDay(), $end])
            ->when($ignoreAppointmentId, fn ($query) => $query->whereKeyNot($ignoreAppointmentId))
            ->get(['scheduled_at', 'duration_minutes'])
            ->contains(function (Appointment $appointment) use ($start, $end): bool {
                $bookedStart = CarbonImmutable::parse($appointment->scheduled_at);
                $bookedEnd = $bookedStart->addMinutes($appointment->duration_minutes);

                return $start->lt($bookedEnd) && $end->gt($bookedStart);
            });
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function openingHours(CarbonInterface $day): array
    {
        $weekend = $day->isWeekend();

        $start = Setting::get($weekend ? 'weekend_start' : 'weekday_start', $weekend ? '10:00' : '20:00');
        $end = Setting::get($weekend ? 'weekend_end' : 'weekday_end', $weekend ? '18:00' : '22:00');

        $date = CarbonImmutable::parse($day)->startOfDay();

        return [
            $date->setTimeFromTimeString($start),
            $date->setTimeFromTimeString($end),
        ];
    }

    public function slotMinutes(): int
    {
        return max(5, (int) Setting::get('slot_minutes', '15'));
    }

    public function daysAhead(): int
    {
        return max(1, (int) Setting::get('booking_days_ahead', '14'));
    }
}
