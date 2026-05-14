<?php

namespace App\Services;

use App\Repositories\CurrencyRepository;
use App\Repositories\CustomFieldRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class CurrencyService
{
    /** @var CurrencyRepository */
    protected $currencyRepository;

    /** @var CustomFieldRepository */
    protected $customFieldRepository;

    public function __construct(CurrencyRepository $currencyRepository, CustomFieldRepository $customFieldRepository)
    {
        $this->currencyRepository = $currencyRepository;
        $this->customFieldRepository = $customFieldRepository;
    }

    /** @throws RepositoryException */
    public function getAll($request)
    {
        $this->currencyRepository->pushCriteria(new RequestCriteria($request));
        $this->currencyRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->currencyRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findById(int $id): mixed
    {
        $currency = $this->currencyRepository->findWithoutFail($id);
        if (empty($currency)) {
            throw new ModelNotFoundException('Currency not found');
        }
        return $currency;
    }

    /** @throws Exception */
    public function create(array $input, $request): mixed
    {
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->currencyRepository->model());
        $currency = $this->currencyRepository->create($input);
        $currency->customFieldsValues()->createMany(getCustomFieldsValues($customFields, $request));
        return $currency;
    }

    /** @throws ModelNotFoundException|Exception */
    public function update(int $id, array $input, $request): mixed
    {
        $currency = $this->findById($id);
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->currencyRepository->model());
        $currency = $this->currencyRepository->update($input, $id);
        foreach (getCustomFieldsValues($customFields, $request) as $value) {
            $currency->customFieldsValues()->updateOrCreate(['custom_field_id' => $value['custom_field_id']], $value);
        }
        return $currency;
    }

    /** @throws ModelNotFoundException */
    public function delete(int $id): mixed
    {
        $this->findById($id);
        return $this->currencyRepository->delete($id);
    }
}
