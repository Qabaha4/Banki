<?php

namespace App\Services;

use App\Models\AiConnection;
use Carbon\Carbon;
use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Days as the reader's clock has them. The browser reports its time zone in a
 * cookie, and an AI app has the one saved when it was connected. Without
 * either, days are those of the application's time zone.
 */
class ReaderCalendar
{
    public function __construct(private Request $request) {}

    public function timezone(): string
    {
        $timezone = AiConnection::current()->timezone ?? $this->request->cookie('timezone');

        return in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
            ? $timezone
            : config('app.timezone');
    }

    public function now(): Carbon
    {
        return Carbon::now($this->timezone());
    }

    /**
     * The moment the given day (yyyy-mm-dd) begins, or null if it isn't one.
     */
    public function day(mixed $date): ?Carbon
    {
        return is_string($date) && Carbon::hasFormat($date, 'Y-m-d')
            ? Carbon::createFromFormat('!Y-m-d', $date, $this->timezone())
            : null;
    }

    /**
     * Keeps rows from the first day up to and including the last. Either may
     * be left out.
     *
     * @param  string  $storedIn  The time zone the column's values are written in.
     */
    public function between(Builder $query, string $column, mixed $from, mixed $to, string $storedIn): void
    {
        if ($start = $this->day($from)) {
            $query->where($column, '>=', $start->setTimezone($storedIn));
        }

        if ($end = $this->day($to)) {
            $query->where($column, '<', $end->addDay()->setTimezone($storedIn));
        }
    }
}
