<?php

namespace App\Services;

use App\Repositories\BookingStatusRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Prettus\Repository\Exceptions\RepositoryException;

class BookingStatusService
{
    /**
     * @var BookingStatusRepository
     */
    protected $bookingStatusRepository;

    /**
     * BookingStatusService constructor.
     * @param BookingStatusRepository $bookingStatusRepository
     */
    public function __construct(BookingStatusRepository $bookingStatusRepository)
    {
        $this->bookingStatusRepository = $bookingStatusRepository;
    }

    /**
     * Get all booking statuses
     * @param $request
     * @return mixed
     * @throws RepositoryException
     */
    public function getAllBookingStatuses($request)
    {
        $this->bookingStatusRepository->pushCriteria(new \Prettus\Repository\Criteria\RequestCriteria($request));
        $this->bookingStatusRepository->pushCriteria(new \InfyOm\Generator\Criteria\LimitOffsetCriteria($request));

        return $this->bookingStatusRepository->all();
    }

    /**
     * Get booking status by id
     * @param int $id
     * @return mixed
     * @throws ModelNotFoundException
     */
    public function getBookingStatusById(int $id)
    {
        $bookingStatus = $this->bookingStatusRepository->findWithoutFail($id);

        if (empty($bookingStatus)) {
            throw new ModelNotFoundException('Booking Status not found');
        }

        return $bookingStatus;
    }
}
