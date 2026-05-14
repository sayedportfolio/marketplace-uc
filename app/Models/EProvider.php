<?php
/*
 * File name: EProvider.php
 * Last modified: 2022.04.11 at 13:30:03
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2022
 */

namespace App\Models;

use App\Casts\EProviderCast;
use App\Traits\HasTranslations;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Eloquent as Model;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\CastsInboundAttributes;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Nwidart\Modules\Exceptions\ModuleNotFoundException;
use Nwidart\Modules\Facades\Module;
use Spatie\Image\Exceptions\InvalidManipulation;
use Spatie\Image\Manipulations;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\OpeningHours\OpeningHours;

/**
 * Class EProvider
 * @package App\Models
 * @version January 13, 2021, 11:11 am UTC
 *
 * @property EProviderType eProviderType
 * @property Collection[] users
 * @property Collection[] taxes
 * @property Collection[] addresses
 * @property Collection[] awards
 * @property Collection[] experiences
 * @property Collection eProviderSubscriptions
 * @property Collection[] availabilityHours
 * @property Collection[] eServices
 * @property Collection[] galleries
 * @property integer id
 * @property string name
 * @property integer e_provider_type_id
 * @property string description
 * @property string phone_number
 * @property string mobile_number
 * @property double availability_range
 * @property boolean available
 * @property boolean featured
 * @property boolean accepted
 */
class EProvider extends Model implements HasMedia, Castable
{

