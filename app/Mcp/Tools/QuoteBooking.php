<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Resources\BookingApp;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\RendersApp;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use Laravel\Mcp\Server\Ui\Enums\Visibility;

/**
 * Re-prices the selection for the booking card. Clients don't offer it to the
 * model, but anyone can call it, so it returns only what the website shows too.
 */
#[Title('Quote booking')]
#[IsReadOnly]
#[RendersApp(resource: BookingApp::class, visibility: [Visibility::App])]
class QuoteBooking extends ShowBooking
{
    public function description(): string
    {
        return 'Price and availability of a selection for the booking card. Saves nothing.';
    }

    protected function run(array $arguments): Response|ResponseFactory
    {
        $quote = $this->quote($arguments, termRequired: true);

        return is_string($quote) ? Response::error($quote) : $this->respond($quote);
    }
}
