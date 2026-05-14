<?php

namespace App\Http\Controllers\API\EProvider;

use App\Http\Controllers\Controller;
use App\Models\ProviderVerification;
use App\Services\PersonaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Exception;

class PersonaWebhookAPIController extends Controller
{
    /**
     * Verify Persona webhook signature using HMAC-SHA256.
     */
    protected function verifySignature(Request $request): bool
    {
        $secret = config('persona.webhook_secret');

        if (!$secret) {
            Log::warning('Persona webhook secret not configured');
            return false;
        }

        $signatureHeader = $request->header('Persona-Signature');

        if (!$signatureHeader) {
            Log::warning('Persona webhook: missing signature header');
            return false;
        }

        // Persona signature format: "t=<timestamp>,v1=<hmac>"
        $parts = [];
        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = explode('=', $part, 2);
            $parts[$key] = $value;
        }

        if (!isset($parts['t'], $parts['v1'])) {
            Log::warning('Persona webhook: malformed signature header', ['header' => $signatureHeader]);
            return false;
        }

        $timestamp  = $parts['t'];
        $rawPayload = $request->getContent();
        $computed   = hash_hmac('sha256', $timestamp . '.' . $rawPayload, $secret);

        return hash_equals($computed, $parts['v1']);
    }

    public function handle(Request $request, PersonaService $personaService)
    {
        // 1. Verify signature
        if (!$this->verifySignature($request)) {
            Log::warning('Persona webhook: invalid signature');
            return $this->sendError('Invalid signature', 401);
        }

        try {
            $payload = $request->all();

            Log::info('Persona Webhook Received', ['payload' => $payload]);

            // 2. Extract event type
            $event = $payload['data']['attributes']['name'] ?? null;

            // 3. Extract inquiry ID
            $inquiryId = $payload['data']['attributes']['payload']['data']['id']
                ?? $payload['data']['id']
                ?? null;

            if (!$event || !$inquiryId) {
                Log::warning('Persona webhook: missing event or inquiryId', ['payload' => $payload]);
                return $this->sendError('Invalid payload', 400);
            }

            // 4. Only process relevant events
            $allowedEvents = [
                'inquiry.completed',
                'inquiry.approved',
                'inquiry.declined',
                'inquiry.failed',
                'inquiry.submitted',
            ];

            if (!in_array($event, $allowedEvents)) {
                Log::info('Persona webhook: ignoring event', ['event' => $event]);
                return $this->sendResponse(null, 'Event ignored');
            }

            // 5. Look up existing verification record
            $verification = ProviderVerification::where('persona_inquiry_id', $inquiryId)->first();

            if ($verification && in_array($verification->status, ['approved', 'declined', 'failed'])) {
                Log::info('Persona webhook: already in terminal state, skipping', ['inquiry_id' => $inquiryId, 'status' => $verification->status]);
                return $this->sendResponse(null, 'Already processed');
            }

            $inquiry = $personaService->getInquiry($inquiryId);
            $status  = $inquiry['data']['attributes']['status'] ?? 'pending';
            $personaService->updateVerificationStatus($inquiryId, $status, $payload);

            return $this->sendResponse(null, 'Webhook processed');

        } catch (Exception $e) {
            Log::error('Persona webhook: processing failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->sendError('Processing error', 200); // 200 to prevent Persona retry
        }
    }
}
