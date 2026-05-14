<?php

namespace App\Services;

use App\Events\BookingChangedEvent;
use App\Notifications\StatusChangedPayment;
use App\Repositories\BookingRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\WalletRepository;
use App\Repositories\WalletTransactionRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Notification;
use Prettus\Repository\Criteria\RequestCriteria;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class PaymentService
{
    /** @var PaymentRepository */
    protected $paymentRepository;

    /** @var BookingRepository */
    protected $bookingRepository;

    /** @var WalletTransactionRepository */
    protected $walletTransactionRepository;

    /** @var WalletRepository */
    protected $walletRepository;

    public function __construct(
        PaymentRepository $paymentRepository,
        BookingRepository $bookingRepository,
        WalletTransactionRepository $walletTransactionRepository,
        WalletRepository $walletRepository
    ) {
        $this->paymentRepository = $paymentRepository;
        $this->bookingRepository = $bookingRepository;
        $this->walletTransactionRepository = $walletTransactionRepository;
        $this->walletRepository = $walletRepository;
    }

    /**
     * Get all payments
     * @throws RepositoryException
     */
    public function getAll($request)
    {
        $this->paymentRepository->pushCriteria(new RequestCriteria($request));
        $this->paymentRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->paymentRepository->all();
    }

    /**
     * Process cash payment for a booking
     * @throws Exception
     */
    public function processCashPayment(int $bookingId): mixed
    {
        $booking = $this->bookingRepository->find($bookingId);

        $paymentData = [
            'amount' => $booking->getTotal(),
            'description' => __('lang.payment_booking_id') . $bookingId,
            'payment_status_id' => 1,
            'user_id' => $booking->user_id,
        ];

        $payment = $this->paymentRepository->create($paymentData);
        $booking = $this->bookingRepository->update(['payment_id' => $payment->id], $bookingId);
        Notification::send($booking->e_provider->users, new StatusChangedPayment($booking));

        return $payment;
    }

    /**
     * Process wallet payment for a booking
     * @throws Exception
     */
    public function processWalletPayment(string $walletId, int $bookingId): mixed
    {
        $booking = $this->bookingRepository->find($bookingId);
        $wallet = $this->walletRepository->find($walletId);

        if ($wallet->currency->code !== setting('default_currency_code')) {
            throw new Exception(__('lang.not_found', ['operator' => __('lang.wallet')]));
        }

        $amount = $booking->getTotal();

        $this->walletTransactionRepository->create([
            'wallet_id' => $walletId,
            'user_id' => auth()->id(),
            'amount' => $amount,
            'description' => __('lang.payment_booking_id') . $bookingId,
            'action' => 'debit',
        ]);

        $payment = $this->paymentRepository->create([
            'amount' => $amount,
            'description' => __('lang.payment_booking_id') . $bookingId,
            'payment_status_id' => 2,
            'user_id' => auth()->id(),
        ]);

        $booking = $this->bookingRepository->update(['payment_id' => $payment->id], $bookingId);
        Notification::send($booking->e_provider->users, new StatusChangedPayment($booking));

        return $payment;
    }

    /**
     * Update payment status
     * @throws Exception
     */
    public function updatePayment(int $id, array $input): mixed
    {
        $payment = $this->paymentRepository->findWithoutFail($id);

        if (empty($payment)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.payment')]));
        }

        $this->paymentRepository->update($input, $id);
        $payment = $this->paymentRepository->with(['paymentMethod', 'paymentStatus'])->find($id);

        Notification::send($payment->booking->user, new StatusChangedPayment($payment->booking));
        event(new BookingChangedEvent($payment->booking->e_provider));

        return $payment;
    }

    /**
     * Get payments grouped by month
     */
    public function getByMonth(): array
    {
        $payments = $this->paymentRepository->orderBy('created_at', 'asc')->all()
            ->map(function ($row) {
                $row['month'] = $row['created_at']->format('M');
                return $row;
            })
            ->groupBy('month')
            ->map(fn($row) => $row->sum('amount'));

        return [array_values($payments->toArray()), array_keys($payments->toArray())];
    }
}
