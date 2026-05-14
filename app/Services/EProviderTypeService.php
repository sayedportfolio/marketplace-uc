<?php

namespace App\Services;

use App\Criteria\EProviderTypes\EnabledCriteria;
use App\Repositories\EProviderTypeRepository;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class EProviderTypeService
{
    /** @var EProviderTypeRepository */
    protected $eProviderTypeRepository;

    public function __construct(EProviderTypeRepository $eProviderTypeRepository)
    {
        $this->eProviderTypeRepository = $eProviderTypeRepository;
    }

    /** @throws RepositoryException */
    public function getAll($request)
    {
        $this->eProviderTypeRepository->pushCriteria(new RequestCriteria($request));
        $this->eProviderTypeRepository->pushCriteria(new EnabledCriteria());
        $this->eProviderTypeRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->eProviderTypeRepository->all();
    }
}
