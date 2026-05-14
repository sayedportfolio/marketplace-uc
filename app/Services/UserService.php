<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\CustomFieldRepository;
use App\Repositories\UploadRepository;
use App\Repositories\UserRepository;
use Exception;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class UserService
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

    /**
     * Attempt login and update device token
     * @throws Exception
     */
    public function login(string $email, string $password, string $deviceToken = ''): User
    {
        if (!auth()->attempt(['email' => $email, 'password' => $password])) {
            throw new Exception(__('auth.failed'));
        }

        $user = auth()->user();
        $user->device_token = $deviceToken;
        $user->save();

        return $user;
    }

    /**
     * Logout user by api_token
     */
    public function logout(string $apiToken): User
    {
        $user = $this->userRepository->findByField('api_token', $apiToken)->first();

        if (!$user) {
            throw new Exception('User not found');
        }

        auth()->logout();

        return $user;
    }

    /**
     * Find user by api_token
     */
    public function findByApiToken(string $apiToken): User
    {
        $user = $this->userRepository->findByField('api_token', $apiToken)->first();

        if (!$user) {
            throw new Exception('User not found');
        }

        return $user->load('roles');
    }

    /**
     * Get app settings
     */
    public function getSettings(): array
    {
        $settings = setting()->all();
        $settings = array_intersect_key($settings, [
            'default_tax' => '', 'default_currency' => '', 'default_currency_decimal_digits' => '',
            'app_name' => '', 'currency_right' => '', 'enable_paypal' => '', 'enable_stripe' => '',
            'enable_razorpay' => '', 'main_color' => '', 'main_dark_color' => '', 'second_color' => '',
            'second_dark_color' => '', 'accent_color' => '', 'accent_dark_color' => '',
            'scaffold_dark_color' => '', 'scaffold_color' => '', 'google_maps_key' => '',
            'fcm_key' => '', 'mobile_language' => '', 'app_version' => '', 'enable_version' => '',
            'distance_unit' => '', 'default_theme' => '', 'app_short_description' => '',
            'default_country_code' => '', 'enable_otp' => '',
        ]);

        if (!$settings) {
            throw new Exception('Settings not found');
        }

        $settings['app_logo'] = asset('images/handykea-logo.svg');
        $upload = $this->uploadRepository->findByField('uuid', setting('app_logo', ''))->first();
        if ($upload && $upload->hasMedia('app_logo')) {
            $settings['app_logo'] = $upload->getFirstMediaUrl('app_logo');
        }

        return $settings;
    }

    /**
     * Update user by ID
     * @throws Exception
     */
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
                $user->customFieldsValues()
                    ->updateOrCreate(['custom_field_id' => $value['custom_field_id']], $value);
            }
        }

        return $user;
    }

    /**
     * Change authenticated user's password
     * @throws Exception
     */
    public function changePassword(string $currentPassword, string $newPassword): void
    {
        $user = auth()->user();

        if (!Hash::check($currentPassword, $user->password)) {
            throw new Exception('Current password is incorrect');
        }

        $user->password = Hash::make($newPassword);
        $user->save();
    }

    /**
     * Send password reset link
     * @throws Exception
     */
    public function sendResetLinkEmail(string $email): void
    {
        $response = Password::broker()->sendResetLink(['email' => $email]);

        if ($response !== Password::RESET_LINK_SENT) {
            throw new Exception('Reset link not sent');
        }
    }

    /**
     * Delete authenticated user
     * @throws Exception
     */
    public function deleteAuthUser(): mixed
    {
        return $this->userRepository->delete(auth()->id());
    }
}
