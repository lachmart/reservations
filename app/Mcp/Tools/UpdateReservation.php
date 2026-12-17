<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Reservation;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Attributes\Title;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;

#[Title('Update reservation')]
#[IsIdempotent]
class UpdateReservation extends BaseTool
{
    public function description(): string
    {
        return 'Update fields on an existing reservation. Only the fields you provide are '
            .'changed. Useful for marking a reservation paid/active or adjusting dates and price.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('The reservation id to update.')
                ->required(),
            'name' => $schema->string()
                ->description('Customer name.'),
            'email' => $schema->string()
                ->description('Customer email.'),
            'phone' => $schema->string()
                ->description('Customer phone number.'),
            'first_day' => $schema->string()
                ->description('New first day of the event, "YYYY-MM-DD"; give it with last_day. Changes the term, not the price: set price too if it should follow the days.'),
            'last_day' => $schema->string()
                ->description('New last day of the event, "YYYY-MM-DD" (included).'),
            'start_date' => $schema->string()
                ->description('Only for exact times: new interval start (ISO-8601).'),
            'end_date' => $schema->string()
                ->description('Only for exact times: new interval end (ISO-8601), not included.'),
            'price' => $schema->number()
                ->description('Total price.'),
            'note' => $schema->string()
                ->description('Free-form note.'),
            'is_active' => $schema->boolean()
                ->description('Whether the reservation is active.'),
            'is_paid' => $schema->boolean()
                ->description('Whether the reservation is paid.'),
            'extra_items' => $schema->array()
                ->description('Warehouse extras that are not catalog products: [{name, amount}]. '
                    .'Replaces the whole list; [] clears it.')
                ->items($schema->object([
                    'name' => $schema->string()->required(),
                    'amount' => $schema->integer()->min(1)->required(),
                ])),
        ];
    }

    protected function run(array $arguments): Response
    {
        $reservation = Reservation::find($arguments['id'] ?? null);

        if (! $reservation) {
            return Response::error('No reservation found with id '.($arguments['id'] ?? 'null').'.');
        }

        $validator = Validator::make($arguments, [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:255'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'note' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'is_paid' => ['sometimes', 'boolean'],
            'extra_items' => ['sometimes', 'array'],
            'extra_items.*.name' => ['required', 'string', 'max:255'],
            'extra_items.*.amount' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return Response::error($validator->errors()->first());
        }

        $data = $validator->validated();

        // New event days replace the interval (see TermArguments).
        if (array_key_exists('first_day', $arguments) || array_key_exists('last_day', $arguments)) {
            $term = TermArguments::resolve(array_intersect_key($arguments, array_flip(['first_day', 'last_day'])));
            if (is_string($term)) {
                return Response::error($term);
            }
            $data['start_date'] = $term->startString();
            $data['end_date'] = $term->endString();
        }

        $start = $data['start_date'] ?? optional($reservation->start_date)->toDateTimeString();
        $end = $data['end_date'] ?? optional($reservation->end_date)->toDateTimeString();

        if ($start && $end && strtotime($end) <= strtotime($start)) {
            return Response::error('end_date must be after start_date.');
        }

        if ($data === []) {
            return Response::error('No fields provided to update.');
        }

        $reservation->fill($data)->save();

        return Response::json([
            'updated' => true,
            'id' => $reservation->id,
            'changed_fields' => array_keys($data),
            'is_active' => $reservation->is_active,
            'is_paid' => $reservation->is_paid,
        ] + TermArguments::present(\App\Support\Term::fromInterval($reservation->start_date, $reservation->end_date)) + [
            'price' => $reservation->price,
            'extra_items' => $reservation->extra_items ?? [],
        ]);
    }
}
