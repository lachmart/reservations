<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Support\LocalTime;
use App\Support\Term;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * The term in MCP tools, as on the web: preferably the event days, first_day
 * and last_day (both included, billed per day; one Saturday is one day).
 * Clients that need exact times send an interval instead, start_date and
 * end_date with the end not included, billed per started 24 hours as before.
 * Every answer gives both forms. See App\Support\Term.
 */
final class TermArguments
{
    public static function schema(JsonSchema $schema): array
    {
        return [
            'first_day' => $schema->string()->description('First day of the event, "YYYY-MM-DD" (Czech date). '
                .'Preferred: with last_day the term is the event days, both included, priced per day '
                .'(one Saturday = 1 day, Friday to Sunday = 3 days). Handover and return are arranged '
                .'with the rental company and are neither billed nor blocked.'),
            'last_day' => $schema->string()->description('Last day of the event, "YYYY-MM-DD"; the same as first_day for a one-day event.'),
            'start_date' => $schema->string()->description('Only for exact times, instead of first_day/last_day: '
                .'start of the interval (ISO-8601, Czech time), e.g. "2027-07-06 18:00".'),
            'end_date' => $schema->string()->description('Only for exact times: end of the interval (ISO-8601), '
                .'not included, after start_date. Billed per started 24 hours.'),
        ];
    }

    /** True when the arguments name a term in either form. */
    public static function given(array $arguments): bool
    {
        return array_intersect(['first_day', 'last_day', 'start_date', 'end_date'], array_keys($arguments)) !== [];
    }

    /** The term in the arguments, or an error message for the client. */
    public static function resolve(array $arguments): Term|string
    {
        $first = $arguments['first_day'] ?? null;
        $last = $arguments['last_day'] ?? null;

        if ($first !== null || $last !== null) {
            if (! is_string($first) || ! is_string($last) || $first === '' || $last === '') {
                return 'Give both first_day and last_day ("YYYY-MM-DD"), the same day for a one-day event.';
            }

            return Term::tryFromDays($first, $last)
                ?? 'first_day and last_day must be dates "YYYY-MM-DD", and last_day not before first_day.';
        }

        if (filled($arguments['start_date'] ?? null) && filled($arguments['end_date'] ?? null)) {
            return Term::tryFromInterval((string) $arguments['start_date'], (string) $arguments['end_date'])
                ?? 'start_date and end_date must be dates (ISO-8601) and end_date after start_date.';
        }

        return 'Give the event days as first_day and last_day ("YYYY-MM-DD"), '
            .'or an exact interval as start_date and end_date.';
    }

    /** How a term is reported: the event days, billed days and the stored interval. */
    public static function present(Term $term): array
    {
        return [
            'first_day' => $term->firstDay()->toDateString(),
            'last_day' => $term->lastDay()->toDateString(),
            'days' => $term->days(),
            'term' => $term->label(),
            'start_date' => LocalTime::iso($term->start),
            'end_date' => LocalTime::iso($term->end),
        ];
    }
}
