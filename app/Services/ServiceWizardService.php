<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingAnswer;
use App\Models\ServiceQuestion;
use App\Repositories\AddressRepository;
use App\Repositories\BookingRepository;
use App\Repositories\BookingStatusRepository;
use App\Repositories\EProviderRepository;
use App\Repositories\EServiceRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceWizardService
{
    /** @var BookingRepository */
    protected $bookingRepository;

    /** @var AddressRepository */
    protected $addressRepository;

    /** @var EServiceRepository */
    protected $eServiceRepository;

    /** @var EProviderRepository */
    protected $eProviderRepository;

    /** @var BookingStatusRepository */
    protected $bookingStatusRepository;

    public function __construct(
        BookingRepository $bookingRepository,
        AddressRepository $addressRepository,
        EServiceRepository $eServiceRepository,
        EProviderRepository $eProviderRepository,
        BookingStatusRepository $bookingStatusRepository
    ) {
        $this->bookingRepository = $bookingRepository;
        $this->addressRepository = $addressRepository;
        $this->eServiceRepository = $eServiceRepository;
        $this->eProviderRepository = $eProviderRepository;
        $this->bookingStatusRepository = $bookingStatusRepository;
    }

    /**
     * Get visible questions for a service (with dependency evaluation)
     */
    public function getQuestions(int $serviceId, array $currentAnswers = []): mixed
    {
        $dependencyService = app(QuestionDependencyService::class);
        $questions = $dependencyService->getVisibleQuestions($serviceId, $currentAnswers);

        return $questions->map(function ($question) {
            if (in_array($question->type, ['select', 'multiselect', 'radio', 'checkbox']) && $question->options) {
                $question->options = json_decode($question->options, true);
            }
            $question->has_dependency = $question->hasDependency();
            if ($question->has_dependency) {
                $question->depends_on = [
                    'question_id' => $question->depends_on_question_id,
                    'answer' => $question->depends_on_answer,
                    'logic' => $question->dependency_logic,
                ];
            }
            return $question;
        });
    }

    /**
     * Submit answers and create booking
     * @throws ModelNotFoundException|ValidationException|Exception
     */
    public function submitAnswers(int $serviceId, array $answers, array $bookingData): Booking
    {
        DB::beginTransaction();
        try {
            $eService = $this->eServiceRepository->find($serviceId);
            if (empty($eService)) {
                throw new ModelNotFoundException('Service not found');
            }

            // Validate answers
            foreach ($answers as $questionId => $answer) {
                $question = ServiceQuestion::find($questionId);
                if (!$question || $question->e_service_id != $serviceId) {
                    throw new Exception("Invalid question ID: {$questionId}");
                }
                if ($question->required && empty($answer)) {
                    throw new Exception("Required question not answered: {$question->question}");
                }
                $this->validateAnswerFormat($question, $answer);
            }

            // Create address
            $address = $this->addressRepository->updateOrCreate(
                ['address' => $bookingData['address']['address']],
                $bookingData['address']
            );
            if (empty($address)) {
                throw new Exception('Failed to create address');
            }

            $eProvider = $eService->eProvider;
            $bookingStatus = $this->bookingStatusRepository->find(1) ?? $this->bookingStatusRepository->first();

            $booking = $this->bookingRepository->create([
                'e_service' => $eService,
                'e_provider' => $eProvider,
                'address' => $address,
                'taxes' => $eProvider->taxes,
                'booking_status_id' => $bookingStatus->id,
                'user_id' => auth()->id(),
                'booking_at' => $bookingData['booking_at'],
                'hint' => $bookingData['hint'] ?? null,
                'quantity' => $bookingData['quantity'] ?? 1,
                'options' => $bookingData['options'] ?? null,
                'coupon_id' => $bookingData['coupon_id'] ?? null,
            ]);

            foreach ($answers as $questionId => $answer) {
                BookingAnswer::create([
                    'booking_id' => $booking->id,
                    'service_question_id' => $questionId,
                    'answer' => is_array($answer) ? json_encode($answer) : $answer,
                ]);
            }

            DB::commit();
            return $booking->load(['answers.serviceQuestion']);
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get booking details with wizard answers
     * @throws ModelNotFoundException
     */
    public function getBookingDetails(int $bookingId): array
    {
        $booking = Booking::with(['answers.serviceQuestion', 'bookingStatus', 'user', 'payment'])->find($bookingId);

        if (!$booking) {
            throw new ModelNotFoundException('Booking not found');
        }

        $formattedAnswers = $booking->answers->map(function ($answer) {
            $question = $answer->serviceQuestion;
            $answerData = $answer->answer;
            if ($question && $question->type === 'multiselect') {
                $answerData = json_decode($answerData, true);
            }
            return [
                'question_id' => $answer->service_question_id,
                'question' => $question ? $question->question : null,
                'question_type' => $question ? $question->type : null,
                'answer' => $answerData,
                'required' => $question ? $question->required : false,
            ];
        });

        return ['booking' => $booking->makeHidden(['answers']), 'wizard_answers' => $formattedAnswers];
    }

    /**
     * Update booking answers
     * @throws ModelNotFoundException|Exception
     */
    public function updateAnswers(int $bookingId, array $answers): Booking
    {
        DB::beginTransaction();
        try {
            $booking = Booking::find($bookingId);
            if (!$booking) {
                throw new ModelNotFoundException('Booking not found');
            }

            if ($booking->bookingStatus && $booking->bookingStatus->order >= 30) {
                throw new Exception('Cannot modify answers for bookings in progress', 403);
            }

            BookingAnswer::where('booking_id', $bookingId)->delete();

            foreach ($answers as $questionId => $answer) {
                $question = ServiceQuestion::find($questionId);
                if (!$question || $question->e_service_id != $booking->e_service->id) {
                    continue;
                }
                BookingAnswer::create([
                    'booking_id' => $bookingId,
                    'service_question_id' => $questionId,
                    'answer' => is_array($answer) ? json_encode($answer) : $answer,
                ]);
            }

            DB::commit();
            return $booking->load(['answers.serviceQuestion']);
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /** @throws ValidationException */
    private function validateAnswerFormat(ServiceQuestion $question, mixed $answer): void
    {
        switch ($question->type) {
            case 'number':
                if (!is_numeric($answer)) {
                    throw ValidationException::withMessages(['answer' => "Answer for '{$question->question}' must be a number"]);
                }
                break;
            case 'date':
                if (!strtotime($answer)) {
                    throw ValidationException::withMessages(['answer' => "Answer for '{$question->question}' must be a valid date"]);
                }
                break;
            case 'select':
                $options = json_decode($question->options, true);
                if ($options && !in_array($answer, $options)) {
                    throw ValidationException::withMessages(['answer' => "Invalid option selected for '{$question->question}'"]);
                }
                break;
            case 'multiselect':
                $options = json_decode($question->options, true);
                if ($options && is_array($answer)) {
                    foreach ($answer as $selected) {
                        if (!in_array($selected, $options)) {
                            throw ValidationException::withMessages(['answer' => "Invalid option '{$selected}' for '{$question->question}'"]);
                        }
                    }
                }
                break;
        }
    }
}
