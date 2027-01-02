<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Support\RentalContract;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The reservation's rental contract as a PDF. The deposit comes in the query
 * ("kauce") and is not stored. Registered as an admin panel route, so only
 * signed-in admins get it.
 */
class RentalContractController extends Controller
{
    public function __invoke(Request $request, Reservation $reservation): Response
    {
        $deposit = $request->validate(['kauce' => ['nullable', 'numeric', 'min:0', 'max:1000000']])['kauce'] ?? null;
        $contract = new RentalContract($reservation, is_null($deposit) ? null : (float) $deposit);

        return Pdf::loadView('pdf.rental-contract', ['contract' => $contract])
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true)
            ->stream($contract->filename());
    }
}
