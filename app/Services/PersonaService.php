<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\ProviderVerification;
use App\Models\User;
use App\Models\EProviderUser;
use App\Models\EProvider;
use Exception;

class PersonaService
{
    protected $baseUrl;
    protected $apiKey;
    protected $templateId;
    protected $environment;

    public function __construct()
    {
        $this->baseUrl    = config('persona.base_url', 'https://api.withpersona.com/api/v1');
        $this->apiKey     = config('persona.api_key');
        $this->templateId = config('persona.template_id');
        $this->environment = config('persona.environment', 'sandbox');
    }

    protected function client()
    {
        return Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Persona-Version' => '2023-01-05',
        ])->baseUrl($this->baseUrl);
    }

    /**
     * CREATE VERIFICATION INQUIRY - Alternative Approach
     * Returns verification URL for WebView
     */
    public function createVerificationInquiry(User $user)
    {
        DB::beginTransaction();

        try {
            $providerUser = EProviderUser::where('user_id', $user->id)->firstOrFail();
            $provider     = $providerUser->eProvider;

            $verification = ProviderVerification::where('provider_id', $provider->id)->first();

            // Check if already approved
            if ($verification && $verification->status === 'approved') {
                DB::commit();
                return [
                    'success' => true,
                    'status' => 'approved',
                    'message' => 'Provider already verified',
                    'verification_url' => null
                ];
            }

            // Check if already have a valid verification URL
            if ($verification && $verification->verification_url && !$this->isUrlExpired($verification)) {
                DB::commit();
                return [
                    'success' => true,
                    'status' => $verification->status,
                    'verification_url' => $verification->verification_url,
                    'message' => 'Using existing verification link'
                ];
            }

            // Single reference ID
            $referenceId = $verification->reference_id ?? ('provider_' . $provider->id . "_" . time());

            // ACCOUNT CREATE / REUSE
            if ($verification && $verification->persona_account_id) {
                $accountId = $verification->persona_account_id;
            } else {
                $account   = $this->createAccount($provider, $referenceId);
                $accountId = $account['data']['id'] ?? null;

                if (!$accountId) {
                    throw new Exception("Account creation failed");
                }
            }

            // INQUIRY CREATE
            $inquiry   = $this->createInquiry($accountId, $referenceId, $provider);
            $inquiryId = $inquiry['data']['id'] ?? null;

            if (!$inquiryId) {
                throw new Exception("Inquiry creation failed");
            }

            // Try multiple methods to get verification URL
            $verificationUrl = null;
            $clientToken = null;
            
            // Method 1: Try to create session
            try {
                $sessionResult = $this->createInquirySession($inquiryId);
                if ($sessionResult) {
                    $verificationUrl = $sessionResult['url'] ?? $sessionResult['link'] ?? null;
                    $clientToken = $sessionResult['token'] ?? null;
                }
            } catch (Exception $e) {
                Log::warning('Session creation failed', ['error' => $e->getMessage()]);
            }
            
            // Method 2: Try to generate hosted flow URL
            if (!$verificationUrl) {
                try {
                    $verificationUrl = $this->generateHostedFlowUrl($inquiryId);
                } catch (Exception $e) {
                    Log::warning('Hosted flow generation failed', ['error' => $e->getMessage()]);
                }
            }
            
            // Method 3: Use Persona's standard verification URL format
            if (!$verificationUrl) {
                $verificationUrl = $this->getStandardVerificationUrl($inquiryId);
            }

            // SAVE
            ProviderVerification::updateOrCreate(
                ['provider_id' => $provider->id],
                [
                    'persona_account_id' => $accountId,
                    'persona_inquiry_id' => $inquiryId,
                    'reference_id'       => $referenceId,
                    'verification_url'   => $verificationUrl,
                    'status'             => 'pending'
                ]
            );

            DB::commit();

            return [
                'success' => true,
                'client_token' => $clientToken,
                'verification_url' => $verificationUrl,
                'inquiry_id' => $inquiryId,
                'environment' => $this->environment,
                'status' => 'pending'
            ];

        } catch (Exception $e) {
            DB::rollBack();

            Log::error('Persona create inquiry failed', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * CREATE INQUIRY SESSION - Try different endpoints
     */
    protected function createInquirySession($inquiryId)
    {
        $endpoints = [
            "/inquiries/{$inquiryId}/sessions",
            "/inquiries/{$inquiryId}/inquiry-sessions",
            "/inquiry-sessions"
        ];
        
        $payload = [
            'data' => [
                'type' => 'inquiry-session',
                'attributes' => [
                    'inquiry-id' => $inquiryId
                ]
            ]
        ];
        
        $lastError = null;
        
        foreach ($endpoints as $endpoint) {
            try {
                Log::info('Trying session endpoint', ['endpoint' => $endpoint]);
                
                $response = $this->client()->post($endpoint, $payload);
                
                Log::info('Session endpoint response', [
                    'endpoint' => $endpoint,
                    'status' => $response->status(),
                    'body' => $response->json()
                ]);
                
                if ($response->successful()) {
                    $data = $response->json();
                    return [
                        'url' => $data['data']['attributes']['link'] ?? $data['data']['attributes']['one-time-link'] ?? null,
                        'token' => $data['data']['attributes']['client-token'] ?? $data['data']['attributes']['token'] ?? null
                    ];
                }
                
                $lastError = "Endpoint {$endpoint} failed: " . $response->body();
                
            } catch (Exception $e) {
                $lastError = "Endpoint {$endpoint} exception: " . $e->getMessage();
                continue;
            }
        }
        
        throw new Exception("Verification service is temporarily unavailable. Please try again later.");
    }
    
    /**
     * Generate Hosted Flow URL
     */
    protected function generateHostedFlowUrl($inquiryId)
    {
        $response = $this->client()->post("/inquiries/{$inquiryId}/hosted-flow");
        
        Log::info('Hosted Flow Response', [
            'status' => $response->status(),
            'body' => $response->json()
        ]);
        
        if ($response->successful()) {
            $data = $response->json();
            return $data['data']['attributes']['url'] ?? null;
        }
        
        return null;
    }
    
    /**
     * Get Standard Verification URL
     * Persona's correct format uses query param: ?inquiry-id=
     */
    protected function getStandardVerificationUrl($inquiryId)
    {
        $subdomain = $this->environment === 'production' ? 'app' : 'sandbox';
        return "https://{$subdomain}.withpersona.com/verify?inquiry-id={$inquiryId}";
    }

    /**
     * CREATE ACCOUNT
     */
    protected function createAccount(EProvider $provider, $referenceId)
    {
        [$firstName, $lastName] = $this->splitName($provider->name);

        $payload = [
            'data' => [
                'type' => 'account',
                'attributes' => [
                    'reference-id' => $referenceId,
                    'fields' => [
                        'name-first' => $firstName,
                        'name-last'  => $lastName,
                    ],
                ]
            ]
        ];

        // Add email if available
        $user = $provider->users()->first();
        if ($user && $user->email) {
            $payload['data']['attributes']['email-address'] = $user->email;
        }

        $response = $this->client()->post('/accounts', $payload);

        Log::info('Persona Account Response', [
            'status' => $response->status(),
            'body'   => $response->json()
        ]);

        if (!$response->successful()) {
            throw new Exception("Account creation failed. Please try again.");
        }

        return $response->json();
    }

    /**
     * CREATE INQUIRY
     */
    protected function createInquiry($accountId, $referenceId, EProvider $provider)
    {
        [$firstName, $lastName] = $this->splitName($provider->name);

        $payload = [
            'data' => [
                'type' => 'inquiry',
                'attributes' => [
                    'inquiry-template-id' => (string) $this->templateId,
                    'reference-id'        => $referenceId,
                    'fields' => [
                        'name-first' => $firstName,
                        'name-last'  => $lastName,
                    ],
                ],
                'relationships' => [
                    'account' => [
                        'data' => [
                            'type' => 'account',
                            'id'   => (string) $accountId
                        ]
                    ]
                ]
            ]
        ];

        $response = $this->client()->post('/inquiries', $payload);

        Log::info('Persona Inquiry Response', [
            'status' => $response->status(),
            'body'   => $response->json()
        ]);

        if (!$response->successful()) {
            throw new Exception("Identity verification could not be started. Please try again.");
        }

        return $response->json();
    }

    /**
     * Check if verification URL is expired.
     * Persona inquiry sessions expire after ~1 hour; we use 50 minutes to be safe.
     */
    protected function isUrlExpired($verification)
    {
        if (!$verification->updated_at) {
            return true;
        }

        return $verification->updated_at->diffInMinutes(now()) > 50;
    }

    /**
     * GET VERIFICATION STATUS
     */
    public function getVerificationStatus(User $user)
    {
        try {
            $providerUser = EProviderUser::where('user_id', $user->id)->firstOrFail();
            $provider = $providerUser->eProvider;
            
            $verification = ProviderVerification::where('provider_id', $provider->id)->first();
            
            if (!$verification) {
                return [
                    'status' => 'not_started',
                    'message' => 'Verification not started'
                ];
            }
            
            return [
                'status' => $verification->status,
                'inquiry_id' => $verification->persona_inquiry_id,
                'verification_url' => $verification->verification_url,
                'verified_at' => $verification->verified_at,
                'message' => $this->getStatusMessage($verification->status)
            ];
            
        } catch (Exception $e) {
            Log::error('Get verification status failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            return [
                'status' => 'error',
                'message' => 'Unable to fetch status'
            ];
        }
    }

    /**
     * Get status message
     */
    protected function getStatusMessage($status)
    {
        return match ($status) {
            'approved' => 'Your identity has been verified successfully!',
            'declined' => 'Verification declined. Please try again with correct documents.',
            'submitted' => 'Verification submitted. We are reviewing your documents.',
            'pending' => 'Verification in progress. Please complete the process.',
            'failed' => 'Verification failed. Please restart the process.',
            default => 'Please complete identity verification to start offering services.'
        };
    }

    /**
     * UPDATE STATUS (WEBHOOK)
     */
    public function updateVerificationStatus($inquiryId, $status, $payload = [])
    {
        DB::beginTransaction();

        try {
            $verification = ProviderVerification::where('persona_inquiry_id', $inquiryId)->firstOrFail();

            $mappedStatus = match ($status) {
                'approved'  => 'approved',
                'declined'  => 'declined',
                'completed' => 'submitted',
                'failed'    => 'failed',
                default     => 'pending'
            };

            $updateData = [
                'status'              => $mappedStatus,
                'verification_method' => 'auto',
                'persona_payload'     => $payload,
            ];

            if (in_array($mappedStatus, ['approved', 'declined', 'failed'])) {
                $updateData['verified_at'] = now();
            }

            if ($mappedStatus === 'submitted') {
                $updateData['submitted_at'] = now();
            }

            $verification->update($updateData);

            if ($verification->eProvider) {
                $verification->eProvider->update([
                    'verification_status' => $mappedStatus,
                    'onboarding_step' => $mappedStatus === 'approved' ? 4 : $verification->eProvider->onboarding_step,
                ]);
            }

            DB::commit();
            
            Log::info('Verification status updated', [
                'inquiry_id' => $inquiryId,
                'status' => $mappedStatus
            ]);

            return true;

        } catch (Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to update verification status', [
                'inquiry_id' => $inquiryId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * SPLIT NAME
     */
    protected function splitName($fullName)
    {
        $parts = explode(' ', trim($fullName));
        $first = $parts[0] ?? '';
        $last  = isset($parts[1]) ? implode(' ', array_slice($parts, 1)) : '';
        return [$first, $last];
    }

    /**
     * GET INQUIRY
     */
    public function getInquiry($inquiryId)
    {
        $response = $this->client()->get("/inquiries/" . $inquiryId);

        if (!$response->successful()) {
            throw new Exception("Could not retrieve verification status. Please try again.");
        }

        return $response->json();
    }
}

