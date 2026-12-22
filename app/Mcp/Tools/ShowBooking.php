<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Resources\BookingApp;
use App\Services\BookingQuote;
use App\Services\ReservationBooking;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\RendersApp;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/** Opens the booking card in the conversation. Saves nothing. */
#[Title('Show booking card')]
#[IsReadOnly]
#[RendersApp(resource: BookingApp::class)]
class ShowBooking extends BaseTool
{
    public const MAX_ITEMS = 8;

    public function description(): string
    {
        return 'Show the customer an interactive booking card with the products you suggest: photos, '
            .'price, free units, quantities, transport and the contact form. Use it once you know '
            .'what they need, best with the event days. The customer changes the selection, fills in '
            .'the contact and sends the reservation in the card itself, so a separate '
            .'create-reservation call would book it twice. Call it again with the full list to add '
            .'other products. '
            .'Needs whole event days; for exact times use create-reservation.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'items' => $schema->array()
                ->description('Products to offer, 1 to '.self::MAX_ITEMS.', with ids from list-products.')
                ->items($schema->object([
                    'product_id' => $schema->integer()->description('Product (or set) id.')->required(),
                    'quantity' => $schema->integer()->min(1)->description('Suggested number of units.')->required(),
                ]))
                ->required(),
            'delivery_zone' => $schema->string()
                ->enum(array_keys(ReservationBooking::deliveryZones()))
                ->description('Transport zone, if known; the customer can change it.'),
            'event_place' => $schema->string()->description('Where the event takes place, if known.'),
            'event_type' => $schema->string()
                ->enum(ReservationBooking::EVENT_TYPES)
                ->description('Kind of event, if known.'),
        ] + Arr::only(TermArguments::schema($schema), ['first_day', 'last_day']);
    }

    protected function run(array $arguments): Response|ResponseFactory
    {
        $quote = $this->quote($arguments, termRequired: false);

        return is_string($quote)
            ? Response::error($quote)
            // The id lets the card recognise a reservation it has already sent.
            : $this->respond($quote + ['card_id' => (string) Str::uuid()]);
    }

    /** The quote for the arguments, or an error message for the client. */
    protected function quote(array $arguments, bool $termRequired): array|string
    {
        $validator = Validator::make($arguments, [
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ] + Arr::only(ReservationBooking::eventRules(), ['delivery_zone', 'event_place', 'event_type']));

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        $days = Arr::only($arguments, ['first_day', 'last_day']);
        $term = null;
        if ($termRequired || TermArguments::given($days)) {
            $term = TermArguments::resolve($days);
            if (is_string($term)) {
                return $term;
            }
        }

        try {
            return BookingQuote::make($arguments['items'], $term, $validator->validated());
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }
    }

    protected function respond(array $quote): ResponseFactory
    {
        $lines = array_map(function (array $item): string {
            $free = is_null($item['available']) ? '' : ", {$item['available']} free";

            return "- {$item['quantity']}x {$item['name']} (product_id {$item['product_id']}{$free})".($item['short'] ? ' NOT ENOUGH UNITS' : '');
        }, $quote['items']);

        $summary = $quote['term']
            ? "Term: {$quote['term']['label']} ({$quote['term']['days']} day(s)). Total {$quote['total']} CZK"
                .(is_null($quote['delivery_price']) ? ', transport quoted later.' : ' including transport.')
            : 'No event days yet; the customer picks them in the card.';

        return Response::make(Response::text(implode("\n", [
            'Booking card shown. Nothing is reserved until the customer sends it from the card.',
            ...$lines,
            $summary,
        ])))->withStructuredContent($quote);
    }
}
