<?php

namespace App\Services;

use App\Models\ServiceQuestion;
use App\Repositories\CustomFieldRepository;
use App\Repositories\EServiceRepository;
use App\Repositories\ServiceQuestionRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use InfyOm\Generator\Criteria\LimitOffsetCriteria;
use Prettus\Repository\Criteria\RequestCriteria;
use Prettus\Repository\Exceptions\RepositoryException;

class ServiceQuestionService
{
    /** @var ServiceQuestionRepository */
    protected $serviceQuestionRepository;

    /** @var EServiceRepository */
    protected $eServiceRepository;

    /** @var CustomFieldRepository */
    protected $customFieldRepository;

    public function __construct(
        ServiceQuestionRepository $serviceQuestionRepository,
        EServiceRepository $eServiceRepository,
        CustomFieldRepository $customFieldRepository
    ) {
        $this->serviceQuestionRepository = $serviceQuestionRepository;
        $this->eServiceRepository = $eServiceRepository;
        $this->customFieldRepository = $customFieldRepository;
    }

    /** @throws RepositoryException */
    public function getAll($request)
    {
        $this->serviceQuestionRepository->pushCriteria(new RequestCriteria($request));
        $this->serviceQuestionRepository->pushCriteria(new LimitOffsetCriteria($request));
        return $this->serviceQuestionRepository->all();
    }

    /** @throws ModelNotFoundException */
    public function findById(int $id): mixed
    {
        $question = $this->serviceQuestionRepository->findWithoutFail($id);
        if (empty($question)) {
            throw new ModelNotFoundException('Service Question not found');
        }
        return $question;
    }

    /**
     * Create single or bulk questions for a service
     * @throws Exception
     */
    public function create(array $input, $request): mixed
    {
        if (isset($input['questions']) && is_array($input['questions'])) {
            return $this->createBulk($input, $request);
        }
        return $this->createSingle($input, $request);
    }

    /** @throws Exception */
    private function createBulk(array $input, $request): array
    {
        $eService = $this->eServiceRepository->find($input['e_service_id']);
        if (empty($eService)) {
            throw new ModelNotFoundException('Service not found');
        }

        if (count($input['questions']) > 20) {
            throw new Exception('A service cannot have more than 20 questions.');
        }

        $this->serviceQuestionRepository->deleteWhere(['e_service_id' => $input['e_service_id']]);

        $serviceQuestions = [];
        foreach ($input['questions'] as $questionData) {
            $questionData['e_service_id'] = $input['e_service_id'];
            if (in_array($questionData['type'], ['select', 'multiselect', 'radio'])) {
                ServiceQuestion::validateOptions($questionData['type'], $questionData['options'] ?? []);
            }
            if (isset($questionData['options']) && is_array($questionData['options'])) {
                $questionData['options'] = json_encode($questionData['options']);
            }
            $serviceQuestions[] = $this->serviceQuestionRepository->create($questionData);
        }

        return $serviceQuestions;
    }

    /** @throws Exception */
    private function createSingle(array $input, $request): ServiceQuestion
    {
        $eService = $this->eServiceRepository->find($input['e_service_id']);
        if (empty($eService)) {
            throw new ModelNotFoundException('Service not found');
        }

        ServiceQuestion::validateQuestionLimit($input['e_service_id']);

        if (isset($input['pricing_impact']) && $input['pricing_impact']) {
            ServiceQuestion::validatePricingImpact($input);
        }

        if (in_array($input['type'], ['select', 'multiselect', 'radio', 'checkbox'])) {
            ServiceQuestion::validateOptions($input['type'], $input['options'] ?? []);
        }

        if (isset($input['depends_on_question_id']) && !empty($input['depends_on_question_id'])) {
            $dependencyService = app(QuestionDependencyService::class);
            $tempQuestion = new ServiceQuestion($input);
            $dependencyService->validateDependency($tempQuestion, $input['depends_on_question_id'], $input['depends_on_answer'] ?? null, $input['dependency_logic'] ?? 'equals');
        }

        if (isset($input['options']) && is_array($input['options'])) {
            $input['options'] = json_encode($input['options']);
        }

        $serviceQuestion = $this->serviceQuestionRepository->create($input);

        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->serviceQuestionRepository->model());
        if (!empty($customFields)) {
            foreach (getCustomFieldsValues($customFields, $request) as $value) {
                $serviceQuestion->customFieldsValues()->updateOrCreate(['custom_field_id' => $value['custom_field_id']], $value);
            }
        }

        return $serviceQuestion;
    }

    /** @throws Exception */
    public function update(int $id, array $input, $request): mixed
    {
        $serviceQuestion = $this->findById($id);

        if (isset($input['pricing_impact']) && $input['pricing_impact']) {
            ServiceQuestion::validatePricingImpact($input);
        }

        if (isset($input['depends_on_question_id'])) {
            $dependencyService = app(QuestionDependencyService::class);
            $dependencyService->validateDependency($serviceQuestion, $input['depends_on_question_id'], $input['depends_on_answer'] ?? null, $input['dependency_logic'] ?? 'equals');
        }

        if (isset($input['options']) && is_array($input['options'])) {
            $input['options'] = json_encode($input['options']);
        }

        $serviceQuestion = $this->serviceQuestionRepository->update($input, $id);

        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->serviceQuestionRepository->model());
        if (!empty($customFields)) {
            foreach (getCustomFieldsValues($customFields, $request) as $value) {
                $serviceQuestion->customFieldsValues()->updateOrCreate(['custom_field_id' => $value['custom_field_id']], $value);
            }
        }

        return $serviceQuestion;
    }

    /** @throws Exception */
    public function delete(int $id): int
    {
        $serviceQuestion = $this->findById($id);
        $serviceQuestion->canBeDeleted();

        $dependencyService = app(QuestionDependencyService::class);
        $dependencyService->canBeDeleted($serviceQuestion);

        $this->serviceQuestionRepository->delete($id);
        return $id;
    }

    /** @throws RepositoryException|ModelNotFoundException */
    public function getByService(int $serviceId, $request)
    {
        $eService = $this->eServiceRepository->find($serviceId);
        if (empty($eService)) {
            throw new ModelNotFoundException('Service not found');
        }

        $this->serviceQuestionRepository->pushCriteria(new RequestCriteria($request));
        $this->serviceQuestionRepository->pushCriteria(new LimitOffsetCriteria($request));

        $questions = $this->serviceQuestionRepository->findByField('e_service_id', $serviceId)
            ->sortBy('order')
            ->values()
            ->map(function ($question) {
                // options is already cast to array in the model
                if (in_array($question->type, ['select', 'multiselect', 'radio', 'checkbox'])) {
                    $question->options = is_array($question->options) ? $question->options : [];
                } else {
                    $question->options = [];
                }
                return $question;
            });

        return $questions;
    }

    /** @throws Exception */
    public function toggleStatus(int $id): array
    {
        $serviceQuestion = $this->serviceQuestionRepository->find($id);
        if (empty($serviceQuestion)) {
            throw new ModelNotFoundException('Service Question not found');
        }

        $newStatus = $serviceQuestion->toggleStatus();

        return ['id' => $serviceQuestion->id, 'is_active' => $newStatus, 'status_text' => $newStatus ? 'Active' : 'Inactive'];
    }
}
