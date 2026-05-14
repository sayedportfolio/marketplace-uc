<?php

namespace App\Services;

use App\Criteria\Users\EProvidersCustomersCriteria;
use App\Models\EProvider;
use App\Models\User;
use App\Repositories\CustomFieldRepository;
use App\Repositories\UploadRepository;
use App\Repositories\UserRepository;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;

class ProviderUserService
{
    /** @var UserRepository */
    protected $userRepository;

    /** @var UploadRepository */
    protected $uploadRepository;

    /** @var CustomFieldRepository */
    protected $customFieldRepository;

    public function __construct(
        UserRepository $userRepository,
        UploadRepository $uploadRepository,
        CustomFieldRepository $customFieldRepository
    ) {
        $this->userRepository = $userRepository;
        $this->uploadRepository = $uploadRepository;
        $this->customFieldRepository = $customFieldRepository;
    }

    /** @throws Exception */
    public function login(string $email, string $password, string $deviceToken = ''): array
    {
        if (!auth()->attempt(['email' => $email, 'password' => $password])) {
            throw new Exception(__('auth.failed'));
        }
        $user = auth()->user();
        $user->device_token = $deviceToken;
        $user->save();
        $user->load('roles');

        $resumeState = $this->resolveOnboardingResumeState($user);

        return array_merge(['user' => $user], $resumeState);
    }

    /**
     * Register a new vendor with provider profile
     * @throws Exception
     */
    public function register(array $input): array
    {
        $user = new User;
        $user->name = $input['name'];
        $user->email = $input['email'];
        $user->phone_number = $input['phone_number'];
        $user->date_of_birth = $input['date_of_birth'];
        $user->gender = $input['gender'];
        $user->phone_verified_at = $input['phone_verified_at'] ?? null;
        $user->device_token = $input['device_token'] ?? '';
        $user->password = Hash::make($input['password']);
        $user->api_token = Str::random(60);
        $user->save();

        $user->assignRole('provider');

        $provider = new EProvider();
        $provider->name = $input['name'];
        $provider->phone_number = $input['phone_number'];
        $provider->mobile_number = $input['phone_number'];
        $provider->provider_type = $input['provider_type'];
        $provider->business_type = $input['provider_type'];
        $provider->e_provider_type_id = $input['provider_type'] === 'business' ? 2 : 3;
        $provider->availability_range = 25;
        $provider->available = false;
        $provider->featured = false;
        $provider->verification_status = 'pending';
        $provider->onboarding_step = 0;
        $provider->onboarding_completed_steps = [];
        $provider->save();

        $provider->users()->attach($user->id);

        $otp = rand(100000, 999999);
        $user->otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->otp_verified = false;
        $user->save();

        try {
            $user->notify(new \App\Notifications\SendOtpNotification($otp));
        } catch (Exception $e) {
            Log::error('Failed to send OTP email: ' . $e->getMessage());
        }

        return [
            'user' => $user->load('roles'),
            'provider_id' => $provider->id,
            'verification_status' => $provider->verification_status,
            'onboarding_step' => $provider->onboarding_step,
        ];
    }

    /** @throws Exception */
    public function logout(string $apiToken): User
    {
        $user = $this->userRepository->findByField('api_token', $apiToken)->first();
        if (!$user) {
            throw new Exception('User not found');
        }
        auth()->logout();
        return $user;
    }

    public function getAuthUser(): User
    {
        return auth()->user()->load('roles');
    }

    public function getSettings(): array
    {
        $settings = setting()->all();
        return array_intersect_key($settings, [
            'default_tax' => '', 'default_currency' => '', 'default_currency_decimal_digits' => '',
            'app_name' => '', 'provider_app_name' => '', 'currency_right' => '',
            'enable_paypal' => '', 'enable_stripe' => '', 'enable_razorpay' => '',
            'main_color' => '', 'main_dark_color' => '', 'second_color' => '', 'second_dark_color' => '',
            'accent_color' => '', 'accent_dark_color' => '', 'scaffold_dark_color' => '', 'scaffold_color' => '',
            'google_maps_key' => '', 'fcm_key' => '', 'mobile_language' => '', 'app_version' => '',
            'enable_version' => '', 'distance_unit' => '', 'default_theme' => '',
            'default_country_code' => '', 'enable_otp' => '',
        ]);
    }

    /** @throws Exception */
    public function updateUser(int $id, array $input, $request = null): User
    {
        $user = $this->userRepository->findWithoutFail($id);
        if (empty($user)) {
            throw new Exception('User not found');
        }

        if (isset($input['device_token'])) {
            return $this->userRepository->update(['device_token' => $input['device_token']], $id);
        }

        if (isset($input['password'])) {
            $input['password'] = Hash::make($input['password']);
        }

        if (isset($input['avatar']) && $input['avatar']) {
            $cacheUpload = $this->uploadRepository->getByUuid($input['avatar']);
            $mediaItem = $cacheUpload->getMedia('avatar')->first();
            if ($user->hasMedia('avatar')) {
                $user->getFirstMedia('avatar')->delete();
            }
            $mediaItem->copy($user, 'avatar');
        }

        $user = $this->userRepository->update($input, $id);

        if ($request) {
            $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->userRepository->model());
            foreach (getCustomFieldsValues($customFields, $request) as $value) {
                $user->customFieldsValues()->updateOrCreate(['custom_field_id' => $value['custom_field_id']], $value);
            }
        }

        return $user;
    }

    /** @throws Exception */
    public function sendOtp(string $email): void
    {
        $user = $this->userRepository->findByField('email', $email)->first();
        if (!$user) {
            throw new Exception('User not found');
        }
        $otp = rand(100000, 999999);
        $user->otp = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->otp_verified = false;
        $user->save();
        $user->notify(new \App\Notifications\SendOtpNotification($otp));
    }

    /** @throws Exception */
    public function verifyOtp(string $email, string $otp): void
    {
        $user = $this->userRepository->findByField('email', $email)->first();
        if (!$user) {
            throw new Exception('User not found');
        }
        if ($user->otp !== $otp || $user->otp_expires_at < now()) {
            throw new Exception('Invalid or expired OTP');
        }
        $user->otp_verified = true;
        $user->email_verified_at = now();
        $user->otp = null;
        $user->otp_expires_at = null;
        $user->save();
    }

    /** @throws Exception */
    public function sendResetLinkEmail(string $email): void
    {
        $response = Password::broker()->sendResetLink(['email' => $email]);
        if ($response !== Password::RESET_LINK_SENT) {
            throw new Exception('Reset link not sent');
        }
    }

    /** @throws Exception */
    public function getEmployees($request)
    {
        $this->userRepository->pushCriteria(new RequestCriteria($request));
        $this->userRepository->pushCriteria(new EProvidersCustomersCriteria());
        $this->userRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->userRepository->all();
    }
}