    use InteractsWithMedia {
        getFirstMediaUrl as protected getFirstMediaUrlTrait;
    }
    use HasFactory;
    use HasTranslations;

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        'name' => 'required|max:127',
        'e_provider_type_id' => 'nullable|exists:e_provider_types,id',
        'phone_number' => 'max:50',
        'mobile_number' => 'max:50',
        'availability_range' => 'required|numeric|max:9999999.99|min:0.01',
        'description' => 'nullable|max:5000',
    ];
    public $translatable = [
        'name',
        'description',
    ];
    public $table = 'e_providers';
    public $fillable = [
        'name',
        'e_provider_type_id',
        'description',
        'phone_number',
        'mobile_number',
        'availability_range',
        'available',
        'featured',
        'accepted',
        'business_type',
        'provider_type',
        'ird_number',
        'bank_account',
        'trading_name',
        'gst_number',
        'business_bank_account',
        'verification_status',
        'rejection_reason',
        'approval_comment',
        'approved_by_user_id',
        'onboarding_step',
        'onboarding_completed_steps',
        'onboarding_submitted_at',
        'resubmission_count',
        'last_resubmitted_at',
        'can_resubmit',
        'resubmission_deadline',
        'reverification_reason',
        'reverification_requested_at',
        'reverification_requested_by'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'image' => 'string',
        'name' => 'string',
        'e_provider_type_id' => 'integer',
        'description' => 'string',
        'phone_number' => 'string',
        'mobile_number' => 'string',
        'availability_range' => 'double',
        'available' => 'boolean',
        'featured' => 'boolean',
        'accepted' => 'string',
        'business_type' => 'string',
        'provider_type' => 'string',
        'ird_number' => 'string',
        'bank_account' => 'string',
        'trading_name' => 'string',
        'gst_number' => 'string',
        'business_bank_account' => 'string',
        'verification_status' => 'string',
        'rejection_reason' => 'string',
        'approval_comment' => 'string',
        'approved_by_user_id' => 'integer',
        'onboarding_step' => 'integer',
        'onboarding_completed_steps' => 'array',
        'onboarding_submitted_at' => 'datetime',
        'resubmission_count' => 'integer',
        'last_resubmitted_at' => 'datetime',
        'can_resubmit' => 'boolean',
        'resubmission_deadline' => 'datetime',
        'reverification_reason' => 'string',
        'reverification_requested_at' => 'datetime',
        'reverification_requested_by' => 'integer'
    ];
    /**
     * New Attributes
     *
     * @var array
     */
    protected $appends = [
        'custom_fields',
        'has_media',
        'rate',
        'total_reviews',
        'has_valid_subscription'
    ];

    protected $hidden = [
        "created_at",
        "updated_at",
    ];

    /**
     * @return CastsAttributes|CastsInboundAttributes|string
     */
    public static function castUsing(array $arguments): string
    {
        return EProviderCast::class;
    }

    public function discountables()
    {
        return $this->morphMany('App\Models\Discountable', 'discountable');
    }

    /**
     * @param Media|null $media
     * @throws InvalidManipulation
     */
    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Manipulations::FIT_CROP, 200, 200)
            ->sharpen(10);

        $this->addMediaConversion('icon')
            ->fit(Manipulations::FIT_CROP, 100, 100)
            ->sharpen(10);
    }

    /**
     * Register media collections for the provider.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/jpg'])
            ->singleFile(); // Only one profile photo

        $this->addMediaCollection('documents')
            ->useDisk('private')
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png']);
    }


    /**
     * to generate media url in case of fallback will
     * return the file type icon
     * @param string $collectionName
     * @param string $conversion
     * @return string
     */
    public function getFirstMediaUrl(string $collectionName = 'default', string $conversion = ''): string
    {
        $url = $this->getFirstMediaUrlTrait($collectionName);
        $array = explode('.', $url);
        $last = end($array);
        $extension = strtolower($last);
        if (in_array($extension, config('media-library.extensions_has_thumb'))) {
            return asset($this->getFirstMediaUrlTrait($collectionName, $conversion));
        } else {
            return asset(config('media-library.icons_folder') . '/' . $extension . '.png');
        }
    }

    public function getCustomFieldsAttribute()
    {
        $hasCustomField = in_array(static::class, setting('custom_field_models', []));
        if (!$hasCustomField) {
            return [];
        }
        $array = $this->customFieldsValues()
            ->join('custom_fields', 'custom_fields.id', '=', 'custom_field_values.custom_field_id')
            ->where('custom_fields.in_table', '=', true)
            ->get()->toArray();

        return convertToAssoc($array, 'name');
    }

    public function customFieldsValues()
    {
        return $this->morphMany('App\Models\CustomFieldValue', 'customizable');
    }

    /**
     * Provider ready when he is accepted by admin and marked as available
     * and is open now (for real-time checks like booking)
     */
    public function isAvailableNow(): bool
    {
        return $this->verification_status === 'approved' && $this->attributes['available'] && $this->openingHours()->isOpen();
    }

    public function openingHours(): OpeningHours
    {
        $openingHoursArray = [];
        foreach ($this->availabilityHours as $element) {
            $openingHoursArray[$element['day']] = [
                'data' => $element['data'],
                $element['start_at'] . '-' . $element['end_at']
            ];
        }
        return OpeningHours::createAndMergeOverlappingRanges($openingHoursArray);
    }

    /**
     * get each range of 30 min with open/close provider
     */
    public function weekCalendarRange(Carbon $date): array
    {
        $period = CarbonPeriod::since($date->subDay()->ceilDay()->subMinutes(30))->minutes(30)->until($date->addDay()->ceilDay()->subMinutes(60));
        $dates = [];
        // Iterate over the period
        foreach ($period as $key => $d) {
            $firstDate = $d->locale('en')->toDateTime();
            $secondDate = $d->locale('en')->addMinutes(30)->toDateTime();
            $isOpen = $this->openingHours()->isOpenAt($firstDate) || $this->openingHours()->isOpenAt($secondDate);
            $times = [$d->locale('en')->toIso8601String()];
            $times[] = $d->locale('en')->addMinutes(30)->toIso8601String();
            $dates[] = [$times, $isOpen];
        }
        return $dates;
    }

    /**
     * get each 15 min with open/close provider
     */
    public function weekCalendar(Carbon $date): array
    {
        $period = CarbonPeriod::since($date->subDay()->ceilDay())->minutes(15)->until($date->addDay()->ceilDay()->subMinutes(15));
        $dates = [];
        // Iterate over the period
        foreach ($period as $key => $d) {
            $firstDate = $d->locale('en')->toDateTime();
            $isOpen = $this->openingHours()->isOpenAt($firstDate);
            $times = $d->locale('en')->toIso8601String();
            $dates[] = [$times, $isOpen];
        }
        return $dates;
    }

    public function getRateAttribute(): float
    {
        return (float)$this->eProviderReviews()->avg('rate');
    }

    /**
     * @return HasManyThrough
     **/
    public function eProviderReviews()
    {
        return $this->hasManyThrough(EServiceReview::class, EService::class);
    }

    public function getHasValidSubscriptionAttribute(): ?bool
    {
        if (!Module::isActivated('Subscription')) {
            return null;
        }
        $result = $this->eProviderSubscriptions
            ->where('expires_at', '>', now())
            ->where('starts_at', '<=', now())
            ->where('active', '=', 1)
            ->count();
        return $result > 0;
    }

    public function getTotalReviewsAttribute(): float
    {
        return (int)$this->eProviderReviews()->count();
    }

    /**
     * @return BelongsTo
     **/
    public function eProviderType()
    {
        return $this->belongsTo(EProviderType::class, 'e_provider_type_id', 'id');
    }

    /**
     * @return HasMany
     **/
    public function awards()
    {
        return $this->hasMany(Award::class, 'e_provider_id');
    }

    /**
     * @return HasMany
     **/
    public function experiences()
    {
        return $this->hasMany(Experience::class, 'e_provider_id');
    }

    /**
     * @return null|HasMany
     *
     * @throws ModuleNotFoundException
     */
    public function eProviderSubscriptions(): HasMany
    {
        if (Module::isActivated('Subscription'))
            return $this->hasMany('Modules\Subscription\Models\EProviderSubscription', 'e_provider_id');
        else
            throw new ModuleNotFoundException();
    }

    /**
     * @return HasMany
     **/
    public function availabilityHours(): HasMany
    {
        return $this->hasMany(AvailabilityHour::class, 'e_provider_id')->orderBy('start_at');
    }

    /**
     * @return HasMany
     **/
    public function eServices()
    {
        return $this->hasMany(EService::class, 'e_provider_id');
    }

    /**
     * @return HasMany
     **/
    public function galleries()
    {
        return $this->hasMany(Gallery::class, 'e_provider_id');
    }

    /**
     * @return BelongsToMany
     **/
    public function users()
    {
        return $this->belongsToMany(User::class, 'e_provider_users');
    }

    /**
     * @return BelongsToMany
     **/
    public function addresses()
    {
        return $this->belongsToMany(Address::class, 'e_provider_addresses');
    }

    /**
     * @return BelongsToMany
     **/
    public function taxes()
    {
        return $this->belongsToMany(Tax::class, 'e_provider_taxes');
    }

    /**
     * Get the pincodes that this provider serves.
     * 
     * @return BelongsToMany
     */
    public function pincodes()
    {
        return $this->belongsToMany(Pincode::class, 'provider_pincodes', 'provider_id', 'pincode_id')
            ->withTimestamps();
    }

    /**
     * Get the service categories this provider offers.
     * 
     * @return BelongsToMany
     */
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'provider_categories', 'provider_id', 'category_id');
    }

    /**
     * Get the verification documents for this provider.
     * 
     * @return HasMany
     */
    public function documents()
    {
        return $this->hasMany(ProviderDocument::class, 'provider_id');
    }

    /**
     * Get the admin user who approved this provider.
     * 
     * @return BelongsTo
     */
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    /**
     * Get all rejection records for this provider.
     * 
     * @return HasMany
     */
    public function rejections()
    {
        return $this->hasMany(ProviderRejection::class, 'provider_id')->orderBy('rejected_at', 'desc');
    }

    /**
     * Get the count of rejections for this provider.
     * 
     * @return int
     */
    public function getRejectionCountAttribute(): int
    {
        return $this->rejections()->count();
    }

    /**
     * Get cities where provider offers services.
     * 
     * @return BelongsToMany
     */
    public function cities()
    {
        return $this->belongsToMany(City::class, 'provider_cities', 'provider_id', 'city_id');
    }

    /**
     * Relationship to ProviderVerification model
     *
     * @return HasOne
     */
    public function verification()
    {
        return $this->hasOne(ProviderVerification::class, 'provider_id');
    }

    /**
     * Get the admin user who requested re-verification.
     * 
     * @return BelongsTo
     */
    public function reverificationRequestedBy()
    {
        return $this->belongsTo(User::class, 'reverification_requested_by');
    }

    /**
     * Get the user who approved this provider.
     * 
     * @return BelongsTo
     */
    public function approvedByUser()
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }


    /**
     * Get the registration session for this provider
     */
    public function registrationSession()
    {
        return $this->belongsTo(RegistrationSession::class, 'registration_id');
    }



    /**
     * Scope: Filter rejected providers.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeRejected($query)
    {
        return $query->where('verification_status', 'rejected');
    }

    /**
     * Scope: Filter providers who can resubmit.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCanResubmit($query)
    {
        return $query->where('can_resubmit', true)->where('verification_status', 'rejected');
    }

    /**
     * Allow provider to resubmit application.
     * 
     * @param \Carbon\Carbon|null $deadline Optional deadline for resubmission
     * @return bool
     */
    public function allowResubmission($deadline = null): bool
    {
        // Check if max resubmissions reached (3 max)
        if ($this->resubmission_count >= 3) {
            throw new \Exception('Maximum resubmission limit (3) reached');
        }

        $this->can_resubmit = true;
        $this->resubmission_deadline = $deadline;

        return $this->save();
    }

    /**
     * Increment resubmission count.
     * 
     * @return bool
     */
    public function incrementResubmissionCount(): bool
    {
        $this->resubmission_count++;
        $this->last_resubmitted_at = now();
        $this->can_resubmit = false; // Disable resubmission until next rejection

        return $this->save();
    }

    /**
     * Check if resubmission deadline has passed.
     * 
     * @return bool
     */
    public function isResubmissionDeadlinePassed(): bool
    {
        if (!$this->resubmission_deadline) {
            return false;
        }

        return now()->isAfter($this->resubmission_deadline);
    }

    /**
     * Check if provider can still resubmit (within deadline and limit).
     * 
     * @return bool
     */
    public function canStillResubmit(): bool
    {
        return $this->can_resubmit
            && $this->resubmission_count < 3
            && !$this->isResubmissionDeadlinePassed();
    }

    /**
     * Add Media to api results
     * @return bool
     */
    public function getHasMediaAttribute(): bool
    {
        return $this->hasMedia('image');
    }

    /**
     * Scope a query to only include verified providers.
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeVerified($query)
    {
        return $query->where('verification_status', '=', 'approved');
    }

    /**
     * Scope a query to only include available providers.
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAvailable($query)
    {
        return $query->where('available', '=', true);
    }
}

