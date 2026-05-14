<?php

namespace App\Services;

use App\Repositories\AvailabilityHourRepository;
use App\Repositories\EProviderRepository;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Prettus\Repository\Exceptions\RepositoryException;

class AvailabilityHourService
{
    /**
     * @var AvailabilityHourRepository
     */
    protected $availabilityHourRepository;

    /**
     * @var EProviderRepository
     */
    protected $eProviderRepository;

    /**
     * AvailabilityHourService constructor.
     * @param AvailabilityHourRepository $availabilityHourRepository
     * @param EProviderRepository $eProviderRepository
     */
    public function __construct(AvailabilityHourRepository $availabilityHourRepository, EProviderRepository $eProviderRepository)
    {
        $this->availabilityHourRepository = $availabilityHourRepository;
        $this->eProviderRepository = $eProviderRepository;
    }

    /**
     * Get all availability hours
     * @param $request
     * @return mixed
     * @throws RepositoryException
     */
    public function getAllAvailabilityHours($request)
    {
        $this->availabilityHourRepository->pushCriteria(new \Prettus\Repository\Criteria\RequestCriteria($request));
        $this->availabilityHourRepository->pushCriteria(new \InfyOm\Generator\Criteria\LimitOffsetCriteria($request));

        return $this->availabilityHourRepository->all();
    }

    /**
     * Get provider week calendar
     * @param int $providerId
     * @param $request
     * @return array
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function getProviderCalendar(int $providerId, $request)
    {
        $this->eProviderRepository->pushCriteria(new \Prettus\Repository\Criteria\RequestCriteria($request));
        $this->eProviderRepository->pushCriteria(new \InfyOm\Generator\Criteria\LimitOffsetCriteria($request));

        $eProvider = $this->eProviderRepository->findWithoutFail($providerId);

        if (empty($eProvider)) {
            throw new ModelNotFoundException('EProvider not found');
        }

        $calendar = [];
        $date = $request->input('date');

        if (!empty($date)) {
            $date = Carbon::createFromFormat('Y-m-d', $date);
            $calendar = $eProvider->weekCalendar($date);
        }

        return $calendar;
    }

    /**
     * Create new availability hour
     * @param array $data
     * @return mixed
     * @throws ModelNotFoundException
     */
    public function createAvailabilityHour(array $data)
    {
        $user = auth()->user();
        $provider = $user->eProviders()->first();

        if (!$provider) {
            throw new ModelNotFoundException('Provider profile not found');
        }

        $data['e_provider_id'] = $provider->id;

        $availabilityHour = $this->availabilityHourRepository->create($data);

        // Mark onboarding step 7 as complete
        $this->markOnboardingStepComplete($provider, 7);

        return $availabilityHour;
    }

    /**
     * Update existing availability hour
     * @param int $id
     * @param array $data
     * @return mixed
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function updateAvailabilityHour(int $id, array $data)
    {
        $this->availabilityHourRepository->pushCriteria(new \App\Criteria\AvailabilityHours\AvailabilityHoursOfUserCriteria(auth()->id()));

        $availabilityHour = $this->availabilityHourRepository->findWithoutFail($id);

        if (empty($availabilityHour)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.availability_hour')]));
        }

        return $this->availabilityHourRepository->update($data, $id);
    }

    /**
     * Delete availability hour
     * @param int $id
     * @return bool|null
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function deleteAvailabilityHour(int $id)
    {
        $this->availabilityHourRepository->pushCriteria(new \App\Criteria\AvailabilityHours\AvailabilityHoursOfUserCriteria(auth()->id()));

        $availabilityHour = $this->availabilityHourRepository->findWithoutFail($id);

        if (empty($availabilityHour)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.availability_hour')]));
        }

        return $this->availabilityHourRepository->delete($id);
    }

    /**
     * Mark onboarding step as complete
     * @param \App\Models\EProvider $provider
     * @param int $step
     */
    protected function markOnboardingStepComplete(\App\Models\EProvider $provider, int $step)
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
}
