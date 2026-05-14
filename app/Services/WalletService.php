<?php

namespace App\Services;

use App\Criteria\Wallets\CurrentCurrencyWalletsCriteria;
use App\Criteria\Wallets\EnabledCriteria;
use App\Criteria\Wallets\WalletsOfUserCriteria;
use App\Models\Wallet;
use App\Repositories\CurrencyRepository;
use App\Repositories\WalletRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class WalletService
{
    /** @var WalletRepository */
    protected $walletRepository;

    /** @var CurrencyRepository */
    protected $currencyRepository;

    public function __construct(WalletRepository $walletRepository, CurrencyRepository $currencyRepository)
    {
        $this->walletRepository = $walletRepository;
        $this->currencyRepository = $currencyRepository;
    }

    /**
     * Get all wallets for authenticated user
     * @throws RepositoryException
     */
    public function getUserWallets($request)
    {
        $this->walletRepository->pushCriteria(new RequestCriteria($request));
        $this->walletRepository->pushCriteria(new EnabledCriteria());
        $this->walletRepository->pushCriteria(new WalletsOfUserCriteria(auth()->id()));
        $this->walletRepository->pushCriteria(new CurrentCurrencyWalletsCriteria());
        $this->walletRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->walletRepository->orderBy('wallets.balance', 'desc')->all();
    }

    /**
     * Create a new wallet for authenticated user
     * @throws Exception
     */
    public function createWallet(string $name): Wallet
    {
        $currency = $this->currencyRepository->findWithoutFail(setting('default_currency_id'));

        if (empty($currency)) {
            throw new Exception('Default Currency not found');
        }

        return $this->walletRepository->create([
            'name' => $name,
            'currency' => $currency,
            'user_id' => auth()->id(),
            'balance' => 0,
            'enabled' => 1,
        ]);
    }

    /**
     * Update wallet name
     * @throws RepositoryException|ModelNotFoundException
     */
    public function updateWallet(int $id, string $name): Wallet
    {
        $this->walletRepository->pushCriteria(new EnabledCriteria());
        $this->walletRepository->pushCriteria(new WalletsOfUserCriteria(auth()->id()));

        $wallet = $this->walletRepository->findWithoutFail($id);

        if (empty($wallet)) {
            throw new ModelNotFoundException('Wallet not found');
        }

        return $this->walletRepository->update(['name' => $name], $id);
    }

    /**
     * Delete a wallet
     * @throws RepositoryException|ModelNotFoundException|Exception
     */
    public function deleteWallet(int $id): void
    {
        $this->walletRepository->pushCriteria(new EnabledCriteria());
        $this->walletRepository->pushCriteria(new WalletsOfUserCriteria(auth()->id()));

        $wallet = $this->walletRepository->findWithoutFail($id);

        if (empty($wallet)) {
            throw new ModelNotFoundException('Wallet not found');
        }

        if ($this->walletRepository->delete($id) < 1) {
            throw new Exception('Wallet not deleted');
        }
    }
}
