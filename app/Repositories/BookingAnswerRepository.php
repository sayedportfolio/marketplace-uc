<?php

namespace App\Repositories;

use App\Models\BookingAnswer;
use App\Repositories\BaseRepository;
use Prettus\Repository\Criteria\RequestCriteria;

/**
 * Class BookingAnswerRepository
 * @package App\Repositories
 * @version February 22, 2026
 */
class BookingAnswerRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'booking_id',
        'service_question_id',
        'answer'
    ];

    /**
     * Return searchable fields
     *
     * @return array
     */
    public function getFieldsSearchable()
    {
        return $this->fieldSearchable;
    }

    /**
     * Configure the Model
     *
     * @return string
     */
    public function model()
    {
        return BookingAnswer::class;
    }

    /**
     * Boot up the repository, pushing criteria
     */
    public function boot()
    {
        $this->pushCriteria(app(RequestCriteria::class));
    }

    /**
     * Get answers for a specific booking
     *
     * @param int $bookingId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getByBooking($bookingId)
    {
        return $this->model->where('booking_id', $bookingId)
            ->with('serviceQuestion')
            ->get();
    }

    /**
     * Save or update answers for a booking
     *
     * @param int $bookingId
     * @param array $answers
     * @return array
     */
    public function saveAnswers($bookingId, array $answers)
    {
        $savedAnswers = [];

        foreach ($answers as $questionId => $answer) {
            $savedAnswers[] = $this->updateOrCreate(
                ['booking_id' => $bookingId, 'service_question_id' => $questionId],
                ['answer' => is_array($answer) ? json_encode($answer) : $answer]
            );
        }

        return $savedAnswers;
    }

    /**
     * Delete all answers for a booking
     *
     * @param int $bookingId
     * @return bool
     */
    public function deleteByBooking($bookingId)
    {
        return $this->model->where('booking_id', $bookingId)->delete();
    }
}
