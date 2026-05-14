<?php

namespace App\Services;

use App\Repositories\AwardRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Prettus\Repository\Exceptions\RepositoryException;

class AwardService
{
    /**
     * @var AwardRepository
     */
    protected $awardRepository;

    /**
     * AwardService constructor.
     * @param AwardRepository $awardRepository
     */
    public function __construct(AwardRepository $awardRepository)
    {
        $this->awardRepository = $awardRepository;
    }

    /**
     * Get all awards
     * @param $request
     * @return mixed
     * @throws RepositoryException
     */
    public function getAllAwards($request)
    {
        $this->awardRepository->pushCriteria(new \Prettus\Repository\Criteria\RequestCriteria($request));
        $this->awardRepository->pushCriteria(new \InfyOm\Generator\Criteria\LimitOffsetCriteria($request));

        return $this->awardRepository->all();
    }

    /**
     * Get award by id for authenticated user
     * @param int $id
     * @param $request
     * @return mixed
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function getUserAwardById(int $id, $request)
    {
        $this->awardRepository->pushCriteria(new \Prettus\Repository\Criteria\RequestCriteria($request));
        $this->awardRepository->pushCriteria(new \App\Criteria\Awards\AwardsOfUserCriteria(auth()->id()));
        $this->awardRepository->pushCriteria(new \InfyOm\Generator\Criteria\LimitOffsetCriteria($request));

        $award = $this->awardRepository->findWithoutFail($id);

        if (empty($award)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.award')]));
        }

        return $award;
    }

    /**
     * Create new award
     * @param array $data
     * @return mixed
     */
    public function createAward(array $data)
    {
        $provider = auth()->user()->eProviders()->first();
        if (!$provider) {
            throw new \Exception('Provider profile not found');
        }
        $data['e_provider_id'] = $provider->id;
        return $this->awardRepository->create($data);
    }

    /**
     * Update existing award
     * @param int $id
     * @param array $data
     * @return mixed
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function updateAward(int $id, array $data)
    {
        $this->awardRepository->pushCriteria(new \App\Criteria\Awards\AwardsOfUserCriteria(auth()->id()));

        $award = $this->awardRepository->findWithoutFail($id);

        if (empty($award)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.award')]));
        }

        return $this->awardRepository->update($data, $id);
    }

    /**
     * Delete award
     * @param int $id
     * @return bool|null
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function deleteAward(int $id)
    {
        $this->awardRepository->pushCriteria(new \App\Criteria\Awards\AwardsOfUserCriteria(auth()->id()));

        $award = $this->awardRepository->findWithoutFail($id);

        if (empty($award)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.award')]));
        }

        return $this->awardRepository->delete($id);
    }
}
