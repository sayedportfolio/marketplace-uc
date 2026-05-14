<?php

namespace App\Services;

use App\Models\Address;
use App\Notifications\NewBooking;
use App\Notifications\StatusChangedBooking;
use App\Repositories\AddressRepository;
use App\Repositories\BookingRepository;
use App\Repositories\BookingStatusRepository;
use App\Repositories\CouponRepository;
use App\Repositories\EServiceRepository;
use App\Repositories\EProviderRepository;
use App\Repositories\OptionRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\PaymentStatusRepository;
use App\Repositories\TaxRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Prettus\Repository\Exceptions\RepositoryException;
use Prettus\Validator\Exceptions\ValidatorException;

class BookingService
{
    /**
     * @var BookingRepository
     */
    protected $bookingRepository;

    /**
     * @var AddressRepository
     */
    protected $addressRepository;

    /**
     * @var EServiceRepository
     */
    protected $eServiceRepository;

    /**
     * @var EProviderRepository
     */
    protected $eProviderRepository;

    /**
     * @var CouponRepository
     */
    protected $couponRepository;

    /**
     * @var OptionRepository
     */
    protected $optionRepository;

    /**
     * @var BookingStatusRepository
     */
    protected $bookingStatusRepository;

    /**
     * @var TaxRepository
     */
    protected $taxRepository;

    /**
     * @var PaymentRepository
     */
    protected $paymentRepository;

    /**
     * @var PaymentStatusRepository
     */
    protected $paymentStatusRepository;

    /**
     * BookingService constructor.
     */
    public function __construct(
        BookingRepository $bookingRepository,
        AddressRepository $addressRepository,
        EServiceRepository $eServiceRepository,
        EProviderRepository $eProviderRepository,
        CouponRepository $couponRepository,
        OptionRepository $optionRepository,
        BookingStatusRepository $bookingStatusRepository,
        TaxRepository $taxRepository,
        PaymentRepository $paymentRepository,
        PaymentStatusRepository $paymentStatusRepository
    ) {
        $this->bookingRepository = $bookingRepository;
        $this->addressRepository = $addressRepository;
        $this->eServiceRepository = $eServiceRepository;
        $this->eProviderRepository = $eProviderRepository;
        $this->couponRepository = $couponRepository;
        $this->optionRepository = $optionRepository;
        $this->bookingStatusRepository = $bookingStatusRepository;
        $this->taxRepository = $taxRepository;
        $this->paymentRepository = $paymentRepository;
        $this->paymentStatusRepository = $paymentStatusRepository;
    }

    /**
     * Get all bookings for authenticated user
     * @param $request
     * @return mixed
     * @throws RepositoryException
     */
    public function getAllUserBookings($request)
    {
        $this->bookingRepository->pushCriteria(new \Prettus\Repository\Criteria\RequestCriteria($request));
        $this->bookingRepository->pushCriteria(new \App\Criteria\Bookings\BookingsOfUserCriteria(auth()->id()));
        $this->bookingRepository->pushCriteria(new \InfyOm\Generator\Criteria\LimitOffsetCriteria($request));

        return $this->bookingRepository->all();
    }

    /**
     * Get booking by id
     * @param int $id
     * @param $request
     * @return mixed
     * @throws RepositoryException
     * @throws ModelNotFoundException
     */
    public function getBookingById(int $id, $request)
    {
        $this->bookingRepository->pushCriteria(new \Prettus\Repository\Criteria\RequestCriteria($request));
        $this->bookingRepository->pushCriteria(new \InfyOm\Generator\Criteria\LimitOffsetCriteria($request));

        $booking = $this->bookingRepository->findWithoutFail($id);

        if (empty($booking)) {
            throw new ModelNotFoundException('Booking not found');
        }

        return $booking;
    }

    /**
     * Create new booking
     * @param array $input
     * @return mixed
     * @throws ValidationException
     * @throws ValidatorException
     * @throws ModelNotFoundException
     */
    public function createBooking(array $input)
    {
        // Validate address fields
        validator($input, [
            'address.address' => Address::$rules['address'],
            'address.longitude' => Address::$rules['longitude'],
            'address.latitude' => Address::$rules['latitude'],
        ])->validate();

        // Create or update address
        $address = $this->addressRepository->updateOrCreate(
            ['address' => $input['address']['address']],
            $input['address']
        );

        if (empty($address)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator', __('lang.address')]));
        }

        $input['address'] = $address;

        // Load related data
        $eService = $this->eServiceRepository->find($input['e_service']);
        $eProvider = $eService->eProvider;
        $taxes = $eProvider->taxes;

        $input['e_provider'] = $eProvider;
        $input['taxes'] = $taxes;
        $input['e_service'] = $eService;

        // Load selected options
        if (isset($input['options'])) {
            $input['options'] = $this->optionRepository->findWhereIn('id', $input['options']);
        }

        // Set default booking status
        $input['booking_status_id'] = $this->bookingStatusRepository->find(1)->id;

        // Load coupon if present
        if (isset($input['coupon_id'])) {
            $input['coupon'] = $this->couponRepository->find($input['coupon_id']);
        }

        // Create booking
        $booking = $this->bookingRepository->create($input);

        // Send notification to provider
        Notification::send($eProvider->users, new NewBooking($booking));

        return $booking;
    }

    /**
     * Update existing booking
     * @param int $id
     * @param array $input
     * @return mixed
     * @throws ModelNotFoundException
     * @throws ValidatorException
     */
    public function updateBooking(int $id, array $input)
    {
        $oldBooking = $this->bookingRepository->findWithoutFail($id);

        if (empty($oldBooking)) {
            throw new ModelNotFoundException('Booking not found');
        }

        $booking = $this->bookingRepository->update($input, $id);

        // Send notification if status changed
        if (isset($input['booking_status_id']) && $input['booking_status_id'] != $oldBooking->booking_status_id) {
            if ($booking->bookingStatus->order < 40) {
                Notification::send([$booking->user], new StatusChangedBooking($booking));
            } else {
                Notification::send($booking->e_provider->users, new StatusChangedBooking($booking));
            }
        }

        return $booking;
    }
}
