<?php

/**
 * File name: EServicesOfCategoriesCriteria.php
 * Last modified: 2021.01.02 at 19:09:36
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Criteria\EServices;

use App\Models\Category;
use Illuminate\Http\Request;
use Prettus\Repository\Contracts\CriteriaInterface;
use Prettus\Repository\Contracts\RepositoryInterface;

/**
 * Class EServicesOfCategoriesCriteria.
 *
 * @package namespace App\Criteria\EServices;
 */
class EServicesOfCategoriesCriteria implements CriteriaInterface
{
    /**
     * @var Request
     */
    private $request;

    /**
     * EServicesOfFieldsCriteria constructor.
     */
    public function __construct(Request $request)
    {
        $this->request = $request;
    }
    /**
     * Apply criteria in query repository
     *
     * @param string              $model
     * @param RepositoryInterface $repository
     *
     * @return mixed
     */
    public function apply($model, RepositoryInterface $repository)
    {
        if (!$this->request->has('category_id') && !$this->request->has('categories')) {
            return $model;
        }

        // If category_id is provided, get services for that category and all its subcategories
        if ($this->request->has('category_id')) {
            $categoryId = $this->request->get('category_id');

            // Get all subcategories of the given category
            $category = Category::find($categoryId);
            $subCategories = $category ? $category->subCategories()->pluck('id')->toArray() : [];

            // Include the category itself and all subcategories
            $categoryIds = array_merge([$categoryId], $subCategories);

            return $model->whereHas('categories', function ($query) use ($categoryIds) {
                $query->whereIn('categories.id', $categoryIds);
            });
        }

        // If categories parameter is provided (multiple category IDs), get services for those categories
        if ($this->request->has('categories')) {
            $categories = $this->request->get('categories');
            if (in_array('0', $categories)) { // means all fields
                return $model;
            }

            return $model->whereHas('categories', function ($query) use ($categories) {
                $query->whereIn('categories.id', $categories);
            });
        }

        return $model;
    }
}
