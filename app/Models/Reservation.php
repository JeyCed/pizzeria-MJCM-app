<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $fillable = ['name', 'phone', 'reserved_for', 'reserved_time', 'party_size', 'notes', 'status'];

    protected function casts(): array
    {
        return [
            'reserved_for' => 'date',
            'party_size' => 'integer',
            'status' => ReservationStatus::class,
        ];
    }

    /**
     * Horarios que se pueden reservar, cada `step` minutos entre `first` y `last` (config/pizzeria.php).
     *
     * @return list<string> ej. ["13:00", "13:30", ...]
     */
    public static function slots(): array
    {
        $cfg = config('pizzeria.reservations');
        $slots = [];

        $time = strtotime('1970-01-01 '.$cfg['first']);
        $last = strtotime('1970-01-01 '.$cfg['last']);
        $step = max(5, (int) $cfg['step']) * 60;

        for (; $time <= $last; $time += $step) {
            $slots[] = date('H:i', $time);
        }

        return $slots;
    }
}
