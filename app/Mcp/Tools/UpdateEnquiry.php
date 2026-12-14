<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Title('Update enquiry')]
#[IsIdempotent]
class UpdateEnquiry extends BaseTool
{
    public function description(): string
    {
        return 'Change an enquiry\'s status (new, handled, rejected), internal note or linked '
            .'reservation. Only the fields you provide change.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('The enquiry id to update.')
                ->required(),
            'status' => $schema->string()
                ->enum(array_column(EnquiryStatus::cases(), 'value'))
                ->description('new, handled or rejected.'),
            'admin_note' => $schema->string()
                ->description('Internal note, not shown to the customer.'),
            'reservation_id' => $schema->integer()
                ->description('Reservation made from this enquiry.'),
        ];
    }

    protected function run(array $arguments): Response
    {
        $enquiry = Enquiry::find($arguments['id'] ?? null);

        if (! $enquiry) {
            return Response::error('No enquiry found with id '.($arguments['id'] ?? 'null').'.');
        }

        $validator = Validator::make($arguments, [
            'status' => ['sometimes', Rule::enum(EnquiryStatus::class)],
            'admin_note' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'reservation_id' => ['sometimes', 'nullable', 'integer', 'exists:reservations,id'],
        ]);

        if ($validator->fails()) {
            return Response::error($validator->errors()->first());
        }

        $data = $validator->validated();

        if ($data === []) {
            return Response::error('No fields provided to update.');
        }

        $enquiry->update($data);

        return Response::json([
            'updated' => true,
            'changed_fields' => array_keys($data),
        ] + $enquiry->fresh()->toAdminArray());
    }
}
