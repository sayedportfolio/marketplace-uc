<?php
/*
 * File name: VerificationNotifier.php
 * Last modified: 2026.02.25 at 12:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Services;

use App\Models\EProvider;
use App\Notifications\VendorApprovedNotification;
use App\Notifications\VendorRejectedNotification;
use App\Notifications\VendorReactivatedNotification;
use App\Notifications\VendorSuspendedNotification;
use Illuminate\Support\Facades\Log;

/**
 * Class VerificationNotifier
 * @package App\Services
 * 
 * Handles sending notifications for vendor verification status changes.
 */
class VerificationNotifier
{
    /**
     * Send approval notification to vendor.
     * 
     * @param EProvider $vendor
     * @return void
     */
    public function sendApprovalNotification(EProvider $vendor): void
    {
        try {
            $user = $vendor->users->first();
            if ($user) {
                $user->notify(new VendorApprovedNotification());
                Log::info('Approval notification sent', ['vendor_id' => $vendor->id]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send approval notification', [
                'vendor_id' => $vendor->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send rejection notification to vendor with reason.
     * 
     * @param EProvider $vendor
     * @param string $reason
     * @return void
     */
    public function sendRejectionNotification(EProvider $vendor, string $reason): void
    {
        try {
            $user = $vendor->users->first();
            if ($user) {
                $user->notify(new VendorRejectedNotification($reason));
                Log::info('Rejection notification sent', [
                    'vendor_id' => $vendor->id,
                    'reason' => $reason,
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send rejection notification', [
                'vendor_id' => $vendor->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send suspension notification to vendor.
     * 
     * @param EProvider $vendor
     * @return void
     */
    public function sendSuspensionNotification(EProvider $vendor): void
    {
        try {
            $user = $vendor->users->first();
            if ($user) {
                $user->notify(new VendorSuspendedNotification());
                Log::info('Suspension notification sent', ['vendor_id' => $vendor->id]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send suspension notification', [
                'vendor_id' => $vendor->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send reactivation notification to vendor.
     * 
     * @param EProvider $vendor
     * @return void
     */
    public function sendReactivationNotification(EProvider $vendor): void
    {
        try {
            $user = $vendor->users->first();
            if ($user) {
                $user->notify(new VendorReactivatedNotification());
                Log::info('Reactivation notification sent', ['vendor_id' => $vendor->id]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send reactivation notification', [
                'vendor_id' => $vendor->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
