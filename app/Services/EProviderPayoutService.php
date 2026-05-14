<?php

namespace App\Services;

use App\Repositories\EProviderPayoutRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class EProviderPayoutService
{
    /** @var EProviderPayoutRepository */
    protected $eProviderPayoutRepository;

    public function __construct(EProviderPayoutRepository $eProviderPayoutRepository)
    {
        $this->eProviderPayoutRepository = $eProviderPayoutRepository;
    }

    /** @throws RepositoryException */
    public function getAll($request)
    {
        $this->eProviderPayoutRepository->pushCriteria(new RequestCriteria($request));
        $this->eProviderPayoutRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->eProviderPayoutRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findById(int $id): mixed
    {
        $payout = $this->eProviderPayoutRepository->findWithoutFail($id);
        if (empty($payout)) {
            throw new ModelNotFoundException('E Provider Payout not found');
        }
        return $payout;
    }
}
