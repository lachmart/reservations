<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\AppResource;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Ui\AppMeta;
use Laravel\Mcp\Server\Ui\Csp;

/** The booking card: one self-contained document, opened by show-booking. */
#[Title('Rezervace techniky')]
#[Description('Interactive booking card: products, event days, price and the reservation form.')]
class BookingApp extends AppResource
{
    public function handle(Request $request): Response
    {
        return Response::view('mcp.booking-app', ['title' => $this->title()]);
    }

    /** Product photos are the only thing the card loads from outside. */
    public function appMeta(): AppMeta
    {
        return AppMeta::make()->csp(Csp::make()->resourceDomains([self::photoOrigin()]));
    }

    private static function photoOrigin(): string
    {
        $url = parse_url(url(Storage::disk(config('media-library.disk_name', 'public'))->url('')));

        return $url['scheme'].'://'.$url['host'].(isset($url['port']) ? ':'.$url['port'] : '');
    }
}
