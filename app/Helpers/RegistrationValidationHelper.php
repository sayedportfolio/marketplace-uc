<?php

namespace App\Helpers;

use Carbon\Carbon;

/**
 * RegistrationValidationHelper
 * 
 * Provides validation helper functions for customer registration flow.
 * 
 * Task: 2.3 - Create validation helper functions
 */
class RegistrationValidationHelper
{
    /**
     * Validate password complexity requirements
     * 
     * Requirements:
     * - Minimum 8 characters
     * - Must contain uppercase letter
     * - Must contain lowercase letter
     * - Must contain number
     * 
     * @param string $password
     * @return array Array of validation errors (empty if valid)
     */
    public static function validatePassword(string $password): array
    {
        $errors = [];

        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long';
        }

        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }

        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        }

        if (!preg_match('/\d/', $password)) {
            $errors[] = 'Password must contain at least one number';
        }

        return $errors;
    }

    /**
     * Validate age requirement (must be 18+ years old)
     * 
     * @param string $dateOfBirth Date in format 'Y-m-d'
     * @return bool
     */
    public static function validateAge(string $dateOfBirth): bool
    {
        try {
            $dob = Carbon::createFromFormat('Y-m-d', $dateOfBirth);
            $age = $dob->diffInYears(now());
            return $age >= 18;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Validate phone number format
     * 
     * Requirements:
     * - Must be numeric
     * - Maximum 15 digits
     * 
     * @param string $phoneNumber
     * @return bool
     */
    public static function validatePhoneNumber(string $phoneNumber): bool
    {
        // Remove any non-numeric characters except leading +
        $cleaned = preg_replace('/[^\d+]/', '', $phoneNumber);

        // Remove leading + if present
        if (strpos($cleaned, '+') === 0) {
            $cleaned = substr($cleaned, 1);
        }

        // Check if numeric and within length limits
        return preg_match('/^\d{1,15}$/', $cleaned) === 1;
    }

    /**
     * Validate country code format
     * 
     * Requirements:
     * - Valid country code format (e.g., +1, +44, +91)
     * - Must start with +
     * - Must be 1-3 digits after +
     * 
     * @param string $countryCode
     * @return bool
     */
    public static function validateCountryCode(string $countryCode): bool
    {
        // Country code should be in format +X, +XX, or +XXX
        return preg_match('/^\+\d{1,3}$/', $countryCode) === 1;
    }
}
