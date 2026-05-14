<?php

namespace App\Services;

use App\Criteria\Slides\EnabledCriteria;
use App\Criteria\Slides\OrderCriteria;
use App\Repositories\SlideRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class SlideService
{
    /** @var SlideRepository */
    protected $slideRepository;

    public function __construct(SlideRepository $slideRepository)
    {
        $this->slideRepository = $slideRepository;
    }

    /** @throws RepositoryException */
    public function getAll($request)
    {
        $this->slideRepository->pushCriteria(new RequestCriteria($request));
        $this->slideRepository->pushCriteria(new LimitOffsetCriteria($request));
        $this->slideRepository->pushCriteria(new OrderCriteria());
        $this->slideRepository->pushCriteria(new EnabledCriteria());
        return $this->slideRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findById(int $id): mixed
    {
        $slide = $this->slideRepository->findWithoutFail($id);
        if (empty($slide)) {
            throw new ModelNotFoundException('Slide not found');
        }
        return $slide;
    }
}
