<?php

namespace App\Services;

use App\Criteria\Favorites\DistinctCriteria;
use App\Repositories\FavoriteRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class FavoriteService
{
    /** @var FavoriteRepository */
    protected $favoriteRepository;

    public function __construct(FavoriteRepository $favoriteRepository)
    {
        $this->favoriteRepository = $favoriteRepository;
    }

    /**
     * Get all favorites
     * @throws RepositoryException
     */
    public function getAll($request)
    {
        $this->favoriteRepository->pushCriteria(new RequestCriteria($request));
        $this->favoriteRepository->pushCriteria(new LimitOffsetCriteria($request));
        $this->favoriteRepository->pushCriteria(new DistinctCriteria());
        return $this->favoriteRepository->all();
    }

    /**
     * Find favorite by ID
     * @throws ModelNotFoundException
     */
    public function findById(int $id): mixed
    {
        $favorite = $this->favoriteRepository->findWithoutFail($id);

        if (empty($favorite)) {
            throw new ModelNotFoundException('Favorite not found');
        }

        return $favorite;
    }

    /**
     * Create a new favorite for authenticated user
     * @throws Exception
     */
    public function create(array $input): mixed
    {
        $input['user_id'] = auth()->id();
        return $this->favoriteRepository->create($input);
    }

    /**
     * Update a favorite
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $input): mixed
    {
        $this->findById($id);

        $input['options'] = $input['options'] ?? [];
        return $this->favoriteRepository->update($input, $id);
    }

    /**
     * Delete favorite by user_id and e_service_id
     * @throws Exception
     */
    public function deleteWhere(array $conditions): bool
    {
        $deleted = $this->favoriteRepository->deleteWhere($conditions);

        if ($deleted < 1) {
            throw new Exception('Favorite not found');
        }

        return true;
    }
}
