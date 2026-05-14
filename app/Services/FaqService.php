<?php

namespace App\Services;

use App\Repositories\FaqCategoryRepository;
use App\Repositories\FaqRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class FaqService
{
    /** @var FaqRepository */
    protected $faqRepository;

    /** @var FaqCategoryRepository */
    protected $faqCategoryRepository;

    public function __construct(FaqRepository $faqRepository, FaqCategoryRepository $faqCategoryRepository)
    {
        $this->faqRepository = $faqRepository;
        $this->faqCategoryRepository = $faqCategoryRepository;
    }

    /** @throws RepositoryException */
    public function getAllFaqs($request)
    {
        $this->faqRepository->pushCriteria(new RequestCriteria($request));
        $this->faqRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->faqRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findFaqById(int $id): mixed
    {
        $faq = $this->faqRepository->findWithoutFail($id);
        if (empty($faq)) {
            throw new ModelNotFoundException('Faq not found');
        }
        return $faq;
    }

    /** @throws RepositoryException */
    public function getAllFaqCategories($request)
    {
        $this->faqCategoryRepository->pushCriteria(new RequestCriteria($request));
        $this->faqCategoryRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->faqCategoryRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findFaqCategoryById(int $id): mixed
    {
        $faqCategory = $this->faqCategoryRepository->findWithoutFail($id);
        if (empty($faqCategory)) {
            throw new ModelNotFoundException('Faq Category not found');
        }
        return $faqCategory;
    }
}
