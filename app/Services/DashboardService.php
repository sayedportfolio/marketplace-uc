<?php

namespace App\Services;

use App\Criteria\Bookings\BookingsOfUserCriteria;
use App\Criteria\Earnings\EarningOfUserCriteria;
use App\Criteria\EProviders\EProvidersOfUserCriteria;
use App\Criteria\EServices\EServicesOfUserCriteria;
use App\Repositories\BookingRepository;
use App\Repositories\EarningRepository;
use App\Repositories\EProviderRepository;
use App\Repositories\EServiceRepository;
use Prettus\Repository\Exceptions\RepositoryException;

class DashboardService
{
    /** @var BookingRepository */
    protected $bookingRepository;

    /** @var EProviderRepository */
    protected $eProviderRepository;

    /** @var EServiceRepository */
    protected $eServiceRepository;

    /** @var EarningRepository */
    protected $earningRepository;

    public function __construct(
        BookingRepository $bookingRepository,
        EarningRepository $earningRepository,
        EProviderRepository $eProviderRepository,
        EServiceRepository $eServiceRepository
    ) {
        $this->bookingRepository = $bookingRepository;
        $this->earningRepository = $earningRepository;
        $this->eProviderRepository = $eProviderRepository;
        $this->eServiceRepository = $eServiceRepository;
    }

    /**
     * Get provider dashboard statistics
     * @throws RepositoryException
     */
    public function getProviderStatistics(int $userId): array
    {
        $statistics = [];

        $this->earningRepository->pushCriteria(new EarningOfUserCriteria($userId));
        $statistics[] = ['description' => 'total_earning', 'value' => $this->earningRepository->all()->sum('e_provider_earning')];

        $this->bookingRepository->pushCriteria(new BookingsOfUserCriteria($userId));
        $statistics[] = ['description' => 'total_bookings', 'value' => $this->bookingRepository->all('bookings.id')->count()];

        $this->eProviderRepository->pushCriteria(new EProvidersOfUserCriteria($userId));
        $statistics[] = ['description' => 'total_e_providers', 'value' => $this->eProviderRepository->all('e_providers.id')->count()];

        $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria($userId));
        $statistics[] = ['description' => 'total_e_services', 'value' => $this->eServiceRepository->all('e_services.id')->count()];

        return $statistics;
    }
}
