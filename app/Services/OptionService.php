<?php

namespace App\Services;

use App\Criteria\Options\OptionsOfUserCriteria;
use App\Repositories\OptionGroupRepository;
use App\Repositories\OptionRepository;
use App\Repositories\UploadRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class OptionService
{
    /** @var OptionRepository */
    protected $optionRepository;

    /** @var OptionGroupRepository */
    protected $optionGroupRepository;

    /** @var UploadRepository */
    protected $uploadRepository;

    public function __construct(
        OptionRepository $optionRepository,
        OptionGroupRepository $optionGroupRepository,
        UploadRepository $uploadRepository
    ) {
        $this->optionRepository = $optionRepository;
        $this->optionGroupRepository = $optionGroupRepository;
        $this->uploadRepository = $uploadRepository;
    }

    /** @throws RepositoryException */
    public function getAllOptions($request)
    {
        $this->optionRepository->pushCriteria(new RequestCriteria($request));
        $this->optionRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->optionRepository->all();
    }

    /** @throws RepositoryException|ModelNotFoundException */
    public function findOptionById(int $id, $request): mixed
    {
        $this->optionRepository->pushCriteria(new RequestCriteria($request));
        $this->optionRepository->pushCriteria(new LimitOffsetCriteria($request));
        $this->optionRepository->pushCriteria(new OptionsOfUserCriteria(auth()->id()));

        $option = $this->optionRepository->findWithoutFail($id);
        if (empty($option)) {
            throw new ModelNotFoundException('Option not found');
        }
        return $option;
    }

    /** @throws Exception */
    public function createOption(array $input): mixed
    {
        $option = $this->optionRepository->create($input);
        if (isset($input['image']) && $input['image']) {
            $cacheUpload = $this->uploadRepository->getByUuid($input['image']);
            $mediaItem = $cacheUpload->getMedia('image')->first();
            $mediaItem->copy($option, 'image');
        }
        return $option;
    }

    /** @throws RepositoryException|ModelNotFoundException */
    public function updateOption(int $id, array $input): mixed
    {
        $this->optionRepository->pushCriteria(new OptionsOfUserCriteria(auth()->id()));
        $option = $this->optionRepository->findWithoutFail($id);

        if (empty($option)) {
            throw new ModelNotFoundException('Option not found');
        }

        $option = $this->optionRepository->update($input, $id);

        if (isset($input['image']) && $input['image']) {
            $cacheUpload = $this->uploadRepository->getByUuid($input['image']);
            $mediaItem = $cacheUpload->getMedia('image')->first();
            if ($option->hasMedia('image')) {
                $option->getFirstMedia('image')->delete();
            }
            $mediaItem->copy($option, 'image');
        }

        return $option;
    }

    /** @throws RepositoryException|ModelNotFoundException */
    public function deleteOption(int $id): mixed
    {
        $this->optionRepository->pushCriteria(new OptionsOfUserCriteria(auth()->id()));
        $option = $this->optionRepository->findWithoutFail($id);

        if (empty($option)) {
            throw new ModelNotFoundException('Option not found');
        }

        return $this->optionRepository->delete($id);
    }

    /** @throws RepositoryException */
    public function getAllOptionGroups($request)
    {
        $this->optionGroupRepository->pushCriteria(new RequestCriteria($request));
        $this->optionGroupRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->optionGroupRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findOptionGroupById(int $id): mixed
    {
        $optionGroup = $this->optionGroupRepository->findWithoutFail($id);
        if (empty($optionGroup)) {
            throw new ModelNotFoundException('Option Group not found');
        }
        return $optionGroup;
    }
}
