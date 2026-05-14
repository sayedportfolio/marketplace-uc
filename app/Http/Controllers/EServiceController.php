<?php
/*
 * File name: EServiceController.php
 * Last modified: 2021.03.21 at 15:11:01
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Controllers;

use App\Criteria\EProviders\EProvidersOfUserCriteria;
use App\Criteria\EServices\EServicesOfUserCriteria;
use App\DataTables\EServiceDataTable;
use App\Http\Requests\CreateEServiceRequest;
use App\Http\Requests\UpdateEServiceRequest;
use App\Repositories\CategoryRepository;
use App\Repositories\CustomFieldRepository;
use App\Repositories\EProviderRepository;
use App\Repositories\EServiceRepository;
use App\Repositories\UploadRepository;
use Exception;
use Flash;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Prettus\Repository\Exceptions\RepositoryException;
use Prettus\Validator\Exceptions\ValidatorException;

class EServiceController extends Controller
{
    /** @var  EServiceRepository */
    private $eServiceRepository;

    /**
     * @var CustomFieldRepository
     */
    private $customFieldRepository;

    /**
     * @var UploadRepository
     */
    private $uploadRepository;
    /**
     * @var CategoryRepository
     */
    private $categoryRepository;
    /**
     * @var EProviderRepository
     */
    private $eProviderRepository;

    public function __construct(
        EServiceRepository $eServiceRepo,
        CustomFieldRepository $customFieldRepo,
        UploadRepository $uploadRepo,
        CategoryRepository $categoryRepo,
        EProviderRepository $eProviderRepo
    ) {
        parent::__construct();
        $this->eServiceRepository = $eServiceRepo;
        $this->customFieldRepository = $customFieldRepo;
        $this->uploadRepository = $uploadRepo;
        $this->categoryRepository = $categoryRepo;
        $this->eProviderRepository = $eProviderRepo;
    }

    /**
     * Display a listing of the EService.
     *
     * @param EServiceDataTable $eServiceDataTable
     * @return Response
     */
    public function index(EServiceDataTable $eServiceDataTable)
    {
        $categories = $this->categoryRepository->pluck('name', 'id');
        $eProviders = $this->eProviderRepository->getByCriteria(new EProvidersOfUserCriteria(auth()->id()))->pluck('name', 'id');
        return $eServiceDataTable->render('e_services.index', compact('categories', 'eProviders'));
    }

    /**
     * Show the form for creating a new EService.
     *
     * @return Application|Factory|Response|View
     */
    public function create()
    {
        $category = $this->categoryRepository->pluck('name', 'id');
        $eProvider = $this->eProviderRepository->getByCriteria(new EProvidersOfUserCriteria(auth()->id()))->pluck('name', 'id');
        $hasCustomField = in_array($this->eServiceRepository->model(), setting('custom_field_models', []));
        if ($hasCustomField) {
            $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->eServiceRepository->model());
            $html = generateCustomField($customFields);
        }
        return view('e_services.create')->with("customFields", isset($html) ? $html : false)->with("category", $category)->with("eProvider", $eProvider)->with("selectedProvider", null);
    }

    /**
     * Store a newly created EService in storage.
     *
     * @param CreateEServiceRequest $request
     *
     * @return Application|RedirectResponse|Redirector|Response
     */
    public function store(CreateEServiceRequest $request)
    {
        $input = $request->all();
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->eServiceRepository->model());
        try {
            $eService = $this->eServiceRepository->create($input);
            $eService->customFieldsValues()->createMany(getCustomFieldsValues($customFields, $request));
            if (isset($input['image']) && $input['image'] && is_array($input['image'])) {
                foreach ($input['image'] as $fileUuid) {
                    $cacheUpload = $this->uploadRepository->getByUuid($fileUuid);
                    $mediaItem = $cacheUpload->getMedia('image')->first();
                    $mediaItem->copy($eService, 'image');
                }
            }
        } catch (ValidatorException $e) {
            Flash::error($e->getMessage());
        }

        Flash::success(__('lang.saved_successfully', ['operator' => __('lang.e_service')]));

        return redirect(route('eServices.index'));
    }

    /**
     * Display the specified EService.
     *
     * @param int $id
     *
     * @return Application|RedirectResponse|Redirector|Response
     * @throws RepositoryException
     */
    public function show(int $id)
    {
        $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria(auth()->id()));
        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            Flash::error('E Service not found');

            return redirect(route('eServices.index'));
        }

        return view('e_services.show')->with('eService', $eService);
    }

    /**
     * Show the form for editing the specified EService.
     *
     * @param int $id
     *
     * @return Application|RedirectResponse|Redirector|Response
     * @throws RepositoryException
     */
    public function edit(int $id)
    {
        $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria(auth()->id()));
        $eService = $this->eServiceRepository->findWithoutFail($id);
        if (empty($eService)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_service')]));

            return redirect(route('eServices.index'));
        }
        $category = $this->categoryRepository->pluck('name', 'id');
        $eProvider = $this->eProviderRepository->getByCriteria(new EProvidersOfUserCriteria(auth()->id()))->pluck('name', 'id');

        $customFieldsValues = $eService->customFieldsValues()->with('customField')->get();
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->eServiceRepository->model());
        $hasCustomField = in_array($this->eServiceRepository->model(), setting('custom_field_models', []));
        if ($hasCustomField) {
            $html = generateCustomField($customFields, $customFieldsValues);
        }

        return view('e_services.edit')->with('eService', $eService)->with("customFields", isset($html) ? $html : false)->with("category", $category)->with("eProvider", $eProvider);
    }

    /**
     * Update the specified EService in storage.
     *
     * @param int $id
     * @param UpdateEServiceRequest $request
     *
     * @return Application|RedirectResponse|Redirector|Response
     * @throws RepositoryException
     */
    public function update(int $id, UpdateEServiceRequest $request)
    {
        $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria(auth()->id()));
        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            Flash::error('E Service not found');
            return redirect(route('eServices.index'));
        }
        $input = $request->all();
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->eServiceRepository->model());
        try {
            $eService = $this->eServiceRepository->update($input, $id);
            if (isset($input['image']) && $input['image'] && is_array($input['image'])) {
                foreach ($input['image'] as $fileUuid) {
                    $cacheUpload = $this->uploadRepository->getByUuid($fileUuid);
                    $mediaItem = $cacheUpload->getMedia('image')->first();
                    $mediaItem->copy($eService, 'image');
                }
            }
            foreach (getCustomFieldsValues($customFields, $request) as $value) {
                $eService->customFieldsValues()
                    ->updateOrCreate(['custom_field_id' => $value['custom_field_id']], $value);
            }
        } catch (ValidatorException $e) {
            Flash::error($e->getMessage());
        }

        Flash::success(__('lang.updated_successfully', ['operator' => __('lang.e_service')]));

        return redirect(route('eServices.index'));
    }

    /**
     * Remove the specified EService from storage.
     *
     * @param int $id
     *
     * @return Application|RedirectResponse|Redirector|Response
     * @throws RepositoryException
     */
    public function destroy(int $id)
    {
        $this->eServiceRepository->pushCriteria(new EServicesOfUserCriteria(auth()->id()));
        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            Flash::error('E Service not found');

            return redirect(route('eServices.index'));
        }

        $this->eServiceRepository->delete($id);

        Flash::success(__('lang.deleted_successfully', ['operator' => __('lang.e_service')]));

        return redirect(route('eServices.index'));
    }

    /**
     * Remove Media of EService
     * @param Request $request
     */
    public function removeMedia(Request $request)
    {
        $input = $request->all();
        $eService = $this->eServiceRepository->findWithoutFail($input['id']);
        try {
            if ($eService->hasMedia($input['collection'])) {
                $eService->getFirstMedia($input['collection'])->delete();
            }
        } catch (Exception $e) {
            Log::error($e->getMessage());
        }
    }

    /**
     * Display Service Wizard Questions management page
     * Implements Requirements 4.1, 4.9 from Milestone 2
     * 
     * @param int $id
     * @return View
     */
    public function questions($id)
    {
        // DEBUG: Check if this method is being called
        \Log::info('Questions method called for service ID: ' . $id);

        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_service')]));
            return redirect(route('eServices.index'));
        }

        $questions = $eService->serviceQuestions()->with('dependentQuestions')->orderBy('order')->get();

        // Don't parse options here - let the view handle it
        // This prevents "Array to string conversion" error

        \Log::info('Returning view e_services.questions with ' . $questions->count() . ' questions');

        return view('e_services.questions')
            ->with('eService', $eService)
            ->with('questions', $questions);
    }

    /**
     * Store a new Service Wizard Question
     * Implements Requirements 4.1, 4.2 from Milestone 2
     * Business Rules: BR-SQ-01, BR-SQ-02, BR-SQ-03
     * 
     * @param Request $request
     * @param int $id
     * @return RedirectResponse
     */
    public function storeQuestion(Request $request, $id)
    {
        $request->validate([
            'question' => 'required|string|max:255',
            'type' => 'required|in:text,number,date,select,multiselect,checkbox,radio',
            'option_labels' => 'nullable|array',
            'option_labels.*' => 'nullable|string|max:255',
            'option_prices' => 'nullable|array',
            'option_prices.*' => 'nullable|numeric',
            'required' => 'nullable|boolean',
            'pricing_impact' => 'nullable|boolean',
        ]);

        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_service')]));
            return redirect(route('eServices.index'));
        }

        try {
            // BR-SQ-01: Validate question limit (0-20 questions per service)
            \App\Models\ServiceQuestion::validateQuestionLimit($id);

            // Get next order position
            $nextOrder = $eService->serviceQuestions()->max('order') + 1;

            // BR-SQ-02: Validate order uniqueness
            \App\Models\ServiceQuestion::validateOrderUniqueness($id, $nextOrder);

            // Prepare options with pricing
            $options = null;
            if (in_array($request->input('type'), ['select', 'multiselect', 'radio', 'checkbox'])) {
                $labels = $request->input('option_labels', []);
                $prices = $request->input('option_prices', []);
                $pricingEnabled = $request->input('pricing_impact', false);

                // Build options array
                $optionsArray = [];
                foreach ($labels as $index => $label) {
                    if (!empty(trim($label))) {
                        $optionsArray[] = [
                            'label' => trim($label),
                            'price_impact' => $pricingEnabled ? (float)($prices[$index] ?? 0) : 0
                        ];
                    }
                }

                // BR-SQ-03: Validate options count (minimum 2)
                if (count($optionsArray) < 2) {
                    throw new \Exception('Select, multiselect, radio, and checkbox questions must have at least 2 options (BR-SQ-03)');
                }

                $options = json_encode($optionsArray);
            }

            $eService->serviceQuestions()->create([
                'question' => $request->input('question'),
                'description' => $request->input('description'),
                'placeholder_text' => $request->input('placeholder_text'),
                'type' => $request->input('type'),
                'options' => $options,
                'required' => $request->input('required', false),
                'order' => $nextOrder,
                'pricing_impact' => $request->input('pricing_impact', false),
                'price_modifier_type' => null,  // Not used with option-level pricing
                'price_modifier_value' => null,  // Not used with option-level pricing
                'depends_on_question_id' => $request->input('depends_on_question_id') ?: null,
                'depends_on_answer' => $request->input('depends_on_answer') ? [$request->input('depends_on_answer')] : null,
                'dependency_logic' => $request->input('dependency_logic', 'equals'),
            ]);

            Flash::success(__('lang.saved_successfully', ['operator' => __('lang.service_question')]));
        } catch (\Exception $e) {
            Flash::error($e->getMessage());
        }

        return redirect(route('eServices.questions', $id));
    }

    /**
     * Update a Service Wizard Question
     * Implements Requirements 4.1, 4.2 from Milestone 2
     * Business Rules: BR-SQ-03
     * 
     * @param Request $request
     * @param int $serviceId
     * @param int $questionId
     * @return RedirectResponse
     */
    public function updateQuestion(Request $request, $serviceId, $questionId)
    {
        $request->validate([
            'question' => 'required|string|max:255',
            'type' => 'required|in:text,number,date,select,multiselect,checkbox,radio',
            'option_labels' => 'nullable|array',
            'option_labels.*' => 'nullable|string|max:255',
            'option_prices' => 'nullable|array',
            'option_prices.*' => 'nullable|numeric',
            'required' => 'nullable|boolean',
            'pricing_impact' => 'nullable|boolean',
        ]);

        $eService = $this->eServiceRepository->findWithoutFail($serviceId);

        if (empty($eService)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_service')]));
            return redirect(route('eServices.index'));
        }

        $question = $eService->serviceQuestions()->find($questionId);

        if (empty($question)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.service_question')]));
            return redirect(route('eServices.questions', $serviceId));
        }

        try {
            // Prepare options with pricing
            $options = null;
            if (in_array($request->input('type'), ['select', 'multiselect', 'radio', 'checkbox'])) {
                $labels = $request->input('option_labels', []);
                $prices = $request->input('option_prices', []);
                $pricingEnabled = $request->input('pricing_impact', false);

                // Build options array
                $optionsArray = [];
                foreach ($labels as $index => $label) {
                    if (!empty(trim($label))) {
                        $optionsArray[] = [
                            'label' => trim($label),
                            'price_impact' => $pricingEnabled ? (float)($prices[$index] ?? 0) : 0
                        ];
                    }
                }

                // BR-SQ-03: Validate options count (minimum 2)
                if (count($optionsArray) < 2) {
                    throw new \Exception('Select, multiselect, radio, and checkbox questions must have at least 2 options (BR-SQ-03)');
                }

                $options = json_encode($optionsArray);
            }

            $question->update([
                'question' => $request->input('question'),
                'description' => $request->input('description'),
                'placeholder_text' => $request->input('placeholder_text'),
                'type' => $request->input('type'),
                'options' => $options,
                'required' => $request->input('required', false),
                'pricing_impact' => $request->input('pricing_impact', false),
                'price_modifier_type' => null,  // Not used with option-level pricing
                'price_modifier_value' => null,  // Not used with option-level pricing
                'depends_on_question_id' => $request->input('depends_on_question_id') ?: null,
                'depends_on_answer' => $request->input('depends_on_answer') ? [$request->input('depends_on_answer')] : null,
                'dependency_logic' => $request->input('dependency_logic', 'equals'),
            ]);

            Flash::success(__('lang.updated_successfully', ['operator' => __('lang.service_question')]));
        } catch (\Exception $e) {
            Flash::error($e->getMessage());
        }

        return redirect(route('eServices.questions', $serviceId));
    }

    /**
     * Delete a Service Wizard Question
     * Implements Requirement 4.1 from Milestone 2
     * Business Rules: BR-SQ-04
     * 
     * @param int $serviceId
     * @param int $questionId
     * @return RedirectResponse
     */
    public function destroyQuestion($serviceId, $questionId)
    {
        $eService = $this->eServiceRepository->findWithoutFail($serviceId);

        if (empty($eService)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_service')]));
            return redirect(route('eServices.index'));
        }

        $question = $eService->serviceQuestions()->find($questionId);

        if (empty($question)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.service_question')]));
            return redirect(route('eServices.questions', $serviceId));
        }

        try {
            // BR-SQ-04: Check if question can be deleted (not used in bookings)
            $question->canBeDeleted();

            $question->delete();

            Flash::success(__('lang.deleted_successfully', ['operator' => __('lang.service_question')]));
        } catch (\Exception $e) {
            Flash::error($e->getMessage());
        }

        return redirect(route('eServices.questions', $serviceId));
    }

    /**
     * Reorder Service Wizard Questions
     * Implements Requirement 4.9 from Milestone 2
     * 
     * @param Request $request
     * @param int $serviceId
     * @return \Illuminate\Http\JsonResponse
     */
    public function reorderQuestions(Request $request, $serviceId)
    {
        $eService = $this->eServiceRepository->findWithoutFail($serviceId);

        if (empty($eService)) {
            return response()->json(['success' => false, 'message' => 'Service not found'], 404);
        }

        $order = $request->input('order', []);

        foreach ($order as $item) {
            $question = $eService->serviceQuestions()->find($item['id']);
            if ($question) {
                $question->update(['order' => $item['order']]);
            }
        }

        return response()->json(['success' => true, 'message' => 'Order updated successfully']);
    }

    /**
     * Bulk action on Service Wizard Questions (delete / activate / deactivate)
     */
    public function bulkActionQuestions(Request $request, $id)
    {
        $request->validate([
            'bulk_action'    => 'required|in:delete,activate,deactivate',
            'question_ids'   => 'required|array|min:1',
            'question_ids.*' => 'integer',
        ]);

        $eService = $this->eServiceRepository->findWithoutFail($id);
        if (empty($eService)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_service')]));
            return redirect(route('eServices.index'));
        }

        $action    = $request->input('bulk_action');
        $ids         = $request->input('question_ids');
        $questions   = $eService->serviceQuestions()->whereIn('id', $ids)->get();
        $done        = 0;
        $errors      = [];

        foreach ($questions as $question) {
            try {
                if ($action === 'delete') {
                    $question->canBeDeleted();
                    $question->delete();
                } elseif ($action === 'activate') {
                    $question->update(['is_active' => true]);
                } elseif ($action === 'deactivate') {
                    $question->update(['is_active' => false]);
                }
                $done++;
            } catch (\Exception $e) {
                $errors[] = '"' . $question->question . '": ' . $e->getMessage();
            }
        }

        if ($done > 0) {
            Flash::success($done . ' question(s) ' . $action . 'd successfully.');
        }
        if (!empty($errors)) {
            Flash::error(implode('<br>', $errors));
        }

        return redirect(route('eServices.questions', $id));
    }

    /**
     * Preview Service Wizard Questions (Customer View)
     * Implements Requirement 4.9 from Milestone 2
     * 
     * @param int $id
     * @return View
     */
    public function previewQuestions($id)
    {
        $eService = $this->eServiceRepository->findWithoutFail($id);

        if (empty($eService)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_service')]));
            return redirect(route('eServices.index'));
        }

        $questions = $eService->serviceQuestions()->orderBy('order')->get();

        // Parse options for select/multiselect/radio/checkbox types
        $questions->each(function ($question) {
            if (in_array($question->type, ['select', 'multiselect', 'radio', 'checkbox'])) {
                // Only decode if options is a string (not already an array due to casting)
                if (is_string($question->options)) {
                    $question->options = json_decode($question->options, true) ?: [];
                }
            }
        });

        return view('e_services.questions_preview')
            ->with('eService', $eService)
            ->with('questions', $questions);
    }
}
