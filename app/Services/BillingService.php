<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\FiscalDocument;
use App\Models\Salon;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function configured(): bool
    {
        $salon = Salon::current();

        return $salon->currency === 'HUF' && $salon->featureEnabled('billing') && $salon->billing_sending_enabled && filled($salon->billing_agent_key) && filled($salon->billing_vat) && $salon->billing_approved_at !== null;
    }

    /** @param array<string, mixed> $data */
    public function issue(Booking $booking, array $data, User $actor): FiscalDocument
    {
        abort_unless($actor->role === 'owner' && Salon::current()->featureEnabled('billing'), 403);
        if (! $this->configured()) {
            $this->error(__('admin_messages.document_issuance_is_disabled_or_the_settings_are'));
        }
        [$document, $send] = DB::transaction(function () use ($booking, $data, $actor): array {
            $salon = Salon::whereKey(Salon::current()->id)->lockForUpdate()->firstOrFail();
            if ($salon->currency !== 'HUF') {
                $this->error(__('regional.billing'));
            }
            $booking = Booking::findOrFail($booking->id);
            if ($booking->status !== 'completed') {
                $this->error(__('admin_messages.documents_can_only_be_issued_for_completed_appointments'));
            }
            if ($booking->isAutomaticallyCompleted()) {
                $this->error(__('admin_messages.review_the_automatically_completed_visit_before_issuing_a'));
            }
            $document = FiscalDocument::where('booking_id', $booking->id)->lockForUpdate()->first();
            if ($document && $document->kind !== $data['kind']) {
                $this->error(__('admin_messages.a_different_type_of_document_has_already_been'));
            }
            if ($document?->status === 'issued') {
                return [$document, false];
            }
            if ($document && in_array($document->status, ['sending', 'uncertain'], true)) {
                $this->error(__('admin_messages.the_previous_request_is_still_in_progress_or'));
            }
            if ($data['kind'] === 'receipt' && ! filled($salon->billing_receipt_prefix)) {
                $this->error(__('admin_messages.the_receipt_prefix_has_not_been_set'));
            }
            $gross = $booking->actual_amount ?? $booking->price;
            $rate = is_numeric($salon->billing_vat) ? (float) $salon->billing_vat : 0;
            $net = round($gross / (1 + $rate / 100), 2);
            $payload = array_intersect_key($data, array_flip(['buyer_name', 'buyer_postcode', 'buyer_city', 'buyer_address', 'buyer_email', 'buyer_tax_number', 'payment_method']));
            $payload += ['service_name' => $booking->service_name, 'gross' => $gross, 'net' => number_format($net, 2, '.', ''), 'tax' => number_format($gross - $net, 2, '.', ''), 'vat' => $salon->billing_vat, 'prefix' => $salon->billing_receipt_prefix, 'issue_date' => now($salon->timezone)->toDateString(), 'performance_date' => $booking->ends_at->setTimezone($salon->timezone)->toDateString()];
            if (! $document) {
                $document = FiscalDocument::create(['booking_id' => $booking->id, 'created_by_user_id' => $actor->id, 'kind' => $data['kind'], 'external_id' => 'sp-'.Str::uuid(), 'payload' => $payload]);
            }
            $document->update(['status' => 'sending', 'payload' => $payload, 'attempts' => $document->attempts + 1, 'last_attempt_at' => now(), 'error_code' => null]);

            return [$document, true];
        }, 5);
        if ($send) {
            $this->finish($document, app(SzamlazzHuClient::class)->issue($document));
        }

        return $document->fresh();
    }

    public function reconcile(FiscalDocument $document, User $actor): FiscalDocument
    {
        abort_unless($actor->role === 'owner' && $this->configured(), 403);
        $document->refresh();
        if ($document->status === 'sending' && $document->last_attempt_at?->gt(now()->subMinutes(5))) {
            $this->error(__('admin_messages.the_previous_request_may_still_be_in_progress'));
        }
        $result = app(SzamlazzHuClient::class)->query($document);
        if ($result['status'] === 'issued' && (! $document->document_number || $document->document_number === $result['number'])) {
            $this->finish($document, $result);
        } elseif ($document->status !== 'issued') {
            $document->update(['status' => 'uncertain', 'error_code' => 'reconciliation_required']);
        }

        return $document->fresh();
    }

    /** @param array{status: string, number: ?string, pdf: ?string, error: ?string} $result */
    private function finish(FiscalDocument $document, array $result): void
    {
        $pdf = $result['pdf'] ?? ($document->status === 'issued' ? $document->pdf : null);
        $document->update(['status' => $result['status'], 'document_number' => $result['number'], 'pdf' => $pdf, 'pdf_link' => $pdf ? route('admin.billing.pdf', $document, false) : null, 'error_code' => $result['error'], 'issued_at' => $result['status'] === 'issued' ? ($document->issued_at ?? now()) : null]);
    }

    private function error(string $message): never
    {
        throw ValidationException::withMessages(['billing' => $message]);
    }
}
