<?php
/*
 * File name: CategoryController.php
 * Last modified: 2021.01.25 at 15:38:34
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Controllers;

use App\DataTables\CategoryDataTable;
use App\Http\Requests\CreateCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Repositories\CategoryRepository;
use App\Repositories\CustomFieldRepository;
use App\Repositories\UploadRepository;
use App\Services\IconUploadService;
use Exception;
use Flash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\ValidationException;
use Prettus\Validator\Exceptions\ValidatorException;

class CategoryController extends Controller
{
    /** @var  CategoryRepository */
    private $categoryRepository;

    /**
     * @var CustomFieldRepository
     */
    private $customFieldRepository;

    /**
     * @var UploadRepository
     */
    private $uploadRepository;

    /**
     * @var IconUploadService
     */
    private $iconUploadService;

    public function __construct(
        CategoryRepository $categoryRepo, 
        CustomFieldRepository $customFieldRepo, 
        UploadRepository $uploadRepo,
        IconUploadService $iconUploadService
    ) {
        parent::__construct();
        $this->categoryRepository = $categoryRepo;
        $this->customFieldRepository = $customFieldRepo;
        $this->uploadRepository = $uploadRepo;
        $this->iconUploadService = $iconUploadService;
    }

    /**
     * Display a listing of the Category.
     *
     * @param CategoryDataTable $categoryDataTable
     * @return Response
     */
    public function index(CategoryDataTable $categoryDataTable)
    {
        return $categoryDataTable->render('categories.index');
    }

    /**
     * Show the form for creating a new Category.
     *
     * @return Response
     */
    public function create()
    {
        $hasCustomField = in_array($this->categoryRepository->model(), setting('custom_field_models', []));
        if ($hasCustomField) {
            $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->categoryRepository->model());
            $html = generateCustomField($customFields);
        }
        return view('categories.create')->with("customFields", isset($html) ? $html : false);
    }

    /**
     * Store a newly created Category in storage.
     *
     * @param CreateCategoryRequest $request
     *
     * @return Response
     */
    public function store(CreateCategoryRequest $request)
    {
        $input = $request->all();
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->categoryRepository->model());
        try {
            $category = $this->categoryRepository->create($input);
            $category->customFieldsValues()->createMany(getCustomFieldsValues($customFields, $request));
            
            // Handle icon upload with validation (Requirements 1.6, 1.7)
            if (isset($input['image']) && $input['image']) {
                $cacheUpload = $this->uploadRepository->getByUuid($input['image']);
                $mediaItem = $cacheUpload->getMedia('image')->first();
                
                // Validate icon file before copying
                if ($mediaItem && $mediaItem->file_name) {
                    try {
                        $filePath = $mediaItem->getPath();
                        if (file_exists($filePath)) {
                            $uploadedFile = new \Illuminate\Http\UploadedFile(
                                $filePath,
                                $mediaItem->file_name,
                                $mediaItem->mime_type,
                                null,
                                true
                            );
                            $this->iconUploadService->validateCategoryIcon($uploadedFile);
                        }
                    } catch (ValidationException $e) {
                        Flash::error('Icon validation failed: ' . $e->getMessage());
                        return redirect()->back()->withInput();
                    }
                }
                
                $mediaItem->copy($category, 'image');
            }
        } catch (ValidatorException $e) {
            Flash::error($e->getMessage());
        }

        Flash::success(__('lang.saved_successfully', ['operator' => __('lang.category')]));

        return redirect(route('categories.index'));
    }

    /**
     * Display the specified Category.
    /**
     * Display the specified Category.
     *
     * @param int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $category = $this->categoryRepository->findWithoutFail($id);

        if (empty($category)) {
            Flash::error('Category not found');

            return redirect(route('categories.index'));
        }

        return view('categories.show')->with('category', $category);
    }

    /**
     * Show the form for editing the specified Category.
     *
     * @param int $id
     *
     * @return Response
     */
    /**
     * Show the form for editing the specified Category.
     *
     * @param int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $category = $this->categoryRepository->findWithoutFail($id);
        $parentCategory = $this->categoryRepository->pluck('name', 'id')->prepend(__('lang.category_parent_id_placeholder'), '');

        if (empty($category)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.category')]));
            return redirect(route('categories.index'));
        }
        
        $customFieldsValues = $category->customFieldsValues()->with('customField')->get();
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->categoryRepository->model());
        $hasCustomField = in_array($this->categoryRepository->model(), setting('custom_field_models', []));
        if ($hasCustomField) {
            $html = generateCustomField($customFields, $customFieldsValues);
        }

        return view('categories.edit')->with('category', $category)->with('parentCategory', $parentCategory)->with("customFields", isset($html) ? $html : false);
    }

    /**
     * Update the specified Category in storage.
     *
     * @param int $id
     * @param UpdateCategoryRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateCategoryRequest $request)
    {
        $category = $this->categoryRepository->findWithoutFail($id);

        if (empty($category)) {
            Flash::error('Category not found');
            return redirect(route('categories.index'));
        }
        
        $input = $request->all();
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->categoryRepository->model());
        
        try {
            $category = $this->categoryRepository->update($input, $id);

            // Handle icon upload with validation (Requirements 1.6, 1.7)
            if (isset($input['image']) && $input['image']) {
                $cacheUpload = $this->uploadRepository->getByUuid($input['image']);
                $mediaItem = $cacheUpload->getMedia('image')->first();
                
                // Validate icon file before copying
                if ($mediaItem && $mediaItem->file_name) {
                    try {
                        $filePath = $mediaItem->getPath();
                        if (file_exists($filePath)) {
                            $uploadedFile = new \Illuminate\Http\UploadedFile(
                                $filePath,
                                $mediaItem->file_name,
                                $mediaItem->mime_type,
                                null,
                                true
                            );
                            $this->iconUploadService->validateCategoryIcon($uploadedFile);
                        }
                    } catch (ValidationException $e) {
                        Flash::error('Icon validation failed: ' . $e->getMessage());
                        return redirect()->back()->withInput();
                    }
                }
                
                $mediaItem->copy($category, 'image');
            }
            
            foreach (getCustomFieldsValues($customFields, $request) as $value) {
                $category->customFieldsValues()
                    ->updateOrCreate(['custom_field_id' => $value['custom_field_id']], $value);
            }
        } catch (ValidatorException $e) {
            Flash::error($e->getMessage());
        }

        Flash::success(__('lang.updated_successfully', ['operator' => __('lang.category')]));

        return redirect(route('categories.index'));
    }

    /**
     * Remove the specified Category from storage.
     * Requirements: 1.9 - Prevent deletion if category has active services
     *
     * @param int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $category = $this->categoryRepository->findWithoutFail($id);

        if (empty($category)) {
            Flash::error('Category not found');
            return redirect(route('categories.index'));
        }

        // Prevent deletion if category has active services (Requirement 1.9)
        $servicesCount = $category->eServices()->count();
        if ($servicesCount > 0) {
            Flash::error('Cannot delete category with active services. Please remove all services first.');
            return redirect(route('categories.index'));
        }

        $this->categoryRepository->delete($id);

        Flash::success(__('lang.deleted_successfully', ['operator' => __('lang.category')]));

        return redirect(route('categories.index'));
    }

    /**
     * Reorder categories by updating their order/priority values
     * Requirements: 1.3, 1.8
     *
     * @param Request $request
     * @return Response
     */
    public function reorder(Request $request)
    {
        $request->validate([
            'categories' => 'required|array',
            'categories.*.id' => 'required|exists:categories,id',
            'categories.*.order' => 'required|integer|min:0',
        ]);

        try {
            foreach ($request->categories as $categoryData) {
                $this->categoryRepository->update(
                    ['order' => $categoryData['order']], 
                    $categoryData['id']
                );
            }

            Flash::success(__('lang.updated_successfully', ['operator' => __('lang.category_order')]));
            
            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Categories reordered successfully']);
            }
        } catch (Exception $e) {
            Log::error('Category reorder error: ' . $e->getMessage());
            Flash::error('Failed to reorder categories: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
        }

        return redirect(route('categories.index'));
    }
}



