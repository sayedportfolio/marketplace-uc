<?php

namespace App\Services;

use App\Criteria\EServices\EServicesOfCategoriesCriteria;
use App\Criteria\EServices\EServicesOfUserCriteria;
use App\Criteria\EServices\NearCriteria;
use App\Repositories\EServiceRepository;
use App\Repositories\UploadRepository;
use App\Repositories\UserRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Nwidart\Modules\Facades\Module;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class EServiceService
{
    /** @var EServiceRepository */
    protected $eServiceRepository;

    /** @var UploadRepository */
    protected $uploadRepository;

    /** @var UserRepository */
    protected $userRepository;

    /** @var CacheService */
    protected $cacheService;

    public function __construct(
        EServiceRepository $eServiceRepository,
        UploadRepository $uploadRepository,
        UserRepository $userRepository,
        CacheService $cacheService
    ) {
        $this->eServiceRepository = $eServiceRepository;
        $this->uploadRepository = $uploadRepository;
        $this->userRepository = $userRepository;
        $this->cacheService = $cacheService;
    }

    /**
     * Get all services with filters, caching, and sorting
     * @throws RepositoryException
     */
    public function getAll($request): array
    {
        $cacheKey = 'services:list:' . md5(json_encode($request->all()));

        return $this->cacheService->remember(
            $cacheKey,
            CacheService::SERVICE_LIST_TTL,
            function () use ($request) {
                $this->eServiceRepository->pushCriteria(new RequestCriteria($request));
                $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria(auth()->id()));
                $this->eServiceRepository->pushCriteria(new NearCriteria($request));
                $this->eServiceRepository->pushCriteria(new EServicesOfCategoriesCriteria($request));
                $eServices = $this->eServiceRepository->all();

                $this->filterAvailable($eServices);
                $this->filterByAvailableProvider($request, $eServices);
                $this->filterBySubscription($eServices);
                $this->sortByRating($request, $eServices);
                $this->applyLimitOffset($request, $eServices);

                return array_values($eServices->toArray());
            }
        );
    }

    /**
     * Find service by ID
     * @throws RepositoryException|ModelNotFoundException
     */
    public function findById(int $id, $request): mixed
    {
        $this->eServiceRepository->pushCriteria(new RequestCriteria($request));
        $this->eServiceRepository->pushCriteria(new LimitOffsetCriteria($request));

        // Optionally login user by api_token
        if ($request->has('api_token')) {
            $user = $this->userRepository->findByField('api_token', $request->input('api_token'))->first();
            if (!empty($user)) {
                auth()->login($user, true);
            }
        }

        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            throw new ModelNotFoundException('EService not found');
        }

        return $eService;
    }

    /**
     * Create a new service
     * @throws Exception
     */
    public function create(array $input): mixed
    {
        $eService = $this->eServiceRepository->create($input);

        if (isset($input['image']) && is_array($input['image'])) {
            foreach ($input['image'] as $fileUuid) {
                $cacheUpload = $this->uploadRepository->getByUuid($fileUuid);
                $mediaItem = $cacheUpload->getMedia('image')->first();
                $mediaItem->copy($eService, 'image');
            }
        }

        $this->cacheService->invalidateAllServiceCaches();

        return $eService;
    }

    /**
     * Update a service
     * @throws RepositoryException|ModelNotFoundException
     */
    public function update(int $id, array $input): mixed
    {
        $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria(auth()->id()));
        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            throw new ModelNotFoundException('E Service not found');
        }

        $input['categories'] = $input['categories'] ?? [];
        $eService = $this->eServiceRepository->update($input, $id);

        if (isset($input['image']) && is_array($input['image'])) {
            if ($eService->hasMedia('image')) {
                $eService->getMedia('image')->each->delete();
            }
            foreach ($input['image'] as $fileUuid) {
                $cacheUpload = $this->uploadRepository->getByUuid($fileUuid);
                $mediaItem = $cacheUpload->getMedia('image')->first();
                $mediaItem->copy($eService, 'image');
            }
        }

        $this->cacheService->invalidateAllServiceCaches();

        return $eService;
    }

    /**
     * Delete a service
     * @throws RepositoryException|ModelNotFoundException
     */
    public function delete(int $id): mixed
    {
        $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria(auth()->id()));
        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            throw new ModelNotFoundException('EService not found');
        }

        $result = $this->eServiceRepository->delete($id);
        $this->cacheService->invalidateAllServiceCaches();

        return $result;
    }

    /**
     * Remove a media item from a service
     */
    public function removeMedia(int $serviceId, string $collection): void
    {
        try {
            $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria(auth()->id()));
            $eService = $this->eServiceRepository->findWithoutFail($serviceId);
            if ($eService && $eService->hasMedia($collection)) {
                $eService->getFirstMedia($collection)->delete();
            }
        } catch (Exception $e) {
            Log::error($e->getMessage());
        }
    }

    /**
     * Upload images for a service
     * @throws RepositoryException|ModelNotFoundException
     */
    public function uploadImages(int $id, array $files): mixed
    {
        $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria(auth()->id()));
        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            throw new ModelNotFoundException('Service not found');
        }

        foreach ($files as $image) {
            $eService->addMedia($image)->toMediaCollection('image');
        }

        return $eService->fresh();
    }

    private function filterAvailable(Collection &$eServices): void
    {
        $eServices = $eServices->where('available', true);
    }

    private function filterByAvailableProvider($request, Collection &$eServices): void
    {
        if ($request->has('available_e_provider')) {
            $eServices = $eServices->filter(fn($el) => $el->eProvider->available);
        }
    }

    private function filterBySubscription(Collection &$eServices): void
    {
        if (Module::isActivated('Subscription')) {
            $eServices = $eServices->filter(fn($el) => $el->eProvider->hasValidSubscription && $el->eProvider->verification_status === 'approved');
        } else {
            $eServices = $eServices->filter(fn($el) => $el->eProvider->verification_status === 'approved');
        }
    }

    private function sortByRating($request, Collection &$eServices): void
    {
        if ($request->has('rating')) {
            $eServices = $eServices->sortBy('rate', SORT_REGULAR, true);
        }
    }

    private function applyLimitOffset($request, Collection &$eServices): void
    {
        if ($request->has('offset')) {
            $eServices = $eServices->skip($request->get('offset'));
        }
        if ($request->has('limit')) {
            $eServices = $eServices->take($request->get('limit'));
        }
    }
}

