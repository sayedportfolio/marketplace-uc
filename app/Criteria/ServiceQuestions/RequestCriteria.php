<?php

namespace App\Criteria\ServiceQuestions;

use Illuminate\Http\Request;
use Prettus\Repository\Contracts\CriteriaInterface;
use Prettus\Repository\Contracts\RepositoryInterface;

class RequestCriteria implements CriteriaInterface
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Apply criteria in query repository
     *
     * @param string $model
     * @param RepositoryInterface $repository
     *
     * @return mixed
     */
    public function apply($model, RepositoryInterface $repository)
    {
        if ($this->request->has('e_service_id')) {
            $model = $model->where('e_service_id', $this->request->get('e_service_id'));
        }

        if ($this->request->has('type')) {
            $model = $model->where('type', $this->request->get('type'));
        }

        if ($this->request->has('required')) {
            $model = $model->where('required', $this->request->get('required'));
        }

        if ($this->request->has('search')) {
            $search = $this->request->get('search');
            $model = $model->where('question', 'like', "%$search%");
        }

        if ($this->request->has('order')) {
            $order = $this->request->get('order', 'asc');
            $model = $model->orderBy('order', $order);
        }

        return $model;
    }
}
