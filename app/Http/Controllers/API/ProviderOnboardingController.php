<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\EProvider;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Provider Onboarding Controller
 *
 * Manages the 5-step onboarding checklist and submission flow.
 *
 * Dashboard checklist (any order):
 * 1. name_your_price       — skills + hourly rates
 * 2. upload_profile_photo
 * 3. set_up_direct_deposit — IRD/bank (individual) or GST/bank (business)
 * 4. set_work_area         — pincode selection
 * 5. set_availability
 *
 * Before submitting for review, Persona identity verification must also be approved.
 */
class ProviderOnboardingController extends Controller
{
    /**
     * Step 1: Upload Profile Photo
     * POST /provider/profile-photo
     */
    public function uploadProfilePhoto(Request $request)
    {
        try {
            $request->validate([
                'photo' => 'required|image|mimes:jpeg,png,jpg|max:5120', // 5MB max
            ]);

            $user = Auth::user();
            $provider = $user->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            // Upload photo using Spatie Media Library
            if ($request->hasFile('photo')) {
                $provider->clearMediaCollection('image');
                $provider->addMediaFromRequest('photo')
                    ->toMediaCollection('image');
            }

            // Mark step 1 as complete
            $this->markStepComplete($provider, 1);

            return $this->sendResponse([
                'onboarding_step'  => $provider->onboarding_step,
                'completed_steps'  => $provider->onboarding_completed_steps,
            ], 'Profile photo uploaded successfully');
        } catch (ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Get Profile Photo
     * GET /provider/profile-photo
     */
    public function getProfilePhoto()
    {
        try {
            $user = Auth::user();
            $provider = $user->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            $media = $provider->getFirstMedia('image');

            if (!$media) {
                return $this->sendResponse(null, 'No profile photo uploaded yet');
            }

            return $this->sendResponse([
                'id'        => $media->id,
                'url'       => $media->getUrl(),
                'thumb_url' => $media->getUrl('thumb'),
                'file_name' => $media->file_name,
                'size'      => $media->size,
            ], 'Profile photo retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Delete Profile Photo
     * DELETE /provider/profile-photo
     */
    public function deleteProfilePhoto()
    {
        try {
            $user = Auth::user();
            $provider = $user->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            $provider->clearMediaCollection('image');

            // Remove step 1 from completed steps
            $completedSteps = $provider->onboarding_completed_steps ?? [];
            $completedSteps = array_values(array_diff($completedSteps, [1]));

            $provider->update([
                'onboarding_completed_steps' => $completedSteps,
            ]);

            return $this->sendResponse(null, 'Profile photo deleted successfully');
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Step 2: Update Personal Information
     * PUT /provider/personal-info
     */
    public function updatePersonalInfo(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'phone_number' => 'required|string|max:50',
                'mobile_number' => 'nullable|string|max:50',
                'date_of_birth' => 'required|date|before:-18 years',
                'gender' => 'required|in:male,female,other',
            ]);

            $user = Auth::user();
            $provider = $user->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            // Update user info
            $user->update([
                'name' => $request->name,
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
            ]);

            // Update provider info
            $provider->update([
                'name' => $request->name,
                'phone_number' => $request->phone_number,
                'mobile_number' => $request->mobile_number ?? $request->phone_number,
            ]);

            // Mark step 2 as complete
            $this->markStepComplete($provider, 2);

            return $this->sendResponse([
                'onboarding_step' => $provider->onboarding_step,
                'completed_steps' => $provider->onboarding_completed_steps,
            ], 'Personal information updated successfully');
        } catch (ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Step 3: Update Tax & Banking Info
     * PUT /provider/tax-banking
     */
    public function updateTaxBanking(Request $request)
    {
        try {
            $provider = Auth::user()->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            // Provider type is locked at registration — always use DB value, never trust request input
            $providerType = $provider->provider_type;

            if (!in_array($providerType, ['individual', 'business'])) {
                return $this->sendError('Provider type is not set. Please contact support.', 422);
            }

            // Reject if request tries to submit tax/bank info for the wrong provider type
            if ($request->has('business_type') && $request->input('business_type') !== $providerType) {
                return $this->sendError(
                    'You cannot submit ' . $request->input('business_type') . ' tax/banking info as a ' . $providerType . ' provider.',
                    403
                );
            }

            // Validate based on locked provider type
            if ($providerType === 'individual') {
                $request->validate([
                    'ird_number' => 'required|string|max:50',
                    'bank_account' => 'required|string|max:100',
                    'billing_address' => 'required|array',
                    'billing_address.address' => 'required|string',
                    'billing_address.city' => 'required|string',
                    'billing_address.postal_code' => 'required|string',
                    'billing_address.country' => 'required|string',
                ]);

                $provider->update([
                    'ird_number' => $request->ird_number,
                    'bank_account' => $request->bank_account,
                    // Ensure business fields are cleared
                    'trading_name' => null,
                    'gst_number' => null,
                    'business_bank_account' => null,
                ]);
            } else {
                $request->validate([
                    'trading_name' => 'required|string|max:255',
                    'gst_number' => 'required|string|max:50',
                    'business_bank_account' => 'required|string|max:100',
                    'invoice_email' => 'nullable|email',
                    'business_billing_address' => 'required|array',
                    'business_billing_address.address' => 'required|string',
                    'business_billing_address.city' => 'required|string',
                    'business_billing_address.postal_code' => 'required|string',
                    'business_billing_address.country' => 'required|string',
                ]);

                $provider->update([
                    'trading_name' => $request->trading_name,
                    'gst_number' => $request->gst_number,
                    'business_bank_account' => $request->business_bank_account,
                    // Ensure individual fields are cleared
                    'ird_number' => null,
                    'bank_account' => null,
                ]);
            }

            // Mark step 3 as complete
            $this->markStepComplete($provider, 3);

            return $this->sendResponse([
                'onboarding_step' => $provider->onboarding_step,
                'completed_steps' => $provider->onboarding_completed_steps,
            ], 'Tax and banking information updated successfully');
        } catch (ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Step 4: Select Service Categories
     * POST /provider/categories
     */
    public function updateCategories(Request $request)
    {
        try {
            $request->validate([
                'category_ids' => 'required|array|min:1|max:10',
                'category_ids.*' => 'required|integer|exists:categories,id',
            ]);

            $provider = Auth::user()->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            // Sync categories
            $provider->category()->sync($request->category_ids);

            // Mark step 4 as complete
            $this->markStepComplete($provider, 4);

            // Reload provider with categories
            $provider->load('categories');

            return $this->sendResponse([
                'onboarding_step' => $provider->onboarding_step,
                'completed_steps' => $provider->onboarding_completed_steps,
                'categories'      => $provider->categories,
            ], 'Service categories updated successfully');
        } catch (ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Get provider's selected categories
     */
    public function getCategories()
    {
        try {
            $provider = Auth::user()->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            $provider->load('categories');

            return $this->sendResponse($provider->categories, 'Categories retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Submit Onboarding for Admin Review
     * POST /provider/onboarding/submit
     *
     * Requirements before submitting:
     *  - All 5 dashboard checklist steps complete
     *  - Persona identity verification approved
     */
    public function submitOnboarding(Request $request)
    {
        try {
            $request->validate([
                'terms_accepted'   => 'required|boolean|accepted',
                'privacy_accepted' => 'required|boolean|accepted',
            ]);

            $provider = Auth::user()->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            // Data-driven completeness check (mirrors getOnboardingProgress logic)
            $incomplete = [];

            if (!$provider->eServices()->exists()) {
                $incomplete[] = 'name_your_price';
            }
            if (!$provider->hasMedia('image')) {
                $incomplete[] = 'upload_profile_photo';
            }
            if ($provider->provider_type === 'business') {
                if (empty($provider->business_bank_account)) {
                    $incomplete[] = 'set_up_direct_deposit';
                }
            } else {
                if (empty($provider->bank_account)) {
                    $incomplete[] = 'set_up_direct_deposit';
                }
            }
            if (!$provider->pincodes()->exists()) {
                $incomplete[] = 'set_work_area';
            }
            if (!$provider->availabilityHours()->exists()) {
                $incomplete[] = 'set_availability';
            }

            if (!empty($incomplete)) {
                return $this->sendError([
                    'incomplete_steps' => $incomplete,
                    'message'          => 'Please complete all onboarding steps before submitting.',
                ], 422);
            }

            // Persona identity verification must be approved before submission
            $personaVerification = $provider->verification;
            if (!$personaVerification || $personaVerification->status !== 'approved') {
                $personaStatus = $personaVerification->status ?? 'not_started';
                return $this->sendError([
                    'incomplete_steps'          => ['identity_verification'],
                    'identity_verification_status' => $personaStatus,
                    'message'                   => 'Please complete identity verification before submitting.',
                ], 422);
            }

            $provider->update([
                'onboarding_submitted_at' => now(),
                'verification_status'     => 'pending',
            ]);

            return $this->sendResponse([
                'app_state'           => 'pending_approval',
                'verification_status' => 'pending',
            ], 'Onboarding submitted successfully. Your application is under review.');
        } catch (ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Get Onboarding Status
     * GET /provider/onboarding/status
     */
    public function getOnboardingStatus()
    {
        try {
            $provider = Auth::user()->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            return $this->sendResponse([
                'verification_status'      => $provider->verification_status,
                'onboarding_step'          => $provider->onboarding_step,
                'completed_steps'          => $provider->onboarding_completed_steps ?? [],
                'onboarding_submitted_at'  => $provider->onboarding_submitted_at,
                'rejection_reason'         => $provider->rejection_reason,
            ], 'Onboarding status retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Get Onboarding Progress - 5-step dashboard checklist + Persona identity verification status
     * GET /provider/onboarding/progress
     *
     * Dashboard checklist steps (any order):
     * 1. name_your_price       — auto-complete when skills saved
     * 2. upload_profile_photo
     * 3. set_up_direct_deposit — IRD (individual) or GST (business)
     * 4. set_work_area         — pincode selection from chosen city
     * 5. set_availability
     *
     * identity_verification is returned separately — must be 'approved' before submit.
     */
    public function getOnboardingProgress()
{
    try {
        $provider = Auth::user()->eProviders()->first();

        if (!$provider) {
            return $this->sendError('Provider profile not found', 404);
        }

        // Step checks
        $nameYourPrice    = $provider->eServices()->exists();
        $hasPhoto         = $provider->hasMedia('image');
        $hasDirectDeposit = $provider->provider_type === 'business'
            ? !empty($provider->business_bank_account)
            : !empty($provider->bank_account);
        $hasWorkArea      = $provider->pincodes()->exists() || ($provider->availability_range > 0);
        $hasAvailability  = $provider->availabilityHours()->exists();

        // Persona verification
        $personaStatus   = $provider->verification->status ?? 'not_started';
        $personaApproved = $personaStatus === 'approved';

        // Steps (INCLUDING identity as step 6)
        $steps = [
            [
                'step'   => 1,
                'key'    => 'name_your_price',
                'name'   => 'Name your price',
                'status' => $nameYourPrice ? 'complete' : 'pending',
            ],
            [
                'step'   => 2,
                'key'    => 'upload_profile_photo',
                'name'   => 'Upload a profile photo',
                'status' => $hasPhoto ? 'complete' : 'pending',
            ],
            [
                'step'   => 3,
                'key'    => 'set_up_direct_deposit',
                'name'   => 'Set up direct Deposit',
                'status' => $hasDirectDeposit ? 'complete' : 'pending',
            ],
            [
                'step'   => 4,
                'key'    => 'set_work_area',
                'name'   => 'Set work area',
                'status' => $hasWorkArea ? 'complete' : 'pending',
            ],
            [
                'step'   => 5,
                'key'    => 'set_availability',
                'name'   => 'Set availability',
                'status' => $hasAvailability ? 'complete' : 'pending',
            ],
            [
                'step'   => 6,
                'key'    => 'verify_identity',
                'name'   => 'Verify Identity',
                'status' => $personaApproved ? 'complete' : 'pending',
            ],
        ];

        $completedCount = count(array_filter($steps, fn($s) => $s['status'] === 'complete'));

        return $this->sendResponse([
            'total_steps'     => count($steps),
            'completed_count' => $completedCount,
            'steps'           => $steps,
        ], 'Onboarding progress fetched successfully');

    } catch (\Exception $e) {
        return $this->sendException($e, 500);
    }
}


    /**
     * Get Verification Status — single source of truth for client screen routing.
     * GET /provider/verification-status
     *
     * app_state values:
     *  - onboarding            : checklist not complete or not yet submitted
     *  - pending_approval      : submitted, waiting for admin decision
     *  - approved              : admin approved, can access dashboard
     *  - rejected              : admin rejected
     *  - suspended             : account suspended
     *  - re_verification_required : admin requested re-verification
     */
    public function getVerificationStatus()
    {
        try {
            $provider = Auth::user()->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            $appState = $this->resolveAppState($provider);
            $onboardingStep = $appState === 'onboarding'
                ? $this->resolveOnboardingStep($provider)
                : null;

            return $this->sendResponse([
                'app_state'                   => $appState,
                'onboarding_step'             => $onboardingStep,
                'verification_status'         => $provider->verification_status,
                'available'                   => $provider->available,
                'onboarding_submitted_at'     => $provider->onboarding_submitted_at,
                'rejection_reason'            => $provider->rejection_reason,
                'reverification_reason'       => $provider->reverification_reason,
            ], 'Verification status retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Resolve the client-facing app state from provider fields.
     */
    private function resolveAppState(EProvider $provider): string
    {
        return match ($provider->verification_status) {
            'approved'                  => 'approved',
            'rejected'                  => 'rejected',
            'suspended'                 => 'suspended',
            're_verification_required'  => 're_verification_required',
            default => $provider->onboarding_submitted_at ? 'pending_approval' : 'onboarding',
        };
    }

    /**
     * Resolve which onboarding step the provider is currently on.
     * Steps (in order):
     *   city       → provider has not selected a work city yet
     *   skills     → city done, no skills saved yet
     *   persona    → skills done, identity not yet verified
     *   checklist  → persona approved, completing remaining checklist items
     */
    private function resolveOnboardingStep(EProvider $provider): string
    {
        $hasCity     = $provider->cities()->exists();
        $hasSkills   = $provider->eServices()->exists();
        $personaStatus = $provider->verification->status ?? 'not_started';
        $personaApproved = $personaStatus === 'approved';

        if (!$hasCity)        return 'city';
        if (!$hasSkills)      return 'skills';
        if (!$personaApproved) return 'persona';

        return 'checklist';
    }

    /**
     * Helper: Mark onboarding step as complete
     */
    private function markStepComplete(EProvider $provider, int $step)
    {
        $completedSteps = $provider->onboarding_completed_steps ?? [];

        if (!in_array($step, $completedSteps)) {
            $completedSteps[] = $step;
            sort($completedSteps);
        }

        $provider->update([
            'onboarding_step' => max($step, $provider->onboarding_step),
            'onboarding_completed_steps' => $completedSteps,
        ]);
    }

    /**
     * Get resubmission status for rejected provider.
     * GET /api/provider/resubmission-status
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getResubmissionStatus(Request $request)
    {
        try {
            $user = $request->user();
            $provider = $user->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider not found', 404);
            }

            return $this->sendResponse([
                'can_resubmit'            => $provider->can_resubmit,
                'resubmission_count'      => $provider->resubmission_count,
                'max_resubmissions'       => 3,
                'resubmissions_remaining' => 3 - $provider->resubmission_count,
                'last_resubmitted_at'     => $provider->last_resubmitted_at?->format('Y-m-d H:i:s'),
                'resubmission_deadline'   => $provider->resubmission_deadline?->format('Y-m-d H:i:s'),
                'deadline_passed'         => $provider->isResubmissionDeadlinePassed(),
                'can_still_resubmit'      => $provider->canStillResubmit(),
                'rejection_reason'        => $provider->rejection_reason,
                'verification_status'     => $provider->verification_status,
            ], 'Resubmission status retrieved successfully');
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Resubmit application after rejection.
     * POST /api/provider/resubmit-application
     */
    public function resubmitApplication(Request $request)
    {
        try {
            $user = $request->user();
            $provider = $user->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider not found', 404);
            }

            if (!$provider->canStillResubmit()) {
                $reason = 'Cannot resubmit application';
                if ($provider->resubmission_count >= 3) {
                    $reason = 'Maximum resubmission limit (3) reached';
                } elseif ($provider->isResubmissionDeadlinePassed()) {
                    $reason = 'Resubmission deadline has passed';
                } elseif (!$provider->can_resubmit) {
                    $reason = 'Resubmission not allowed. Please wait for admin to enable resubmission.';
                }
                return $this->sendError($reason, 400);
            }

            // Persona must be approved before resubmitting
            $personaVerification = $provider->verification;
            if (!$personaVerification || $personaVerification->status !== 'approved') {
                $personaStatus = $personaVerification->status ?? 'not_started';
                return $this->sendError([
                    'identity_verification_status' => $personaStatus,
                    'message' => 'Please complete identity verification before resubmitting.',
                ], 422);
            }

            $verificationService = app(\App\Services\VerificationService::class);
            $verificationService->resubmitApplication($provider);

            $fresh = $provider->fresh();

            return $this->sendResponse([
                'app_state'           => 'pending_approval',
                'verification_status' => $fresh->verification_status,
                'resubmission_count'  => $fresh->resubmission_count,
            ], 'Application resubmitted successfully. Your application is now under review.');
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Submit re-verification after admin request.
     * POST /api/provider/submit-reverification
     */
    public function submitReVerification(Request $request)
    {
        try {
            $user = $request->user();
            $provider = $user->eProviders()->first();

            if (!$provider) {
                return $this->sendError('Provider not found', 404);
            }

            if ($provider->verification_status !== 're_verification_required') {
                return $this->sendError('Re-verification not required for this provider', 400);
            }

            // Persona must be approved before submitting re-verification
            $personaVerification = $provider->verification;
            if (!$personaVerification || $personaVerification->status !== 'approved') {
                $personaStatus = $personaVerification->status ?? 'not_started';
                return $this->sendError([
                    'identity_verification_status' => $personaStatus,
                    'message' => 'Please complete identity verification before submitting re-verification.',
                ], 422);
            }

            $verificationService = app(\App\Services\VerificationService::class);
            $verificationService->submitReVerification($provider);

            return $this->sendResponse([
                'app_state'           => 'pending_approval',
                'verification_status' => $provider->fresh()->verification_status,
            ], 'Re-verification submitted successfully. Your application is now under review.');
        } catch (\Exception $e) {
            return $this->sendException($e, 500);
        }
    }
}
