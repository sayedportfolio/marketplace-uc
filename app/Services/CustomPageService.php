<?php

namespace App\Services;

use App\Repositories\CustomPageRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class CustomPageService
{
    /** @var CustomPageRepository */
    protected $customPageRepository;

    public function __construct(CustomPageRepository $customPageRepository)
    {
        $this->customPageRepository = $customPageRepository;
    }

    /** @throws RepositoryException */
    public function getAll($request)
    {
        $this->customPageRepository->pushCriteria(new RequestCriteria($request));
        $this->customPageRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->customPageRepository->all();
    }

    /** @throws RepositoryException|ModelNotFoundException */
    public function findById(int $id, $request): mixed
    {
        $this->customPageRepository->pushCriteria(new RequestCriteria($request));
        $this->customPageRepository->pushCriteria(new LimitOffsetCriteria($request));

        $customPage = $this->customPageRepository->findWithoutFail($id);
        if (empty($customPage)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.custom_page')]));
        }
        return $customPage;
    }
}
