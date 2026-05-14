<?php
/*
 * File name: EProviderController.php
 * Last modified: 2021.11.04 at 11:59:07
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Controllers;

use App\Criteria\Addresses\AddressesOfUserCriteria;
use App\Criteria\EProviders\EProvidersOfUserCriteria;
use App\Criteria\EProviderTypes\EnabledCriteria;
use App\Criteria\Users\EProvidersCustomersCriteria;
use App\DataTables\EProviderDataTable;
use App\DataTables\ApprovedProviderDataTable;

use App\DataTables\PendingVendorDataTable;
use App\DataTables\VendorDataTable;
use App\Events\EProviderChangedEvent;
use App\Http\Requests\CreateEProviderRequest;
use App\Http\Requests\UpdateEProviderRequest;
use App\Repositories\AddressRepository;
use App\Repositories\CustomFieldRepository;
use App\Repositories\EProviderRepository;
use App\Repositories\EProviderTypeRepository;
use App\Repositories\TaxRepository;
use App\Repositories\UploadRepository;
use App\Repositories\UserRepository;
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

class EProviderController extends Controller
{
    /** @var  EProviderRepository */
    private $eProviderRepository;

    /**
     * @var CustomFieldRepository
     */
    private $customFieldRepository;

    /**
     * @var UploadRepository
     */
    private $uploadRepository;
    /**
     * @var EProviderTypeRepository
     */
    private $eProviderTypeRepository;
    /**
     * @var UserRepository
     */
    private $userRepository;
    /**
     * @var AddressRepository
     */
    private $addressRepository;
    /**
     * @var TaxRepository
     */
    private $taxRepository;

    public function __construct(
        EProviderRepository $eProviderRepo,
        CustomFieldRepository $customFieldRepo,
        UploadRepository $uploadRepo,
        EProviderTypeRepository                   $eProviderTypeRepo,
        UserRepository                            $userRepo,
        AddressRepository                         $addressRepo,
        TaxRepository                             $taxRepo
    ) {
        parent::__construct();
        $this->eProviderRepository = $eProviderRepo;
        $this->customFieldRepository = $customFieldRepo;
        $this->uploadRepository = $uploadRepo;
        $this->eProviderTypeRepository = $eProviderTypeRepo;
        $this->userRepository = $userRepo;
        $this->addressRepository = $addressRepo;
        $this->taxRepository = $taxRepo;
    }

    /**
     * Display a listing of the EProvider.
     *
     * @param EProviderDataTable $eProviderDataTable
     * @return mixed
     */
    /**
     * Display approved providers only
     */
    public function index(ApprovedProviderDataTable $approvedProviderDataTable)
    {
        // Get provider counts by status
        $approvedCount = \App\Models\EProvider::where('verification_status', 'approved')->count();
        $pendingCount = \App\Models\EProvider::where('verification_status', 'pending')->count();
        $rejectedCount = \App\Models\EProvider::where('verification_status', 'rejected')->count();

        return $approvedProviderDataTable->render('e_providers.index', compact('approvedCount', 'pendingCount', 'rejectedCount'));
    }

    /**
     * Display a listing of the EProvider.
     *
     * @param EProviderDataTable $eproviderDataTable
     * @return mixed
     */

    /**
     * Display a listing of pending providers awaiting verification.
     *
     * @param PendingVendorDataTable $pendingVendorDataTable
     * @return mixed
     */
    public function pendingProviders(PendingVendorDataTable $pendingVendorDataTable)
    {
        // Get provider counts by status
        $pendingCount = \App\Models\EProvider::where('verification_status', 'pending')->count();
        $approvedCount = \App\Models\EProvider::where('verification_status', 'approved')->count();
        $rejectedCount = \App\Models\EProvider::where('verification_status', 'rejected')->count();

        return $pendingVendorDataTable->render('e_providers.pending', compact('pendingCount', 'approvedCount', 'rejectedCount'));
    }

    /**
     * Display rejected providers with rejection history
     */
    public function rejectedProviders(\App\DataTables\RejectedProviderDataTable $dataTable)
    {
        $pendingCount  = \App\Models\EProvider::where('verification_status', 'pending')->count();
        $approvedCount = \App\Models\EProvider::where('verification_status', 'approved')->count();
        $rejectedCount = \App\Models\EProvider::where('verification_status', 'rejected')->count();

        return $dataTable->render('e_providers.rejected', compact('pendingCount', 'approvedCount', 'rejectedCount'));
    }

    /**
     * Display a listing of verified/approved providers.
     *
     * @param VendorDataTable $vendorDataTable
     * @return mixed
     */
    public function verifiedProviders(VendorDataTable $vendorDataTable)
    {
        // Get provider counts by status
        $totalCount = \App\Models\EProvider::count();
        $activeCount = \App\Models\EProvider::where('verification_status', 'approved')->count();
        $suspendedCount = \App\Models\EProvider::where('verification_status', 'suspended')->count();
        $pendingCount = \App\Models\EProvider::where('verification_status', 'pending')->count();

        // Set default filter to show only accepted providers
        request()->merge(['status' => 'accepted']);

        return $vendorDataTable->render('e_providers.index', compact('totalCount', 'activeCount', 'suspendedCount', 'pendingCount'));
    }


    /**
     * Get provider details for verification modal.
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProviderDetails(int $id)
    {
        try {
            $provider = \App\Models\EProvider::with([
                'eProviderType',
                'users',
                'categories',
                'documents',
                'cities.district.state',
                'rejections.rejectedBy',
                'verification'
            ])->findOrFail($id);

            $verification = $provider->verification;

            return response()->json([
                'success' => true,
                'provider' => [
                    'id' => $provider->id,
                    'name' => $provider->name,
                    'business_type' => $provider->eProviderType->name ?? 'N/A',
                    'phone_number' => $provider->phone_number,
                    'mobile_number' => $provider->mobile_number,
                    'email' => $provider->users->first()->email ?? 'N/A',
                    'description' => $provider->description,
                    'verification_status' => $provider->verification_status,
                    'rejection_reason' => $provider->rejection_reason,
                    'identity_verification' => $verification ? [
                        'status'               => $verification->status,
                        'verification_method'  => $verification->verification_method,
                        'manually_verified_by' => $verification->manually_verified_by ? optional(\App\Models\User::find($verification->manually_verified_by))->name : null,
                        'inquiry_id'           => $verification->persona_inquiry_id,
                        'submitted_at'         => $verification->submitted_at?->format('M d, Y h:i A'),
                        'verified_at'          => $verification->verified_at?->format('M d, Y h:i A'),
                    ] : null,
                    'categories' => $provider->categories->map(function ($cat) {
                        return ['id' => $cat->id, 'name' => $cat->name];
                    }),
                    'cities' => $provider->cities->map(function ($city) {
                        return [
                            'id' => $city->id,
                            'name' => $city->name,
                            'district' => $city->district->name ?? 'N/A',
                            'state' => $city->district->state->name ?? 'N/A'
                        ];
                    }),
                    'documents' => $provider->documents->map(function ($doc) {
                        return [
                            'id' => $doc->id,
                            'type' => $doc->document_type,
                            'filename' => $doc->original_filename,
                            'url' => route('admin.documents.view', $doc->id),
                        ];
                    }),
                    'rejections' => $provider->rejections->map(function ($rejection) {
                        return [
                            'id' => $rejection->id,
                            'reason' => $rejection->rejection_reason,
                            'rejected_at' => $rejection->rejected_at->format('M d, Y h:i A'),
                            'rejected_by' => $rejection->rejectedBy->name ?? 'Admin',
                            'status' => $rejection->status,
                            'resubmitted_at' => $rejection->resubmitted_at ? $rejection->resubmitted_at->format('M d, Y h:i A') : null,
                        ];
                    }),
                    'image_url' => $provider->getFirstMediaUrl('image'),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display a listing of all providers with management actions.
     * 
     * @param VendorDataTable $vendorDataTable
     * @return mixed
     */
    public function vendors(VendorDataTable $vendorDataTable)
    {
        // Get provider counts by status
        $totalCount = \App\Models\EProvider::count();
        $activeCount = \App\Models\EProvider::where('verification_status', 'approved')->count();
        $suspendedCount = \App\Models\EProvider::where('verification_status', 'suspended')->count();
        $pendingCount = \App\Models\EProvider::where('verification_status', 'pending')->count();

        return $vendorDataTable->render('e_providers.index', compact('totalCount', 'activeCount', 'suspendedCount', 'pendingCount'));
    }

    /**
     * Show the form for creating a new EProvider.
     *
     * @return Application|Factory|Response|View
     */
    public function create()
    {
        $eProviderType = $this->eProviderTypeRepository->getByCriteria(new EnabledCriteria())->pluck('name', 'id');
        $user = $this->userRepository->getByCriteria(new EProvidersCustomersCriteria())->pluck('name', 'id');
        $address = $this->addressRepository->getByCriteria(new AddressesOfUserCriteria(auth()->id()))->pluck('address', 'id');
        $tax = $this->taxRepository->pluck('name', 'id');
        $usersSelected = [];
        $addressesSelected = [];
        $taxesSelected = [];
        $hasCustomField = in_array($this->eProviderRepository->model(), setting('custom_field_models', []));
        if ($hasCustomField) {
            $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->eProviderRepository->model());
            $html = generateCustomField($customFields);
        }
        return view('e_providers.create')->with("customFields", isset($html) ? $html : false)->with("eProviderType", $eProviderType)->with("user", $user)->with("usersSelected", $usersSelected)->with("address", $address)->with("addressesSelected", $addressesSelected)->with("tax", $tax)->with("taxesSelected", $taxesSelected);
    }

    /**
     * Store a newly created EProvider in storage.
     *
     * @param CreateEProviderRequest $request
     *
     * @return Application|RedirectResponse|Redirector|Response
     */
    public function store(CreateEProviderRequest $request)
    {
        $input = $request->all();
        if (auth()->user()->hasRole(['provider', 'customer'])) {
            $input['users'] = [auth()->id()];
        }
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->eProviderRepository->model());
        try {
            $eProvider = $this->eProviderRepository->create($input);
            $eProvider->customFieldsValues()->createMany(getCustomFieldsValues($customFields, $request));

            // Sync cities
            if (isset($input['cities']) && is_array($input['cities'])) {
                $eProvider->cities()->sync($input['cities']);
            }

            // Handle image update - remove old image first, then add new one
            if (isset($input['image']) && $input['image'] && is_array($input['image'])) {
                // Remove existing images first
                $eProvider->clearMediaCollection('image');

                // Add new images
                foreach ($input['image'] as $fileUuid) {
                    $cacheUpload = $this->uploadRepository->getByUuid($fileUuid);
                    $mediaItem = $cacheUpload->getMedia('image')->first();
                    $mediaItem->copy($eProvider, 'image');
                }
            }
            event(new EProviderChangedEvent($eProvider, $eProvider));
        } catch (ValidatorException $e) {
            Flash::error($e->getMessage());
        }

        Flash::success(__('lang.saved_successfully', ['operator' => __('lang.e_provider')]));

        return redirect(route('eProviders.index'));
    }

    /**
     * Display the specified EProvider.
     *
     * @param int $id
     *
     * @return Application|RedirectResponse|Redirector|Response
     * @throws RepositoryException
     */
    public function show($id)
    {
        // Only apply user criteria if not admin
        if (!auth()->user()->hasRole('admin')) {
            $this->eProviderRepository->pushCriteria(new EProvidersOfUserCriteria(auth()->id()));
        }

        $eProvider = $this->eProviderRepository->findWithoutFail($id);

        if (empty($eProvider)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_provider')]));

            return redirect(route('eProviders.index'));
        }

        // Load rejection history and related data for extended tasks
        $eProvider->load([
            'rejections.rejectedBy',
            'approvedBy',
            'reverificationRequestedBy',
            'verification'
        ]);

        return view('e_providers.show')->with('eProvider', $eProvider);
    }

    /**
     * Show the form for editing the specified EProvider.
     *
     * @param int $id
     *
     * @return Application|RedirectResponse|Redirector|Response
     * @throws RepositoryException
     */
    public function edit(int $id)
    {
        $this->eProviderRepository->pushCriteria(new EProvidersOfUserCriteria(auth()->id()));
        $eProvider = $this->eProviderRepository->findWithoutFail($id);
        if (empty($eProvider)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_provider')]));
            return redirect(route('eProviders.index'));
        }
        $eProviderType = $this->eProviderTypeRepository->getByCriteria(new EnabledCriteria())->pluck('name', 'id');
        $user = $this->userRepository->getByCriteria(new EProvidersCustomersCriteria())->pluck('name', 'id');
        $address = $this->addressRepository->getByCriteria(new AddressesOfUserCriteria(auth()->id()))->pluck('address', 'id');
        $tax = $this->taxRepository->pluck('name', 'id');
        $usersSelected = $eProvider->users()->pluck('users.id')->toArray();
        $addressesSelected = $eProvider->addresses()->pluck('addresses.id')->toArray();
        $taxesSelected = $eProvider->taxes()->pluck('taxes.id')->toArray();

        $customFieldsValues = $eProvider->customFieldsValues()->with('customField')->get();
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->eProviderRepository->model());
        $hasCustomField = in_array($this->eProviderRepository->model(), setting('custom_field_models', []));
        if ($hasCustomField) {
            $html = generateCustomField($customFields, $customFieldsValues);
        }

        return view('e_providers.edit')->with('eProvider', $eProvider)->with("customFields", isset($html) ? $html : false)->with("eProviderType", $eProviderType)->with("user", $user)->with("usersSelected", $usersSelected)->with("address", $address)->with("addressesSelected", $addressesSelected)->with("tax", $tax)->with("taxesSelected", $taxesSelected);
    }

    /**
     * Update the specified EProvider in storage.
     *
     * @param int $id
     * @param UpdateEProviderRequest $request
     *
     * @return Application|RedirectResponse|Redirector|Response
     * @throws RepositoryException
     */
    public function update(int $id, UpdateEProviderRequest $request)
    {
        $this->eProviderRepository->pushCriteria(new EProvidersOfUserCriteria(auth()->id()));
        $oldEProvider = $this->eProviderRepository->findWithoutFail($id);

        if (empty($oldEProvider)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_provider')]));
            return redirect(route('eProviders.index'));
        }
        $input = $request->all();
        $customFields = $this->customFieldRepository->findByField('custom_field_model', $this->eProviderRepository->model());
        try {
            $input['users'] = isset($input['users']) ? $input['users'] : [];
            $input['addresses'] = isset($input['addresses']) ? $input['addresses'] : [];
            $input['taxes'] = isset($input['taxes']) ? $input['taxes'] : [];
            $eProvider = $this->eProviderRepository->update($input, $id);

            // Sync cities
            if (isset($input['cities']) && is_array($input['cities'])) {
                $eProvider->cities()->sync($input['cities']);
            }

            if (isset($input['image']) && $input['image'] && is_array($input['image'])) {
                foreach ($input['image'] as $fileUuid) {
                    $cacheUpload = $this->uploadRepository->getByUuid($fileUuid);
                    $mediaItem = $cacheUpload->getMedia('image')->first();
                    $mediaItem->copy($eProvider, 'image');
                }
            }
            foreach (getCustomFieldsValues($customFields, $request) as $value) {
                $eProvider->customFieldsValues()
                    ->updateOrCreate(['custom_field_id' => $value['custom_field_id']], $value);
            }
            event(new EProviderChangedEvent($eProvider, $oldEProvider));
        } catch (ValidatorException $e) {
            Flash::error($e->getMessage());
        }

        Flash::success(__('lang.updated_successfully', ['operator' => __('lang.e_provider')]));

        // Redirect back to the appropriate list based on the 'from' parameter
        $from = $request->input('from', 'index');
        if ($from === 'rejected') {
            return redirect(route('eProviders.rejected'));
        } elseif ($from === 'pending') {
            return redirect(route('eProviders.pending'));
        }
        return redirect(route('eProviders.index'));
    }

    /**
     * Remove the specified EProvider from storage.
     *
     * @param int $id
     *
     * @return Application|RedirectResponse|Redirector|Response
     * @throws RepositoryException
     */
    public function destroy(int $id)
    {
        if (config('installer.demo_app')) {
            Flash::warning('This is only demo app you can\'t change this section ');
            return redirect(route('eProviders.index'));
        }
        $this->eProviderRepository->pushCriteria(new EProvidersOfUserCriteria(auth()->id()));
        $eProvider = $this->eProviderRepository->findWithoutFail($id);

        if (empty($eProvider)) {
            Flash::error(__('lang.not_found', ['operator' => __('lang.e_provider')]));

            return redirect(route('eProviders.index'));
        }

        $this->eProviderRepository->delete($id);

        Flash::success(__('lang.deleted_successfully', ['operator' => __('lang.e_provider')]));

        return redirect(route('eProviders.index'));
    }

    /**
     * Remove Media of EProvider
     * @param Request $request
     */
    public function removeMedia(Request $request)
    {
        $input = $request->all();
        $eProvider = $this->eProviderRepository->findWithoutFail($input['id']);
        try {
            if ($eProvider->hasMedia($input['collection'])) {
                $eProvider->getFirstMedia($input['collection'])->delete();
            }
        } catch (Exception $e) {
            Log::error($e->getMessage());
        }
    }
}


