<?php
/*
 * File name: VerificationService.php
 * Last modified: 2026.02.25 at 12:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Services;

use App\Models\AuditLog;
use App\Models\EProvider;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Class VerificationService
 * @package App\Services
 * 
 * Handles vendor verification workflow including approval, rejection,
 * suspension, and reactivation with audit logging and notifications.
 */
class VerificationService
{
    protected VerificationNotifier $notifier;

    public function __construct(VerificationNotifier $notifier)
    {
        $this->notifier = $notifier;
    }

    /**
     * List all pending vendors awaiting verification.
     * 
     * @return Collection
     */
    public function listPendingVendors(): Collection
    {
        return EProvider::where('verification_status', 'pending')
            ->with(['documents', 'categories', 'pincodes', 'users'])
            ->orderBy('created_at', 'asc')
            ->get();
    }

    /**
     * Get detailed information about a vendor for verification review.
     * 
     * @param EProvider $vendor
     * @return array
     */
    public function getVendorDetails(EProvider $vendor): array
    {
        return [
            'id' => $vendor->id,
            'name' => $vendor->name,
            'business_type' => $vendor->business_type,
            'phone_number' => $vendor->phone_number,
            'mobile_number' => $vendor->mobile_number,
            'email' => $vendor->users->first()?->email,
            'ird_number' => $vendor->ird_number,
            'bank_account' => $vendor->bank_account,
            'trading_name' => $vendor->trading_name,
            'gst_number' => $vendor->gst_number,
            'business_bank_account' => $vendor->business_bank_account,
            'verification_status' => $vendor->accepted,
            'rejection_reason' => $vendor->rejection_reason,
            'approval_comment' => $vendor->approval_comment,
            'approved_by' => $vendor->approvedBy?->name,
            'documents' => $vendor->documents->map(function ($doc) {
                return [
                    'id' => $doc->id,
                    'type' => $doc->document_type,
                    'status' => $doc->status,
                    'filename' => $doc->original_filename,
                    'size' => $doc->file_size,
                    'uploaded_at' => $doc->created_at->format('Y-m-d H:i:s'),
                ];
            }),
            'categories' => $vendor->categories->pluck('name'),
            'pincodes' => $vendor->pincodes->map(function ($pincode) {
                return [
                    'pincode' => $pincode->pincode,
                    'area_name' => $pincode->area_name,
                    'city' => $pincode->city,
                ];
            }),
            'created_at' => $vendor->created_at->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Approve a vendor and update status to accepted.
     * 
     * @param EProvider $vendor
     * @param User $admin
     * @param string|null $comment Optional approval comment
     * @return void
     */
    public function approveVendor(EProvider $vendor, User $admin, ?string $comment = null): void
    {
        DB::transaction(function () use ($vendor, $admin, $comment) {
            $oldStatus = $vendor->verification_status;

            // Update vendor status
            $vendor->update([
                'accepted' => 'accepted',
                'verification_status' => 'approved',
                'rejection_reason' => null,
                'approval_comment' => $comment,
                'approved_by_user_id' => $admin->id,
            ]);

            // Sync ProviderVerification status
            if ($vendor->verification) {
                $vendor->verification->update([
                    'status'               => 'approved',
                    'verification_method'  => 'manual',
                    'manually_verified_by' => $admin->id,
                    'verified_at'          => $vendor->verification->verified_at ?? now(),
                ]);
            }

            // Update all documents to verified
            $vendor->documents()->update(['status' => 'verified']);

            // Log action
            AuditLog::create([
                'admin_id' => $admin->id,
                'action' => 'vendor_approved',
                'entity_type' => 'EProvider',
                'entity_id' => $vendor->id,
                'old_values' => json_encode(['verification_status' => $oldStatus]),
                'new_values' => json_encode([
                    'accepted' => 'accepted',
                    'approval_comment' => $comment,
                ]),
            ]);

            // Track analytics event
            $this->trackAnalyticsEvent('vendor_approved', [
                'vendor_id' => $vendor->id,
                'admin_id' => $admin->id,
                'vendor_name' => $vendor->name,
                'has_comment' => !empty($comment),
                'timestamp' => now()->toIso8601String(),
            ]);

            Log::info('Vendor approved', [
                'vendor_id' => $vendor->id,
                'admin_id' => $admin->id,
                'has_comment' => !empty($comment),
            ]);
        });

        // Send notification outside transaction to avoid slowing down the response
        $this->notifier->sendApprovalNotification($vendor);
    }

    /**
     * Reject a vendor with a reason.
     * 
     * @param EProvider $vendor
     * @param string $reason
     * @param User $admin
     * @return void
     */
    public function rejectVendor(EProvider $vendor, string $reason, User $admin): void
    {
        DB::transaction(function () use ($vendor, $reason, $admin) {
            $oldStatus = $vendor->verification_status;

            // Update vendor status
            $vendor->update([
                'accepted' => 'rejected',
                'verification_status' => 'rejected',
                'rejection_reason' => $reason,
                'can_resubmit' => false,
            ]);

            // Sync ProviderVerification status
            if ($vendor->verification) {
                $vendor->verification->update([
                    'status'               => 'declined',
                    'verification_method'  => 'manual',
                    'manually_verified_by' => $admin->id,
                ]);
            }

            // Update all documents to rejected
            $vendor->documents()->update(['status' => 'rejected']);

            // Create rejection history record
            $this->createRejectionRecord($vendor, $reason, $admin);

            // Log action
            AuditLog::create([
                'admin_id' => $admin->id,
                'action' => 'vendor_rejected',
                'entity_type' => 'EProvider',
                'entity_id' => $vendor->id,
                'old_values' => json_encode(['verification_status' => $oldStatus]),
                'new_values' => json_encode([
                    'accepted' => 'rejected',
                    'reason' => $reason,
                ]),
            ]);

            // Track analytics event
            $this->trackAnalyticsEvent('vendor_rejected', [
                'vendor_id' => $vendor->id,
                'admin_id' => $admin->id,
                'vendor_name' => $vendor->name,
                'reason' => $reason,
                'timestamp' => now()->toIso8601String(),
            ]);

            Log::info('Vendor rejected', [
                'vendor_id' => $vendor->id,
                'admin_id' => $admin->id,
                'reason' => $reason,
            ]);
        });

        // Send notification outside transaction to avoid slowing down the response
        $this->notifier->sendRejectionNotification($vendor, $reason);
    }

    /**
     * Suspend an active vendor.
     * 
     * @param EProvider $vendor
     * @param User $admin
     * @return void
     */
    public function suspendVendor(EProvider $vendor, User $admin): void
    {
        DB::transaction(function () use ($vendor, $admin) {
            $oldStatus = $vendor->verification_status;

            // Update vendor status
            $vendor->update([
                'accepted' => 'suspended',
                'verification_status' => 'suspended',
                'available' => false,
            ]);

            // Log action
            AuditLog::create([
                'admin_id' => $admin->id,
                'action' => 'vendor_suspended',
                'entity_type' => 'EProvider',
                'entity_id' => $vendor->id,
                'old_values' => json_encode(['verification_status' => $oldStatus]),
                'new_values' => json_encode(['verification_status' => 'suspended']),
            ]);

            // Send notifications
            $this->notifier->sendSuspensionNotification($vendor);

            Log::info('Vendor suspended', [
                'vendor_id' => $vendor->id,
                'admin_id' => $admin->id,
            ]);
        });
    }

    /**
     * Reactivate a suspended vendor.
     * 
     * @param EProvider $vendor
     * @param User $admin
     * @return void
     */
    public function reactivateVendor(EProvider $vendor, User $admin): void
    {
        DB::transaction(function () use ($vendor, $admin) {
            $oldStatus = $vendor->verification_status;

            // Update vendor status
            $vendor->update([
                'accepted' => 'accepted',
                'verification_status' => 'approved',
                'available' => true,
            ]);

            // Log action
            AuditLog::create([
                'admin_id' => $admin->id,
                'action' => 'vendor_reactivated',
                'entity_type' => 'EProvider',
                'entity_id' => $vendor->id,
                'old_values' => json_encode(['verification_status' => $oldStatus]),
                'new_values' => json_encode(['verification_status' => 'approved']),
            ]);

            // Send notifications
            $this->notifier->sendReactivationNotification($vendor);

            Log::info('Vendor reactivated', [
                'vendor_id' => $vendor->id,
                'admin_id' => $admin->id,
            ]);
        });
    }

    /**
     * Track analytics event for vendor verification actions.
     * 
     * This method logs analytics events that can be consumed by analytics
     * platforms like PostHog, Google Analytics, or custom analytics systems.
     * 
     * @param string $eventName
     * @param array $properties
     * @return void
     */
    protected function trackAnalyticsEvent(string $eventName, array $properties): void
    {
        try {
            // Log analytics event to dedicated analytics log channel
            Log::channel('analytics')->info($eventName, $properties);

            // TODO: When PostHog or other analytics service is integrated,
            // add the tracking call here. Example:
            // PostHog::capture([
            //     'distinctId' => $properties['admin_id'],
            //     'event' => $eventName,
            //     'properties' => $properties,
            // ]);
        } catch (\Exception $e) {
            // Don't fail the operation if analytics tracking fails
            Log::error('Failed to track analytics event', [
                'event' => $eventName,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Create a rejection history record.
     * 
     * @param EProvider $vendor
     * @param string $reason
     * @param User $admin
     * @return \App\Models\ProviderRejection
     */
    protected function createRejectionRecord(EProvider $vendor, string $reason, User $admin)
    {
        return \App\Models\ProviderRejection::create([
            'provider_id' => $vendor->id,
            'rejected_by_user_id' => $admin->id,
            'rejection_reason' => $reason,
            'rejected_at' => now(),
            'status' => 'pending',
        ]);
    }

    /**
     * Get rejection history for a vendor.
     * 
     * @param EProvider $vendor
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getRejectionHistory(EProvider $vendor)
    {
        return $vendor->rejections()
            ->with('rejectedBy:id,name,email')
            ->orderBy('rejected_at', 'desc')
            ->get()
            ->map(function ($rejection) {
                return [
                    'id' => $rejection->id,
                    'rejection_reason' => $rejection->rejection_reason,
                    'rejected_at' => $rejection->rejected_at->format('Y-m-d H:i:s'),
                    'rejected_by' => $rejection->rejectedBy->name ?? 'Unknown',
                    'rejected_by_email' => $rejection->rejectedBy->email ?? null,
                    'resubmitted_at' => $rejection->resubmitted_at?->format('Y-m-d H:i:s'),
                    'status' => $rejection->status,
                    'status_text' => $rejection->status_text,
                    'days_since_rejection' => $rejection->days_since_rejection,
                ];
            });
    }

    /**
     * Allow vendor to resubmit application with optional deadline.
     * 
     * @param EProvider $vendor
     * @param \Carbon\Carbon|null $deadline
     * @return void
     */
    public function allowResubmission(EProvider $vendor, $deadline = null): void
    {
        try {
            $vendor->allowResubmission($deadline);

            // Send email notification to provider users
            foreach ($vendor->users as $user) {
                $user->notify(new \App\Notifications\ResubmissionAllowedNotification($vendor, $deadline));
            }

            Log::info('Vendor allowed to resubmit and notification sent', [
                'vendor_id' => $vendor->id,
                'deadline' => $deadline?->format('Y-m-d H:i:s'),
                'users_notified' => $vendor->users->count(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to allow resubmission', [
                'vendor_id' => $vendor->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Process vendor resubmission.
     * 
     * @param EProvider $vendor
     * @return void
     */
    public function resubmitApplication(EProvider $vendor): void
    {
        DB::transaction(function () use ($vendor) {
            // Check if vendor can resubmit
            if (!$vendor->canStillResubmit()) {
                throw new \Exception('Vendor cannot resubmit application');
            }

            // Increment resubmission count
            $vendor->incrementResubmissionCount();

            // Reset status to pending
            $vendor->update([
                'accepted' => 'pending',
                'verification_status' => 'pending',
                'rejection_reason' => null,
            ]);

            // Mark latest rejection as resubmitted
            $latestRejection = $vendor->rejections()->first();
            if ($latestRejection) {
                $latestRejection->markAsResubmitted();
            }

            // Track analytics event
            $this->trackAnalyticsEvent('vendor_resubmitted', [
                'vendor_id' => $vendor->id,
                'vendor_name' => $vendor->name,
                'resubmission_count' => $vendor->resubmission_count,
                'timestamp' => now()->toIso8601String(),
            ]);

            Log::info('Vendor resubmitted application', [
                'vendor_id' => $vendor->id,
                'resubmission_count' => $vendor->resubmission_count,
            ]);
        });
    }

    /**
     * Request re-verification from an approved provider.
     * 
     * @param EProvider $vendor
     * @param string $reason
     * @param User $admin
     * @return void
     */
    public function requestReVerification(EProvider $vendor, string $reason, User $admin): void
    {
        DB::transaction(function () use ($vendor, $reason, $admin) {
            $oldStatus = $vendor->verification_status;

            // Update vendor status
            $vendor->update([
                'accepted' => 're_verification_required',
                'verification_status' => 're_verification_required',
                'reverification_reason' => $reason,
                'reverification_requested_at' => now(),
                'reverification_requested_by' => $admin->id,
            ]);

            // Update verification status to pending if verification exists
            if ($vendor->verification) {
                $vendor->verification->update([
                    'status' => 'pending',
                ]);
            }

            // Log action
            AuditLog::create([
                'admin_id' => $admin->id,
                'action' => 'reverification_requested',
                'entity_type' => 'EProvider',
                'entity_id' => $vendor->id,
                'old_values' => json_encode(['verification_status' => $oldStatus]),
                'new_values' => json_encode([
                    'accepted' => 're_verification_required',
                    'reason' => $reason,
                ]),
            ]);

            // Track analytics event
            $this->trackAnalyticsEvent('reverification_requested', [
                'vendor_id' => $vendor->id,
                'admin_id' => $admin->id,
                'vendor_name' => $vendor->name,
                'reason' => $reason,
                'timestamp' => now()->toIso8601String(),
            ]);

            Log::info('Re-verification requested', [
                'vendor_id' => $vendor->id,
                'admin_id' => $admin->id,
                'reason' => $reason,
            ]);
        });
    }

    /**
     * Submit re-verification (provider completes re-verification).
     * 
     * @param EProvider $vendor
     * @return void
     */
    public function submitReVerification(EProvider $vendor): void
    {
        DB::transaction(function () use ($vendor) {
            // Reset to pending for admin review
            $vendor->update([
                'accepted' => 'pending',
                'verification_status' => 'pending',
            ]);

            // Track analytics event
            $this->trackAnalyticsEvent('reverification_submitted', [
                'vendor_id' => $vendor->id,
                'vendor_name' => $vendor->name,
                'timestamp' => now()->toIso8601String(),
            ]);

            Log::info('Re-verification submitted', [
                'vendor_id' => $vendor->id,
            ]);
        });
    }
}

