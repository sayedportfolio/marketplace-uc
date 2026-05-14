<?php

namespace Tests\Unit;

use App\Helpers\RegistrationValidationHelper;
use Tests\TestCase;

class RegistrationValidationHelperTest extends TestCase
{
    public function test_validate_password_with_valid_password()
    {
        $result = RegistrationValidationHelper::validatePassword('SecurePass123');
        
        $this->assertTrue($result);
    }

    public function test_validate_password_rejects_no_uppercase()
    {
        $result = RegistrationValidationHelper::validatePassword('securepass123');
        
        $this->assertFalse($result);
    }

    public function test_validate_password_rejects_no_lowercase()
    {
        $result = RegistrationValidationHelper::validatePassword('SECUREPASS123');
        
        $this->assertFalse($result);
    }

    public function test_validate_password_rejects_no_number()
    {
        $result = RegistrationValidationHelper::validatePassword('SecurePass');
        
        $this->assertFalse($result);
    }

    public function test_validate_password_rejects_too_short()
    {
        $result = RegistrationValidationHelper::validatePassword('Pass1');
        
        $this->assertFalse($result);
    }

    public function test_validate_age_with_valid_age()
    {
        $dob = now()->subYears(25)->format('Y-m-d');
        
        $result = RegistrationValidationHelper::validateAge($dob);
        
        $this->assertTrue($result);
    }

    public function test_validate_age_rejects_under_18()
    {
        $dob = now()->subYears(17)->format('Y-m-d');
        
        $result = RegistrationValidationHelper::validateAge($dob);
        
        $this->assertFalse($result);
    }

    public function test_validate_age_accepts_exactly_18()
    {
        $dob = now()->subYears(18)->subDay()->format('Y-m-d');
        
        $result = RegistrationValidationHelper::validateAge($dob);
        
        $this->assertTrue($result);
    }

    public function test_validate_phone_number_with_valid_format()
    {
        $result = RegistrationValidationHelper::validatePhoneNumber('2025551234');
        
        $this->assertTrue($result);
    }

    public function test_validate_phone_number_rejects_non_numeric()
    {
        $result = RegistrationValidationHelper::validatePhoneNumber('202-555-1234');
        
        $this->assertFalse($result);
    }

    public function test_validate_phone_number_rejects_too_short()
    {
        $result = RegistrationValidationHelper::validatePhoneNumber('202555');
        
        $this->assertFalse($result);
    }

    public function test_validate_phone_number_rejects_too_long()
    {
        $result = RegistrationValidationHelper::validatePhoneNumber('202555123456789012');
        
        $this->assertFalse($result);
    }

    public function test_validate_country_code_with_valid_code()
    {
        $result = RegistrationValidationHelper::validateCountryCode('+1');
        
        $this->assertTrue($result);
    }

    public function test_validate_country_code_rejects_invalid_format()
    {
        $result = RegistrationValidationHelper::validateCountryCode('1');
        
        $this->assertFalse($result);
    }

    public function test_validate_country_code_rejects_invalid_code()
    {
        $result = RegistrationValidationHelper::validateCountryCode('+999');
        
        $this->assertFalse($result);
    }
}
