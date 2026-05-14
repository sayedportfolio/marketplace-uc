<?php

namespace App\Services;

use App\Criteria\Wallets\WalletTransactionsOfUserCriteria;
use App\Repositories\WalletTransactionRepository;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class WalletTransactionService
{
    /** @var WalletTransactionRepository */
    protected $walletTransactionRepository;

    public function __construct(WalletTransactionRepository $walletTransactionRepository)
    {
        $this->walletTransactionRepository = $walletTransactionRepository;
    }

    /**
     * Get all wallet transactions for authenticated user
     * @throws RepositoryException
     */
    public function getUserTransactions($request)
    {
        $this->walletTransactionRepository->pushCriteria(new RequestCriteria($request));
        $this->walletTransactionRepository->pushCriteria(new WalletTransactionsOfUserCriteria(auth()->id()));
        $this->walletTransactionRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->walletTransactionRepository->orderBy('wallet_transactions.created_at', 'desc')->all();
    }
}
