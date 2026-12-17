<?php

namespace Tests\Unit;

use App\Support\Term;
use InvalidArgumentException;
use Tests\TestCase;

/** Event days in, a stored interval out; billed days are the event days. */
class TermTest extends TestCase
{
    public function test_one_saturday_is_one_day_and_ends_at_midnight_after_it(): void
    {
        $term = Term::fromDays('2027-07-10', '2027-07-10');

        $this->assertSame(1, $term->days());
        $this->assertSame('2027-07-10 00:00:00', $term->startString());
        $this->assertSame('2027-07-11 00:00:00', $term->endString());
        $this->assertSame('2027-07-10', $term->lastDay()->format('Y-m-d'));
        $this->assertSame('so 10. 7. 2027', $term->label());
        $this->assertSame('1 den', $term->daysLabel());
    }

    public function test_saturday_to_sunday_is_two_days_and_friday_to_sunday_three(): void
    {
        $this->assertSame(2, Term::fromDays('2027-07-10', '2027-07-11')->days());

        $weekend = Term::fromDays('2027-07-09', '2027-07-11');
        $this->assertSame(3, $weekend->days());
        $this->assertSame('3 dny', $weekend->daysLabel());
        $this->assertSame('pá 9. 7. – ne 11. 7. 2027', $weekend->label());
        $this->assertSame('7 dní', Term::fromDays('2027-07-10', '2027-07-16')->daysLabel());
    }

    public function test_a_sunday_with_a_clock_change_is_one_day(): void
    {
        // Clocks go back on 31 Oct 2027 and forward on 28 Mar 2027 in Prague.
        $this->assertSame(1, Term::fromDays('2027-10-31', '2027-10-31')->days());
        $this->assertSame(1, Term::fromDays('2027-03-28', '2027-03-28')->days());
        $this->assertSame(3, Term::fromDays('2027-10-30', '2027-11-01')->days());
    }

    public function test_across_the_new_year(): void
    {
        $term = Term::fromDays('2027-12-31', '2028-01-01');

        $this->assertSame(2, $term->days());
        $this->assertSame('2028-01-02 00:00:00', $term->endString());
        $this->assertSame('pá 31. 12. 2027 – so 1. 1. 2028', $term->label());
    }

    public function test_the_last_day_before_the_first_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Term::fromDays('2027-07-11', '2027-07-10');
    }

    public function test_invalid_days_give_no_term(): void
    {
        $this->assertNull(Term::tryFromDays('2027-02-30', '2027-03-01'));
        $this->assertNull(Term::tryFromDays('2027-07-11', '2027-07-10'));
        $this->assertNull(Term::tryFromDays(null, '2027-07-10'));
        $this->assertNull(Term::tryFromDays('10.7.2027', '2027-07-10'));
    }

    public function test_a_stored_one_day_interval_reads_back_as_that_day(): void
    {
        // How the web stored a one-day rental before: day, and the next day.
        $term = Term::fromInterval('2027-07-10 00:00:00', '2027-07-11 00:00:00');

        $this->assertTrue($term->isAllDay());
        $this->assertSame(1, $term->days());
        $this->assertSame('so 10. 7. 2027', $term->label());
    }

    public function test_timed_terms_keep_the_24_hour_rule(): void
    {
        // An API client's "one-day event", and an evening party past midnight.
        $this->assertSame(1, Term::fromInterval('2027-07-06 10:00', '2027-07-07 10:00')->days());
        $party = Term::fromInterval('2027-07-10 18:00', '2027-07-11 02:00');
        $this->assertFalse($party->isAllDay());
        $this->assertSame(1, $party->days());
        $this->assertSame(2, Term::fromInterval('2027-07-06 10:00', '2027-07-07 11:00')->days());
        $this->assertSame('so 10. 7. 2027 18:00 – ne 11. 7. 2027 2:00', $party->label());
    }

    public function test_an_interval_must_end_after_it_starts(): void
    {
        $this->assertNull(Term::tryFromInterval('2027-07-10', '2027-07-10'));
        $this->assertNull(Term::tryFromInterval('2027-07-11', '2027-07-10'));
    }
}
