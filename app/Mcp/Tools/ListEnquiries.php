<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Title('List enquiries')]
#[IsReadOnly]
class ListEnquiries extends BaseTool
{
    public function description(): string
    {
        return 'List enquiries ("poptávky") sent from the website form, newest first. Filter '
            .'by status (new, handled, rejected) or search the name, phone or e-mail. Messages '
            .'are shortened; get-enquiry returns one in full. Turn an enquiry into a '
            .'reservation with create-reservation and enquiry_id.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()
                ->enum(array_column(EnquiryStatus::cases(), 'value'))
                ->description('Only enquiries with this status: new, handled or rejected.'),
            'search' => $schema->string()
                ->description('Part of the customer name, phone or e-mail.'),
            'limit' => $schema->integer()
                ->description('Maximum number of enquiries to return (default 25, max 100).'),
        ];
    }

    protected function run(array $arguments): Response
    {
        $query = Enquiry::query();

        if (filled($arguments['status'] ?? null)) {
            $status = EnquiryStatus::tryFrom((string) $arguments['status']);

            if (! $status) {
                return Response::error('Unknown status. Use new, handled or rejected.');
            }

            $query->where('status', $status);
        }

        if (filled($arguments['search'] ?? null)) {
            $term = '%'.$arguments['search'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->orWhere('email', 'like', $term));
        }

        $limit = max(1, min((int) ($arguments['limit'] ?? 25), 100));

        $enquiries = $query->orderByDesc('id')->limit($limit)->get();

        return Response::json([
            'count' => $enquiries->count(),
            'enquiries' => $enquiries->map(fn (Enquiry $enquiry) => array_merge(
                Arr::except($enquiry->toAdminArray(), ['admin_note', 'page']),
                ['message' => Str::limit($enquiry->message, 200, '…')],
            ))->all(),
        ]);
    }
}
