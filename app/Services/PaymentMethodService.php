<?php

namespace App\Services;

use App\Repositories\PaymentMethodRepository;
use App\Repositories\PaymentStatusRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class PaymentMethodService
{
    /** @var PaymentMethodRepository */
    protected $paymentMethodRepository;

    /** @var PaymentStatusRepository */
    protected $paymentStatusRepository;

    public function __construct(
        PaymentMethodRepository $paymentMethodRepository,
        PaymentStatusRepository $paymentStatusRepository
    ) {
        $this->paymentMethodRepository = $paymentMethodRepository;
        $this->paymentStatusRepository = $paymentStatusRepository;
    }

    /** @throws RepositoryException */
    public function getAllMethods($request)
    {
        $this->paymentMethodRepository->pushCriteria(new RequestCriteria($request));
        $this->paymentMethodRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->paymentMethodRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findMethodById(int $id): mixed
    {
        $method = $this->paymentMethodRepository->findWithoutFail($id);
        if (empty($method)) {
            throw new ModelNotFoundException('Payment Method not found');
        }
        return $method;
    }

    /** @throws RepositoryException */
    public function getAllStatuses($request)
    {
        $this->paymentStatusRepository->pushCriteria(new RequestCriteria($request));
        $this->paymentStatusRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->paymentStatusRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findStatusById(int $id): mixed
    {
        $status = $this->paymentStatusRepository->findWithoutFail($id);
        if (empty($status)) {
            throw new ModelNotFoundException('Payment Status not found');
        }
        return $status;
    }
}
