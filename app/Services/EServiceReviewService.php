<?php

namespace App\Services;

use App\Criteria\EServiceReviews\EServiceReviewsOfUserCriteria;
use App\Models\EServiceReview;
use App\Repositories\EServiceReviewRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class EServiceReviewService
{
    /** @var EServiceReviewRepository */
    protected $eServiceReviewRepository;

    public function __construct(EServiceReviewRepository $eServiceReviewRepository)
    {
        $this->eServiceReviewRepository = $eServiceReviewRepository;
    }

    /**
     * Get all reviews with optional user scoping
     * @throws RepositoryException
     */
    public function getAll($request)
    {
        // Handle e_provider_id search by joining with e_services
        if ($request->has('search') && $request->has('searchFields')) {
            $searchFields = $request->get('searchFields');
            $search = $request->get('search');
            if (strpos($searchFields, 'e_provider_id') !== false) {
                return EServiceReview::whereHas('eService', function ($query) use ($search) {
                    $query->where('e_provider_id', $search);
                })->with(['user', 'eService'])->get();
            }
        }

        $this->eServiceReviewRepository->pushCriteria(new RequestCriteria($request));
        if (auth()->check()) {
            $this->eServiceReviewRepository->pushCriteria(new EServiceReviewsOfUserCriteria(auth()->id()));
        }
        $this->eServiceReviewRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->eServiceReviewRepository->all();
    }

    /**
     * Find review by ID
     * @throws RepositoryException|ModelNotFoundException
     */
    public function findById(int $id, $request): mixed
    {
        $this->eServiceReviewRepository->pushCriteria(new RequestCriteria($request));
        $this->eServiceReviewRepository->pushCriteria(new LimitOffsetCriteria($request));

        $review = $this->eServiceReviewRepository->findWithoutFail($id);

        if (empty($review)) {
            throw new ModelNotFoundException(__('lang.not_found', ['operator' => __('lang.e_service_review')]));
        }

        return $review;
    }

    /**
     * Create or update a review
     * @throws Exception
     */
    public function createOrUpdate(array $uniqueInput, array $otherInput): mixed
    {
        return $this->eServiceReviewRepository->updateOrCreate($uniqueInput, $otherInput);
    }

    /**
     * Add provider reply to a review
     * @throws ModelNotFoundException|Exception
     */
    public function addReply(int $id, string $reply): EServiceReview
    {
        $review = $this->eServiceReviewRepository->findWithoutFail($id);

        if (empty($review)) {
            throw new ModelNotFoundException('Review not found');
        }

        $user = auth()->user();
        $provider = $user->eProviders()->first();

        if (!$provider) {
            throw new ModelNotFoundException('Provider profile not found');
        }

        if ($review->eService->e_provider_id != $provider->id) {
            throw new Exception('Unauthorized to reply to this review', 403);
        }

        $review->update(['reply' => $reply, 'replied_at' => now()]);

        return $review->fresh();
    }
}
