<?php

namespace App\Services;

use App\Repositories\AddressRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Prettus\Repository\Exceptions\RepositoryException;

class AddressService
{
    /**
     * @var AddressRepository
     */
    protected $addressRepository;

    /**
     * AddressService constructor.
     * @param AddressRepository $addressRepository
     */
    public function __construct(AddressRepository $addressRepository)
    {
        $this->addressRepository = $addressRepository;
    }

    /**
     * Get all addresses for authenticated user
     * @param $request
     * @return mixed
     * @throws RepositoryException
     */
    public function getAllUserAddresses($request)
    {
        $this->applyCommonCriteria($request);

        $addresses = $this->addressRepository->all();

        return $addresses;
    }

    /**
     * Get single address by id for authenticated user
     * @param int $id
     * @param $request
     * @return mixed
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function getUserAddressById(int $id, $request)
    {
        $this->applyCommonCriteria($request);

        $address = $this->addressRepository->findWithoutFail($id);

        if (empty($address)) {
            throw new ModelNotFoundException('Address not found');
        }

        return $address;
    }

    /**
     * Create new address
     * @param array $data
     * @return mixed
     */
    public function createAddress(array $data)
    {
        $data['user_id'] = auth()->id();

        return $this->addressRepository->create($data);
    }

    /**
     * Update existing address
     * @param int $id
     * @param array $data
     * @return mixed
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function updateAddress(int $id, array $data)
    {
        $address = $this->getUserAddressById($id, request());

        $data['user_id'] = $address->user_id;

        return $this->addressRepository->update($data, $id);
    }

    /**
     * Delete address
     * @param int $id
     * @return bool|null
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function deleteAddress(int $id)
    {
        $address = $this->getUserAddressById($id, request());

        return $this->addressRepository->delete($id);
    }

    /**
     * Apply common criteria for all address queries
     * @param $request
     * @throws RepositoryException
     */
    protected function applyCommonCriteria($request)
    {
        $this->addressRepository->pushCriteria(new \App\Criteria\Addresses\AddressesOfUserCriteria(auth()->id()));
        $this->addressRepository->pushCriteria(new \Prettus\Repository\Criteria\RequestCriteria($request));
        $this->addressRepository->pushCriteria(new \InfyOm\Generator\Criteria\LimitOffsetCriteria($request));
    }
}
