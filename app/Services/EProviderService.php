<?php

namespace App\Services;

use App\Criteria\EProviders\AcceptedCriteria;
use App\Criteria\EProviders\EProvidersOfUserCriteria;
use App\Models\EProvider;
use App\Repositories\EProviderRepository;
use App\Repositories\UploadRepository;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class EProviderService
{
    /** @var EProviderRepository */
    protected $eProviderRepository;

    /** @var UploadRepository */
    protected $uploadRepository;

    public function __construct(EProviderRepository $eProviderRepository, UploadRepository $uploadRepository)
    {
        $this->eProviderRepository = $eProviderRepository;
        $this->uploadRepository = $uploadRepository;
    }

    /**
     * Get all accepted providers
     * @throws RepositoryException
     */
    public function getAllAccepted($request)
    {
        $this->eProviderRepository->pushCriteria(new RequestCriteria($request));
        $this->eProviderRepository->pushCriteria(new AcceptedCriteria());
        $this->eProviderRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->eProviderRepository->all();
    }

    /**
     * Get authenticated user's provider profile
     * @throws ModelNotFoundException
     */
    public function getAuthProvider(): EProvider
    {
        $user = auth()->user();
        if (!$user) {
            throw new Exception('Unauthenticated', 401);
        }

        $eProvider = EProvider::whereHas('users', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->first();

        if (!$eProvider) {
            throw new ModelNotFoundException('Provider profile not found');
        }

        return $eProvider;
    }

    /**
     * Update authenticated user's provider profile
     * @throws RepositoryException
     */
    public function updateAuthProvider(array $data): EProvider
    {
        $eProvider = $this->getAuthProvider();

        $eProvider->update($data);

        if (isset($data['image']) && is_array($data['image'])) {
            if ($eProvider->hasMedia('image')) {
                $eProvider->getMedia('image')->each->delete();
            }
            foreach ($data['image'] as $fileUuid) {
                $cacheUpload = $this->uploadRepository->getByUuid($fileUuid);
                if ($cacheUpload && $cacheUpload->hasMedia('image')) {
                    $mediaItem = $cacheUpload->getMedia('image')->first();
                    if ($mediaItem) {
                        $mediaItem->copy($eProvider, 'image');
                    }
                }
            }
        }

        return $eProvider->fresh();
    }

    /**
     * Upload image for authenticated user's provider
     */
    public function uploadAuthProviderImage($imageFile): EProvider
    {
        $eProvider = $this->getAuthProvider();

        if ($eProvider->hasMedia('image')) {
            $eProvider->getMedia('image')->each->delete();
        }

        $eProvider->addMedia($imageFile)->toMediaCollection('image');

        return $eProvider->fresh();
    }

    /**
     * Get provider by ID (accepted only)
     * @throws RepositoryException
     */
    public function getById($id, $request): array
    {
        $this->eProviderRepository->pushCriteria(new RequestCriteria($request));
        $this->eProviderRepository->pushCriteria(new AcceptedCriteria());
        $this->eProviderRepository->pushCriteria(new LimitOffsetCriteria($request));

        $eProvider = $this->eProviderRepository->findWithoutFail($id);

        if (empty($eProvider)) {
            throw new ModelNotFoundException('EProvider not found');
        }

        return $this->orderAvailabilityHours($eProvider);
    }

    /**
     * Create a new provider
     * @throws Exception
     */
    public function create(array $input): EProvider
    {
        if (auth()->user()->hasAnyRole(['provider', 'customer'])) {
            $input['users'] = [auth()->id()];
            $input['verification_status'] = 'pending';
            $input['featured'] = 0;
            $input['available'] = 1;
        }

        $eProvider = $this->eProviderRepository->create($input);

        if (empty($eProvider)) {
            throw new Exception('E Provider not created');
        }

        $this->syncImages($eProvider, $input);

        return $eProvider;
    }

    /**
     * Update a provider
     * @throws RepositoryException|Exception
     */
    public function update($id, array $input): EProvider
    {
        // Resolve 'me' to actual provider id
        if ($id === 'me') {
            $eProvider = auth()->user()->eProviders()->first();
            if (!$eProvider) {
                throw new ModelNotFoundException('Provider profile not found');
            }
            $id = $eProvider->id;
        }

        $this->eProviderRepository->pushCriteria(new EProvidersOfUserCriteria(auth()->id()));
        $eProvider = $this->eProviderRepository->findWithoutFail($id);

        if (empty($eProvider)) {
            throw new ModelNotFoundException('E Provider not found');
        }

        if (isset($input['available']) && $input['available'] === true) {
            if ($eProvider->verification_status !== 'approved') {
                throw new Exception('Cannot make provider available until approved by admin');
            }
        }

        $eProvider = $this->eProviderRepository->update($input, $id);

        if (empty($eProvider)) {
            throw new ModelNotFoundException('E Provider not found');
        }

        if (isset($input['image']) && is_array($input['image'])) {
            if ($eProvider->hasMedia('image')) {
                $eProvider->getMedia('image')->each->delete();
            }
            $this->syncImages($eProvider, $input);
        }

        return $eProvider;
    }

    /**
     * Delete a provider
     * @throws RepositoryException
     */
    public function delete(int $id): EProvider
    {
        $this->eProviderRepository->pushCriteria(new EProvidersOfUserCriteria(auth()->id()));
        $eProvider = $this->eProviderRepository->findWithoutFail($id);

        if (empty($eProvider)) {
            throw new ModelNotFoundException('E Provider not found');
        }

        $this->eProviderRepository->delete($id);

        return $eProvider;
    }

    /**
     * Sync images from upload cache to model
     */
    private function syncImages(EProvider $eProvider, array $input): void
    {
        if (!isset($input['image']) || !is_array($input['image'])) {
            return;
        }

        foreach ($input['image'] as $fileUuid) {
            $cacheUpload = $this->uploadRepository->getByUuid($fileUuid);
            if ($cacheUpload && $cacheUpload->hasMedia('image')) {
                $mediaItem = $cacheUpload->getMedia('image')->first();
                if ($mediaItem) {
                    $mediaItem->copy($eProvider, 'image');
                }
            }
        }
    }

    /**
     * Sort availability hours by day of week
     */
    private function orderAvailabilityHours($eProvider): array
    {
        $array = $eProvider->toArray();
        if (isset($array['availability_hours'])) {
            $availabilityHours = collect($array['availability_hours']);
            $availabilityHours = $availabilityHours->sortBy(function ($item) {
                return Carbon::createFromIsoFormat('dddd', $item['day'])->dayOfWeek;
            });
            $array['availability_hours'] = array_values($availabilityHours->toArray());
        }
        return $array;
    }
}

