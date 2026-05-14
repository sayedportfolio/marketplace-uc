<?php

namespace App\Services;

use App\Repositories\DeliveryAddressRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class DeliveryAddressService
{
    /** @var DeliveryAddressRepository */
    protected $deliveryAddressRepository;

    public function __construct(DeliveryAddressRepository $deliveryAddressRepository)
    {
        $this->deliveryAddressRepository = $deliveryAddressRepository;
    }

    /** @throws RepositoryException */
    public function getAll($request)
    {
        $this->deliveryAddressRepository->pushCriteria(new RequestCriteria($request));
        $this->deliveryAddressRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->deliveryAddressRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findById(int $id): mixed
    {
        $address = $this->deliveryAddressRepository->findWithoutFail($id);
        if (empty($address)) {
            throw new ModelNotFoundException('Delivery Address not found');
        }
        return $address;
    }

    /** @throws \Exception */
    public function createOrUpdate(array $uniqueInput, array $otherInput): mixed
    {
        return $this->deliveryAddressRepository->updateOrCreate($uniqueInput, $otherInput);
    }

    /** @throws ModelNotFoundException */
    public function update(int $id, array $input): mixed
    {
        $address = $this->findById($id);

        if (isset($input['is_default']) && $input['is_default'] == true) {
            $this->deliveryAddressRepository->initIsDefault($input['user_id']);
        }

        return $this->deliveryAddressRepository->update($input, $id);
    }

    /** @throws ModelNotFoundException */
    public function delete(int $id): mixed
    {
        $address = $this->findById($id);
        $this->deliveryAddressRepository->delete($id);
        return $address;
    }
}
