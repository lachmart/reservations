<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Enquiry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Title('Get enquiry')]
#[IsReadOnly]
class GetEnquiry extends BaseTool
{
    public function description(): string
    {
        return 'Fetch one enquiry by id with its full message, internal note, the page it '
            .'was sent from and the linked reservation, if any.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()
                ->description('The enquiry id.')
                ->required(),
        ];
    }

    protected function run(array $arguments): Response
    {
        $enquiry = Enquiry::find($arguments['id'] ?? null);

        if (! $enquiry) {
            return Response::error('No enquiry found with id '.($arguments['id'] ?? 'null').'.');
        }

        return Response::json($enquiry->toAdminArray());
    }
}
