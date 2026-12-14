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
            'message' => ['required', 'string', 'max:3000'],
        ], ReservationBooking::messages() + [
            'event_date.date' => 'Datum akce nemá platný tvar.',
            'message.required' => 'Napište nám prosím, co na akci potřebujete.',
        ]);

        $data['page'] = mb_substr((string) $request->headers->get('referer', ''), 0, 2048);

        // Saving and mailing are independent: if one fails the other still
        // happens, so an enquiry is never lost.
        $enquiry = $this->save($data);

        Log::info('Enquiry received', $data + ['id' => $enquiry?->id]);

        try {
            Mail::to(config('contact.enquiry_notify'))->send(new EnquiryReceived($data + [
                'admin_url' => $enquiry ? EnquiryResource::getUrl('view', ['record' => $enquiry]) : null,
            ]));
        } catch (\Throwable $e) {
            Log::error('Enquiry email failed: '.$e->getMessage(), ['enquiry' => $data]);
        }

        return back()
            ->with('enquiry_sent', true)
            ->with('success', 'Děkujeme, poptávku jsme přijali. Ozveme se co nejdříve.');
    }

    private function save(array $data): ?Enquiry
    {
        try {
            return Enquiry::create($data);
        } catch (\Throwable $e) {
            Log::error('Enquiry could not be saved: '.$e->getMessage(), ['enquiry' => $data]);

            return null;
        }
    }
}
