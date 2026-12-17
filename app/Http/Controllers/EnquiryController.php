<?php

namespace App\Http\Controllers;

use App\Filament\Resources\EnquiryResource;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use App\Services\ReservationBooking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Lightweight "poptávka" (enquiry) for visitors who would rather ask than
 * build a cart. Saved for the admin, then announced to the business inbox.
 */
class EnquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        // Honeypot: real visitors never see or fill this field.
        if (filled($request->input('website'))) {
            return back()->with('enquiry_sent', true);
        }

        $data = $request->validate(ReservationBooking::contactRules() + [
            'event_date' => ['nullable', 'date'],
            'event_type' => ['nullable', 'string', 'max:100'],
            'event_place' => ['nullable', 'string', 'max:255'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'message' => ['required', 'string', 'max:3000'],
        ], ReservationBooking::messages() + [
            'event_date.date' => 'Datum akce nemá platný tvar.',
            'guests.integer' => 'Počet hostů zadejte číslem.',
            'guests.min' => 'Počet hostů zadejte číslem, alespoň 1.',
            'guests.max' => 'Tolik hostů nám raději napište do zprávy.',
            'message.required' => 'Napište nám prosím, co na akci potřebujete.',
        ]);

        $data['page'] = mb_substr((string) $request->headers->get('referer', ''), 0, 2048);

        // Saving and mailing are independent: either one is enough for the
        // enquiry to reach us. Only when both fail do we say so and keep what
        // the visitor wrote, so they can try again or call.
        $enquiry = $this->save($data);
        $mailed = $this->mail($data, $enquiry);

        if (! $enquiry && ! $mailed) {
            return back()->withInput()->withErrors([
                'enquiry' => 'Poptávku se teď nepodařilo odeslat. Zkuste to prosím znovu, nebo nám zavolejte na '.config('contact.phone').'.',
            ]);
        }

        // No personal details in the log: the id and where it came from.
        Log::info('Enquiry received', [
            'id' => $enquiry?->id,
            'saved' => (bool) $enquiry,
            'mailed' => $mailed,
            'event_type' => $data['event_type'] ?? null,
            'page' => parse_url($data['page'], PHP_URL_PATH) ?: null,
        ]);

        return back()
            ->with('enquiry_sent', true)
            ->with('success', 'Děkujeme, poptávku jsme přijali. Ozveme se co nejdříve.');
    }

    private function save(array $data): ?Enquiry
    {
        try {
            return Enquiry::create($data);
        } catch (\Throwable $e) {
            // The exception text can quote the SQL with the visitor's details.
            Log::error('Enquiry could not be saved', ['exception' => $e::class, 'code' => $e->getCode()]);

            return null;
        }
    }

    private function mail(array $data, ?Enquiry $enquiry): bool
    {
        try {
            Mail::to(config('contact.enquiry_notify'))->send(new EnquiryReceived($data + [
                'admin_url' => $enquiry ? EnquiryResource::getUrl('view', ['record' => $enquiry]) : null,
            ]));

            return true;
        } catch (\Throwable $e) {
            Log::error('Enquiry email failed', ['exception' => $e::class, 'code' => $e->getCode(), 'enquiry_id' => $enquiry?->id]);

            return false;
        }
    }
}
