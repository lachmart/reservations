<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Laravel\Mcp\Server\Attributes\Title;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;

#[Title('Check product availability')]
#[IsReadOnly]
class CheckProductAvailability extends BaseTool
{
    public function description(): string
    {
        return 'Report how many units of a product are free for a term: the event days '
            .'first_day..last_day (preferred), or an exact interval start_date..end_date. '
            .'available is the stock minus the most units out at the same time in the term.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'product_id' => $schema->integer()
                ->description('The product id to check.')
                ->required(),
        ] + TermArguments::schema($schema);
    }

    protected function run(array $arguments): Response
    {
        $validator = Validator::make($arguments, [
            'product_id' => ['required', 'integer'],
        ]);

        if ($validator->fails()) {
            return Response::error($validator->errors()->first());
        }

        $term = TermArguments::resolve($arguments);
        if (is_string($term)) {
            return Response::error($term);
        }

        $product = Product::find($arguments['product_id']);

        if (! $product) {
            return Response::error("No product found with id {$arguments['product_id']}.");
        }

        $available = $product->availableForRange($term->startString(), $term->endString());
        $reserved = $product->reservedAmountBetween($term->startString(), $term->endString());

        return Response::json([
            'product_id' => $product->id,
            'product_name' => $product->name,
        ] + TermArguments::present($term) + [
            'total_stock' => (int) $product->stock,
            'reserved' => $reserved,
            'available' => $available,
        ]);
    }
}
