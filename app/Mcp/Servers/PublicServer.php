<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use Laravel\Mcp\Server;
use App\Mcp\Tools\CheckProductAvailability;
use App\Mcp\Tools\CreateReservation;
use App\Mcp\Tools\ListProducts;
use App\Mcp\Tools\QuoteBooking;
use App\Mcp\Tools\ShowBooking;
use App\Mcp\Resources\BookingApp;

class PublicServer extends Server
{
    /**
     * The name of the MCP server.
     */
    protected string $name = 'Reservations (Public Booking)';

    /**
     * The version of the MCP server.
     */
    protected string $version = '1.0.0';

    /**
     * Instructions given to the AI agent connecting to this server.
     */
    protected string $instructions = <<<'TXT'
    This public server lets a customer (or an agent acting for one) book sound, light
    and stage gear from Maraka rental (Olomouc, Czech Republic). Prices are in CZK.

    Typical flow:
    1. list-products: find product ids, daily prices and bundles (is_bundle = ready-made sets).
    2. check-product-availability for each product and the term.
    3. create-reservation with all items at once: [{product_id, quantity}].
       The server computes the price per event day and saves nothing if anything
       is short.

    In clients that show interactive cards (such as Claude), show-booking covers steps 2
    and 3: it opens a card with the suggested products and event days, where the customer
    adjusts the selection, fills in the contact and sends the reservation. The card
    collects the contact and books by itself, so a create-reservation call for the same
    selection would book it twice.

    Guidance:
    - The term is the days of the event: first_day and last_day, "YYYY-MM-DD", both
      included. One Saturday party is first_day = last_day = that Saturday (1 day);
      Friday to Sunday is 3 days. Handover and return are arranged with the rental
      company by phone and are neither billed nor blocked. Prices are final (the
      company is not a VAT payer).
    - Only when exact times matter, send start_date and end_date (ISO-8601, Czech
      time, end not included) instead; such a term is billed per started 24 hours.
    - Give the customer's phone or e-mail (at least one), and the event place and type so
      transport can be priced. Pick a delivery_zone for transport (delivery and pick-up);
      installation, wiring or an operator on site are extra (service = true), quoted later.
    - New reservations are unconfirmed and unpaid until the rental company confirms them.
    - This endpoint cannot modify or delete existing reservations, nor manage the catalog.
    TXT;

    /**
     * The tools exposed by this server.
     *
     * @var array<int, class-string>
     */
    protected array $tools = [
        ListProducts::class,
        CheckProductAvailability::class,
        CreateReservation::class,
        ShowBooking::class,
        QuoteBooking::class,
    ];

    /**
     * The booking card opened by show-booking.
     *
     * @var array<int, class-string>
     */
    protected array $resources = [
        BookingApp::class,
    ];
}
