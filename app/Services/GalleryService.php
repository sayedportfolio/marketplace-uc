<?php

namespace App\Services;

use App\Repositories\GalleryRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class GalleryService
{
    /** @var GalleryRepository */
    protected $galleryRepository;

    public function __construct(GalleryRepository $galleryRepository)
    {
        $this->galleryRepository = $galleryRepository;
    }

    /**
     * Get all galleries
     * @throws RepositoryException
     */
    public function getAll($request)
    {
        $this->galleryRepository->pushCriteria(new RequestCriteria($request));
        $this->galleryRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->galleryRepository->all();
    }

    /**
     * Find gallery by ID
     * @throws ModelNotFoundException
     */
    public function findById(int $id): mixed
    {
        $gallery = $this->galleryRepository->findWithoutFail($id);

        if (empty($gallery)) {
            throw new ModelNotFoundException('Gallery not found');
        }

        return $gallery;
    }
}
