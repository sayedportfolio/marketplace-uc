<?php

namespace App\Services;

use App\Repositories\EarningRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class EarningService
{
    /** @var EarningRepository */
    protected $earningRepository;

    public function __construct(EarningRepository $earningRepository)
    {
        $this->earningRepository = $earningRepository;
    }

    /** @throws RepositoryException */
    public function getAll($request)
    {
        $this->earningRepository->pushCriteria(new RequestCriteria($request));
        $this->earningRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->earningRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findById(int $id): mixed
    {
        $earning = $this->earningRepository->findWithoutFail($id);
        if (empty($earning)) {
            throw new ModelNotFoundException('Earning not found');
        }
        return $earning;
    }
}
