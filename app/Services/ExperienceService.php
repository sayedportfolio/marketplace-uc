<?php

namespace App\Services;

use App\Criteria\Experiences\ExperiencesOfUserCriteria;
use App\Repositories\ExperienceRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class ExperienceService
{
    /** @var ExperienceRepository */
    protected $experienceRepository;

    public function __construct(ExperienceRepository $experienceRepository)
    {
        $this->experienceRepository = $experienceRepository;
    }

    /**
     * Get all experiences
     * @throws RepositoryException
     */
    public function getAll($request)
    {
        $this->experienceRepository->pushCriteria(new RequestCriteria($request));
        $this->experienceRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->experienceRepository->all();
    }

    /**
     * Find experience by ID (scoped to user)
     * @throws RepositoryException|ModelNotFoundException
     */
    public function findById(int $id, $request): mixed
    {
        $this->experienceRepository->pushCriteria(new RequestCriteria($request));
        $this->experienceRepository->pushCriteria(new ExperiencesOfUserCriteria(auth()->id()));
        $this->experienceRepository->pushCriteria(new LimitOffsetCriteria($request));

        $experience = $this->experienceRepository->findWithoutFail($id);

        if (empty($experience)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.experience')]));
        }

        return $experience;
    }

    /**
     * Create a new experience
     * @throws Exception
     */
    public function create(array $input): mixed
    {
        $provider = auth()->user()->eProviders()->first();
        if (!$provider) {
            throw new \Exception('Provider profile not found');
        }
        $input['e_provider_id'] = $provider->id;
        return $this->experienceRepository->create($input);
    }

    /**
     * Update an experience
     * @throws RepositoryException|ModelNotFoundException
     */
    public function update(int $id, array $input): mixed
    {
        $this->experienceRepository->pushCriteria(new ExperiencesOfUserCriteria(auth()->id()));
        $experience = $this->experienceRepository->findWithoutFail($id);

        if (empty($experience)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.experience')]));
        }

        return $this->experienceRepository->update($input, $id);
    }

    /**
     * Delete an experience
     * @throws RepositoryException|ModelNotFoundException
     */
    public function delete(int $id): mixed
    {
        $this->experienceRepository->pushCriteria(new ExperiencesOfUserCriteria(auth()->id()));
        $experience = $this->experienceRepository->findWithoutFail($id);

        if (empty($experience)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.experience')]));
        }

        return $this->experienceRepository->delete($id);
    }
}
