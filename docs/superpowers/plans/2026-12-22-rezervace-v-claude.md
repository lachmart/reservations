# Rezervační karta v Claudovi Implementation Plan

> Executed inline in one session (superpowers:executing-plans). Steps use checkboxes.

**Goal:** A booking card inside the Claude conversation, served by the public MCP server.

**Architecture:** `show-booking` opens one `AppResource` (`BookingApp`); the card re-prices through
the app-only `quote-booking` and books through the existing `create-reservation`. Both new tools
get their numbers from `App\Services\BookingQuote`, which reuses `ReservationBooking` and `Product`.

**Tech Stack:** Laravel, laravel/mcp 1.2.1 (`AppResource`, `#[RendersApp]`), Blade, plain JS and CSS.

**Spec:** `docs/superpowers/specs/2026-12-22-rezervace-v-claude-design.md`

## Global Constraints

- No new packages, no migration, admin server output unchanged.
- Card copy in Czech, never "bedny" or "topy"; 320 px minimum width; 44 px targets; WCAG AA.
- Server data enters the DOM through `textContent` only.
- Contact details never reach the model; only a click on "Odeslat rezervaci" books.
- Tests: `ddev exec 'APP_ENV=testing DB_DATABASE=reservations_test php artisan test'`
  (a separate database, so dev data survives).
- Nothing is committed or deployed without the owner's go-ahead.

### Task 1: Quote service and tools

**Files:** create `app/Services/BookingQuote.php`, `app/Mcp/Tools/ShowBooking.php`,
`app/Mcp/Tools/QuoteBooking.php`; modify `app/Mcp/Tools/BaseTool.php`,
`app/Mcp/Servers/PublicServer.php`, `app/Http/Controllers/McpDiscoveryController.php`;
test `tests/Feature/McpBookingCardTest.php`, `tests/Feature/McpPublicServerTest.php`.

**Produces:** `BookingQuote::make(array $lines, ?Term $term, array $details = []): array` with keys
`term, items, rental_price, delivery_zone, delivery_price, total, currency, zones, event_types,
event_place, event_type, contact, can_book`; `show-booking` adds `card_id`.

- [ ] Failing tests: prices equal to `create-reservation`, sets, shared parts, shortages, no term,
      zone without a price, unknown product, nothing saved, visibility, server card.
- [ ] Implement; tests pass.

### Task 2: Limits and error codes

**Files:** modify `routes/ai.php`, `app/Mcp/Tools/CreateReservation.php`; same tests.

**Produces:** public `create-reservation` errors carry `structuredContent.error`:
`invalid`, `unavailable` or `rate_limited`. Anything else means the outcome is unknown.

- [ ] Failing tests: 30 per IP, 3 per contact across phone spellings, failed bookings not counted.
- [ ] Implement; tests pass.

### Task 3: The card

**Files:** create `app/Mcp/Resources/BookingApp.php`, `resources/views/mcp/booking-app.blade.php`.

- [ ] Failing test: MIME type, CSP with the photo origin, no other external origin.
- [ ] Implement; click through in a local test host: 320 px and desktop, light and dark, keyboard,
      shortage, rate limit, failed quote, failed send.

### Task 4: Docs

**Files:** modify `MCP.md`, `public/llms.txt`.

- [ ] Describe the card, tools, limits; run the whole suite.
