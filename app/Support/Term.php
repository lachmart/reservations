<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * A rental term.
 *
 * The customer picks the days of the event: the first and the last, both
 * included. One Saturday party is one day, even when the gear is handed over
 * on Friday and back on Sunday: handover and return are arranged by phone and
 * are neither billed nor blocked. The term is stored as the interval from
 * midnight of the first day to midnight after the last, the end not included,
 * which is what the overlap check in Product expects; for one-day terms that
 * is exactly how the web stored them before, so older reservations keep
 * their days and prices.
 *
 * Dates are Czech wall-clock dates (see LocalTime), counted as calendar days,
 * so a day with a clock change is still one day.
 *
 * Reservations with real times (from the admin, or API/MCP clients that send
 * times) are timed terms: kept as given and billed as before, every started
 * 24 hours.
 */
final class Term
{
    private function __construct(
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
    ) {}

    /** The event days, first and last included ("Y-m-d" or a date). */
    public static function fromDays(string|DateTimeInterface $first, string|DateTimeInterface $last): self
    {
        $first = self::date($first);
        $last = self::date($last);
        if ($last->lessThan($first)) {
            throw new InvalidArgumentException('The last day of the event is before the first.');
        }

        return new self($first, $last->addDay());
    }

    /** fromDays(), or null when either day is missing or not a date. */
    public static function tryFromDays(mixed $first, mixed $last): ?self
    {
        if (! is_string($first) || ! is_string($last) || $first === '' || $last === '') {
            return null;
        }
        try {
            return self::fromDays($first, $last);
        } catch (\Throwable) {
            return null;
        }
    }

    /** A stored or sent interval: start, and the end not included. */
    public static function fromInterval(string|DateTimeInterface $start, string|DateTimeInterface $end): self
    {
        $start = self::moment($start);
        $end = self::moment($end);
        if (! $end->greaterThan($start)) {
            throw new InvalidArgumentException('End date must be after start date.');
        }

        return new self($start, $end);
    }

    /** fromInterval(), or null when the interval is missing or invalid. */
    public static function tryFromInterval(mixed $start, mixed $end): ?self
    {
        if (blank($start) || blank($end)) {
            return null;
        }
        try {
            return self::fromInterval($start, $end);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Whole days, midnight to midnight: a term picked as event days. */
    public function isAllDay(): bool
    {
        return $this->start->format('H:i:s') === '00:00:00' && $this->end->format('H:i:s') === '00:00:00';
    }

    public function firstDay(): CarbonImmutable
    {
        return $this->start->startOfDay();
    }

    /** The last day of the event (for a timed term, the day it ends). */
    public function lastDay(): CarbonImmutable
    {
        return $this->end->format('H:i:s') === '00:00:00'
            ? $this->end->subDay()->startOfDay()
            : $this->end->startOfDay();
    }

    /** Billed days: the event days, or for a timed term every started 24 hours. */
    public function days(): int
    {
        if ($this->isAllDay()) {
            // Calendar dates, not hours: immune to clock changes and time zones.
            return max(1, (int) round((strtotime($this->end->format('Y-m-d').' UTC') - strtotime($this->start->format('Y-m-d').' UTC')) / 86400));
        }

        return max(1, (int) ceil($this->start->diffInMinutes($this->end) / (60 * 24)));
    }

    /** "1 den", "3 dny", "7 dní". */
    public function daysLabel(): string
    {
        return Czech::plural($this->days(), 'den', 'dny', 'dní');
    }

    /**
     * The event days for people: "so 12. 7. 2027", "pá 11. 7. – ne 13. 7. 2027";
     * a timed term with its times, "so 12. 7. 2027 18:00 – ne 13. 7. 2027 2:00".
     */
    public function label(): string
    {
        if (! $this->isAllDay()) {
            return self::dayName($this->start).' '.$this->start->format('j. n. Y G:i')
                .' – '.self::dayName($this->end).' '.$this->end->format('j. n. Y G:i');
        }

        $first = $this->firstDay();
        $last = $this->lastDay();
        if ($first->equalTo($last)) {
            return self::dayName($first).' '.$first->format('j. n. Y');
        }

        $from = $first->year === $last->year ? $first->format('j. n.') : $first->format('j. n. Y');

        return self::dayName($first).' '.$from.' – '.self::dayName($last).' '.$last->format('j. n. Y');
    }

    /** The interval as stored, "Y-m-d H:i:s". */
    public function startString(): string
    {
        return $this->start->format('Y-m-d H:i:s');
    }

    public function endString(): string
    {
        return $this->end->format('Y-m-d H:i:s');
    }

    private static function dayName(CarbonImmutable $d): string
    {
        return ['ne', 'po', 'út', 'st', 'čt', 'pá', 'so'][$d->dayOfWeek];
    }

    private static function date(string|DateTimeInterface $value): CarbonImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->startOfDay();
        }
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw new InvalidArgumentException("Not a date: {$value}");
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $value);
    }

    private static function moment(string|DateTimeInterface $value): CarbonImmutable
    {
        return $value instanceof DateTimeInterface
            ? CarbonImmutable::instance($value)
            : CarbonImmutable::parse($value);
    }
}
