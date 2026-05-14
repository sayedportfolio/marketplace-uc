@extends('layouts.app')

@section('content')
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.service_questions') }} <small
                            class="mx-3">|</small><small>{{ $eService->name }}</small>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i class="fas fa-tachometer-alt"></i>
                                {{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item"><a
                                href="{!! route('eServices.index') !!}">{{ trans('lang.e_service_plural') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.service_questions') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between w-100">
                    <div class="d-flex align-items-center" style="gap:8px">
                        <i class="fas fa-question-circle" style="color:var(--primary)"></i>
                        <span style="font-size:14px;font-weight:600">{{ trans('lang.service_questions_management') }}</span>
                    </div>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        @if ($questions->isNotEmpty())
                            <a href="{{ route('eServices.questions.preview', $eService->id) }}"
                                class="btn btn-default btn-sm" target="_blank">
                                <i class="fas fa-eye mr-1"></i><span
                                    class="d-none d-lg-inline-block">{{ trans('lang.preview_wizard') }}</span>
                            </a>
                        @endif
                        <a href="{{ route('eServices.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i><span
                                class="d-none d-lg-inline-block">{{ trans('lang.back') }}</span>
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <!-- Add Question Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <div class="d-flex align-items-center" style="gap:8px">
                            <i class="fas fa-plus-circle" style="color:var(--primary)"></i>
                            <span style="font-size:13px;font-weight:600">{{ trans('lang.add_question') }}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('eServices.questions.store', $eService->id) }}" method="POST"
                            id="addQuestionForm">
                            @csrf

                            {{-- Row 1: Question text --}}
                            <div class="form-group">
                                <label class="form-label">{{ trans('lang.question') }} <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="question" id="question" class="form-control" required
                                    maxlength="255" placeholder="e.g., What is the size of your property?">
                            </div>

                            {{-- Row 2: Description + Placeholder --}}
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">{{ trans('lang.description') }} <small
                                                class="text-muted">(Optional)</small></label>
                                        <textarea name="description" id="description" class="form-control" rows="2" maxlength="1000"
                                            placeholder="Additional context or help text for this question"></textarea>
                                        <small class="form-text text-muted"><span id="descriptionCount">0</span>/1000
                                            characters</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">{{ trans('lang.placeholder_text') }} <small
                                                class="text-muted">(Optional)</small></label>
                                        <input type="text" name="placeholder_text" id="placeholder_text"
                                            class="form-control" maxlength="100" placeholder="e.g., Enter square feet">
                                        <small class="form-text text-muted"><span id="placeholderCount">0</span>/100
                                            characters</small>
                                    </div>
                                </div>
                            </div>

                            {{-- Row 3: Type + Required + Active + Depends On --}}
                            <div class="row align-items-end">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">{{ trans('lang.type') }} <span
                                                class="text-danger">*</span></label>
                                        <select name="type" id="type" class="form-control" required>
                                            <option value="text">{{ trans('lang.text') }}</option>
                                            <option value="number">{{ trans('lang.number') }}</option>
                                            <option value="select">{{ trans('lang.single_choice') }} (Dropdown)</option>
                                            <option value="radio">{{ trans('lang.single_choice') }} (Radio)</option>
                                            <option value="multiselect">{{ trans('lang.multi_choice') }} (Dropdown)
                                            </option>
                                            <option value="checkbox">{{ trans('lang.multi_choice') }} (Checkbox)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">{{ trans('lang.depends_on') }} <small
                                                class="text-muted">(Optional)</small></label>
                                        <select name="depends_on_question_id" id="depends_on_question_id"
                                            class="form-control">
                                            <option value="">None</option>
                                            @foreach ($questions as $q)
                                                <option value="{{ $q->id }}">{{ $q->question }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">&nbsp;</label>
                                        <div class="d-flex align-items-center" style="gap:20px;padding-top:6px">
                                            <div class="d-flex align-items-center" style="gap:6px">
                                                <div class="icheck-{{ setting('theme_color') }}">
                                                    <input type="checkbox" name="required" id="required"
                                                        value="1">
                                                    <label for="required" class="mb-0"></label>
                                                </div>
                                                <span class="form-label mb-0">{{ trans('lang.required') }}</span>
                                            </div>
                                            <div class="d-flex align-items-center" style="gap:6px">
                                                <div class="icheck-{{ setting('theme_color') }}">
                                                    <input type="checkbox" name="is_active" id="is_active"
                                                        value="1" checked>
                                                    <label for="is_active" class="mb-0"></label>
                                                </div>
                                                <span class="form-label mb-0">{{ trans('lang.active') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Dependency Logic (shown when depends_on is selected) --}}
                            <div id="dependencySection" style="display:none">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="form-label">{{ trans('lang.dependency_logic') }}</label>
                                            <select name="dependency_logic" id="dependency_logic" class="form-control">
                                                <option value="equals">Equals</option>
                                                <option value="not_equals">Not Equals</option>
                                                <option value="contains">Contains</option>
                                                <option value="not_contains">Not Contains</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="form-group">
                                            <label class="form-label">{{ trans('lang.depends_on_answer') }}</label>
                                            <select name="depends_on_answer" id="depends_on_answer_select"
                                                class="form-control" style="display:none">
                                                <option value="">Select an option</option>
                                            </select>
                                            <input type="text" name="depends_on_answer" id="depends_on_answer_text"
                                                class="form-control" placeholder="Enter the answer value"
                                                style="display:none">
                                            <small class="form-text text-muted">This question will only show if the parent
                                                question matches this condition</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Options Section (shown for choice types) --}}
                            <div id="optionsSection" style="display:none">
                                <div class="border-top pt-3 mt-1 mb-3">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <label class="form-label mb-0">{{ trans('lang.options') }} <span
                                                class="text-danger">*</span>
                                            <small class="text-muted font-weight-normal ml-1">Add at least 2
                                                options</small>
                                        </label>
                                        {{-- Pricing Impact icheck toggle --}}
                                        <div class="d-flex align-items-center" style="gap:6px">
                                            <div class="icheck-{{ setting('theme_color') }}">
                                                <input type="checkbox" name="pricing_impact" id="pricingImpact"
                                                    value="1">
                                                <label for="pricingImpact" class="mb-0"></label>
                                            </div>
                                            <span class="form-label mb-0">Enable Price Impact</span>
                                        </div>
                                    </div>

                                    {{-- Price Modifier Unit (shown when pricing impact enabled) --}}
                                    <div id="priceModifierUnitSection" style="display:none" class="mb-3">
                                        <div class="row">
                                            <div class="col-md-5">
                                                <div class="form-group mb-0">
                                                    <label
                                                        class="form-label">{{ trans('lang.price_modifier_unit') }}</label>
                                                    <select name="price_modifier_unit" id="price_modifier_unit"
                                                        class="form-control">
                                                        <option value="fixed">Fixed Amount (e.g., +$25)</option>
                                                        <option value="hourly">Per Hour (e.g., +$25/hour)</option>
                                                        <option value="per_minute">Per Minute (e.g., +$2/minute)</option>
                                                    </select>
                                                    <small class="form-text text-muted">How should the price modifier be
                                                        calculated?</small>
                                                </div>
                                            </div>
                                            <div class="col-md-7 d-flex align-items-center">
                                                <small class="text-muted">
                                                    <strong>Fixed:</strong> One-time charge &nbsp;|&nbsp;
                                                    <strong>Hourly:</strong> Multiplied by hours &nbsp;|&nbsp;
                                                    <strong>Per Minute:</strong> Multiplied by minutes
                                                </small>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="optionsList" class="mb-2"></div>
                                    <button type="button" class="btn btn-sm btn-default" id="addOptionBtn">
                                        <i class="fas fa-plus mr-1"></i>Add Option
                                    </button>
                                </div>
                            </div>

                            {{-- Submit Row --}}
                            <div class="border-top pt-3 mt-2">
                                <div class="d-flex" style="gap:8px">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-plus mr-1"></i>{{ trans('lang.add_question') }}
                                    </button>
                                    <button type="button" class="btn btn-default" id="resetFormBtn">
                                        <i class="fas fa-undo mr-1"></i>Reset
                                    </button>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>

                <!-- Questions List -->
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center" style="gap:8px">
                            <i class="fas fa-list" style="color:var(--primary)"></i>
                            <span style="font-size:13px;font-weight:600">{{ trans('lang.questions_list') }}</span>
                            <span class="badge badge-secondary" title="Maximum 20 questions allowed per service">
                                {{ $questions->count() }} / 20 max
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($questions->isEmpty())
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i> No questions yet
                            </div>
                        @else
                            {{-- Bulk Action Toolbar --}}
                            <form id="bulkActionForm" action="{{ route('eServices.questions.bulk', $eService->id) }}"
                                method="POST">
                                @csrf
                                <div id="bulkActionBar" class="d-none mb-3 p-2 bg-light border rounded align-items-center"
                                    style="gap:8px">
                                    <span id="bulkSelectedCount" class="text-muted"
                                        style="font-size:13px;min-width:80px"></span>
                                    <button type="button" data-bulk="activate"
                                        class="btn btn-sm btn-success bulkSubmitBtn">
                                        <i class="fa fa-eye mr-1"></i>Activate
                                    </button>
                                    <button type="button" data-bulk="deactivate"
                                        class="btn btn-sm btn-warning bulkSubmitBtn">
                                        <i class="fa fa-eye-slash mr-1"></i>Deactivate
                                    </button>
                                    <button type="button" data-bulk="delete"
                                        class="btn btn-sm btn-danger bulkSubmitBtn">
                                        <i class="fa fa-trash mr-1"></i>Delete
                                    </button>
                                    <button type="button" class="btn btn-sm btn-default ml-auto" id="bulkCancelBtn">
                                        <i class="fa fa-times mr-1"></i>Cancel
                                    </button>
                                </div>
                                {{-- Hidden inputs injected at submit time --}}
                                <div id="bulkCheckboxContainer">
                                    <input type="hidden" name="bulk_action" id="bulkActionInput" value="">
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-hover" id="questionsTable">
                                    <thead>
                                        <tr>
                                            <th width="40">
                                                <input type="checkbox" id="selectAllQuestions" title="Select all">
                                            </th>
                                            <th width="60" title="Drag rows to reorder questions"
                                                style="cursor:default">
                                                <i class="fa fa-arrows-alt text-muted mr-1"
                                                    style="font-size:11px"></i>Order
                                            </th>
                                            <th>Question</th>
                                            <th width="100">Type</th>
                                            <th>Options</th>
                                            <th width="80">Status</th>
                                            <th width="80">Pricing</th>
                                            <th width="80">Required</th>
                                            <th width="80">Depends</th>
                                            <th width="150">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="questionsSortable">
                                        @foreach ($questions as $question)
                                            <tr data-id="{{ $question->id }}"
                                                class="{{ !$question->is_active ? 'table-secondary' : '' }}">
                                                <td>
                                                    <input type="checkbox" class="questionCheckbox"
                                                        value="{{ $question->id }}">
                                                </td>
                                                <td>
                                                    <span class="handle text-muted"
                                                        style="cursor:move;font-size:15px;padding:2px 4px"
                                                        title="Drag to reorder">
                                                        <i class="fa fa-grip-vertical"></i>
                                                    </span>
                                                    <small class="text-muted ml-1">{{ $question->order }}</small>
                                                </td>
                                                <td>
                                                    <strong>{{ $question->question }}</strong>
                                                    @if ($question->description)
                                                        <br><small
                                                            class="text-muted">{{ Str::limit($question->description, 50) }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge badge-info">{{ ucfirst($question->type) }}</span>
                                                </td>
                                                <td>
                                                    @if (in_array($question->type, ['select', 'multiselect', 'radio', 'checkbox']))
                                                        @php $options = $question->options_array; @endphp
                                                        @if (count($options) > 0)
                                                            <small>
                                                                @foreach (array_slice($options, 0, 2) as $opt)
                                                                    {{ is_array($opt) ? $opt['label'] ?? ($opt['value'] ?? $opt) : $opt }}{{ !$loop->last ? ', ' : '' }}
                                                                @endforeach
                                                                @if (count($options) > 2)
                                                                    <span class="text-muted">...
                                                                        (+{{ count($options) - 2 }})
                                                                    </span>
                                                                @endif
                                                            </small>
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <!-- EXT-10: Status Badge -->
                                                <td>
                                                    @if ($question->is_active)
                                                        <span class="badge badge-success">Active</span>
                                                    @else
                                                        <span class="badge badge-secondary">Inactive</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($question->pricing_impact)
                                                        <span class="badge badge-success"
                                                            title="Unit: {{ ucfirst($question->price_modifier_unit ?? 'fixed') }}">
                                                            <i class="fa fa-dollar-sign"></i> Yes
                                                        </span>
                                                        @if ($question->price_modifier_unit && $question->price_modifier_unit !== 'fixed')
                                                            <br><small
                                                                class="text-muted">{{ ucfirst(str_replace('_', ' ', $question->price_modifier_unit)) }}</small>
                                                        @endif
                                                    @else
                                                        <span class="badge badge-secondary">No</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($question->required)
                                                        <span class="badge badge-danger">Yes</span>
                                                    @else
                                                        <span class="badge badge-secondary">No</span>
                                                    @endif
                                                </td>
                                                <!-- EXT-9: Dependency Indicator -->
                                                <td>
                                                    @if ($question->depends_on_question_id)
                                                        <span class="badge badge-warning"
                                                            title="Depends on: {{ $question->dependsOn->question ?? 'N/A' }}">
                                                            <i class="fa fa-link"></i> Yes
                                                        </span>
                                                    @else
                                                        <span class="badge badge-secondary">No</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <!-- EXT-10: Toggle Status Button -->
                                                    <div class="d-flex align-items-center justify-content-center"
                                                        style="gap:4px;height:100%">
                                                        <button type="button"
                                                            class="btn btn-sm dt-action-secondary toggleStatusBtn"
                                                            data-id="{{ $question->id }}"
                                                            data-status="{{ $question->is_active ? '1' : '0' }}"
                                                            title="{{ $question->is_active ? 'Deactivate' : 'Activate' }}">
                                                            <i
                                                                class="fa fa-{{ $question->is_active ? 'eye-slash' : 'eye' }}"></i>
                                                        </button>
                                                        <button type="button"
                                                            class="btn btn-sm dt-action-edit editQuestionBtn"
                                                            data-id="{{ $question->id }}"
                                                            data-question="{{ $question->question }}"
                                                            data-description="{{ $question->description ?? '' }}"
                                                            data-placeholder="{{ $question->placeholder_text ?? '' }}"
                                                            data-type="{{ $question->type }}"
                                                            data-options='{{ json_encode($question->options_array) }}'
                                                            data-pricing-impact="{{ $question->pricing_impact ? '1' : '0' }}"
                                                            data-price-modifier-unit="{{ $question->price_modifier_unit ?? 'fixed' }}"
                                                            data-required="{{ $question->required ? '1' : '0' }}"
                                                            data-is-active="{{ $question->is_active ? '1' : '0' }}"
                                                            data-depends-on="{{ $question->depends_on_question_id ?? '' }}"
                                                            data-depends-answer="{{ $question->depends_on_answer_string }}"
                                                            data-depends-logic="{{ $question->dependency_logic ?? 'equals' }}">
                                                            <i class="fa fa-edit"></i>
                                                        </button>
                                                        <button type="button"
                                                            class="btn btn-sm dt-action-delete deleteQuestionBtn"
                                                            title="Delete question" data-id="{{ $question->id }}"
                                                            data-question="{{ e($question->question) }}"
                                                            data-has-dependents="{{ $question->dependentQuestions->isNotEmpty() ? '1' : '0' }}"
                                                            data-action="{{ route('eServices.questions.destroy', [$eService->id, $question->id]) }}">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteQuestionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fa fa-exclamation-triangle mr-2"></i>Delete Question</h5>
                    <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="mb-1">You are about to permanently delete this question:</p>
                    <p class="font-weight-bold mb-3 p-2 bg-light rounded" id="deleteQuestionName"
                        style="word-break:break-word;font-size:14px"></p>
                    <div class="alert alert-danger py-2 mb-2" style="font-size:13px">
                        <i class="fa fa-exclamation-circle mr-1"></i>
                        <strong>This action cannot be undone.</strong> The question and all its configuration will be
                        permanently removed.
                    </div>
                    <div id="deleteWarningDependents" class="alert alert-warning py-2 mb-0"
                        style="display:none;font-size:13px">
                        <i class="fa fa-link mr-1"></i>
                        <strong>Dependency Warning:</strong> Other questions depend on this one. Deleting it will remove
                        their dependency condition automatically.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        <i class="fa fa-times mr-1"></i>Cancel
                    </button>
                    <form id="deleteQuestionForm" method="POST" style="display:inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="fa fa-trash mr-1"></i>Yes, Delete Question
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editQuestionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="editQuestionForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Question</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="editQuestion">Question <span class="text-danger">*</span></label>
                            <input type="text" name="question" id="editQuestion" class="form-control" required>
                        </div>

                        <!-- EXT-7: Description and Placeholder -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="editDescription">Description <small
                                            class="text-muted">(Optional)</small></label>
                                    <textarea name="description" id="editDescription" class="form-control" rows="2" maxlength="1000"></textarea>
                                    <small class="form-text text-muted">
                                        <span id="editDescriptionCount">0</span>/1000 characters
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="editPlaceholder">Placeholder Text <small
                                            class="text-muted">(Optional)</small></label>
                                    <input type="text" name="placeholder_text" id="editPlaceholder"
                                        class="form-control" maxlength="100">
                                    <small class="form-text text-muted">
                                        <span id="editPlaceholderCount">0</span>/100 characters
                                    </small>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="editType">Type <span class="text-danger">*</span></label>
                            <select name="type" id="editType" class="form-control" required>
                                <option value="text">Text</option>
                                <option value="number">Number</option>
                                <option value="date">Date</option>
                                <option value="select">Select</option>
                                <option value="multiselect">Multiselect</option>
                                <option value="radio">Radio</option>
                                <option value="checkbox">Checkbox</option>
                            </select>
                        </div>

                        <!-- Edit Options Section -->
                        <div id="editOptionsSection" style="display: none;">
                            <div class="form-group">
                                <label>Options <span class="text-danger">*</span></label>

                                <!-- Pricing Impact Toggle -->
                                <div class="custom-control custom-checkbox mb-3 bg-light p-3 rounded">
                                    <input type="checkbox" name="pricing_impact" id="editPricingImpact"
                                        class="custom-control-input" value="1">
                                    <label class="custom-control-label" for="editPricingImpact">
                                        <strong>Enable Price Impact</strong>
                                        <small class="d-block text-muted">Each option can have different price
                                            impact</small>
                                    </label>
                                </div>

                                <!-- EXT-8: Price Modifier Unit -->
                                <div id="editPriceModifierUnitSection" style="display: none;"
                                    class="mb-3 bg-light p-3 rounded">
                                    <div class="form-group mb-0">
                                        <label for="edit_price_modifier_unit">Price Modifier Unit</label>
                                        <select name="price_modifier_unit" id="edit_price_modifier_unit"
                                            class="form-control">
                                            <option value="fixed">Fixed Amount (e.g., +$25)</option>
                                            <option value="hourly">Per Hour (e.g., +$25/hour)</option>
                                            <option value="per_minute">Per Minute (e.g., +$2/minute)</option>
                                        </select>
                                    </div>
                                </div>

                                <div id="editOptionsList" class="mb-2">
                                    <!-- Options will be loaded here -->
                                </div>
                                <button type="button" class="btn btn-sm btn-success" id="editAddOptionBtn">
                                    <i class="fa fa-plus"></i> Add Option
                                </button>
                            </div>
                        </div>

                        <!-- EXT-9: Dependency Configuration -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="editDependsOn">Depends On <small
                                            class="text-muted">(Optional)</small></label>
                                    <select name="depends_on_question_id" id="editDependsOn" class="form-control">
                                        <option value="">None</option>
                                        @foreach ($questions as $q)
                                            <option value="{{ $q->id }}">{{ $q->question }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="editDependencyLogic">Dependency Logic</label>
                                    <select name="dependency_logic" id="editDependencyLogic" class="form-control">
                                        <option value="equals">Equals</option>
                                        <option value="not_equals">Not Equals</option>
                                        <option value="contains">Contains</option>
                                        <option value="not_contains">Not Contains</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div id="editDependencyAnswerSection" style="display: none;">
                            <div class="form-group">
                                <label for="editDependsAnswer">Depends On Answer</label>
                                <select name="depends_on_answer" id="editDependsAnswer_select" class="form-control"
                                    style="display: none;">
                                    <option value="">Select an option</option>
                                </select>
                                <input type="text" name="depends_on_answer" id="editDependsAnswer_text"
                                    class="form-control" style="display: none;">
                                <small class="form-text text-muted">This question will only show if the parent question
                                    matches this condition</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" name="required" id="editRequired"
                                            class="custom-control-input" value="1">
                                        <label class="custom-control-label" for="editRequired">Required</label>
                                    </div>
                                </div>
                            </div>
                            <!-- EXT-10: Active Status -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" name="is_active" id="editIsActive"
                                            class="custom-control-input" value="1">
                                        <label class="custom-control-label" for="editIsActive">Active</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('css_lib')
    @include('layouts.datatables_css')
@endpush

@push('scripts_lib')
    @include('layouts.datatables_js')
    <script src="{{ asset('vendor/jquery-ui/jquery-ui.min.js') }}"></script>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            console.log('Document ready - Service Questions page loaded');
            console.log('Depends On dropdown exists:', $('#depends_on_question_id').length);

            let optionCounter = 0;
            const typesWithOptions = ['select', 'multiselect', 'radio', 'checkbox'];

            // Create option input with pricing
            function createOptionInput(label = '', priceImpact = 0, pricingEnabled = false) {
                optionCounter++;
                const priceField = pricingEnabled ? `
                    <input type="number" name="option_prices[]" class="form-control option-price" 
                           value="${priceImpact}" placeholder="Price impact" step="0.01" style="width: 150px;">
                ` : `
                    <input type="hidden" name="option_prices[]" class="option-price" value="0">
                `;

                return `
                    <div class="input-group mb-2 option-input-group">
                        <input type="text" name="option_labels[]" class="form-control option-label" 
                               value="${label}" placeholder="Option text" required>
                        ${priceField}
                        <div class="input-group-append">
                            <button type="button" class="btn btn-danger btn-sm removeOptionBtn">
                                <i class="fa fa-times"></i>
                            </button>
                        </div>
                    </div>
                `;
            }

            // Toggle options section
            function toggleOptionsSection(typeSelect, optionsSection, optionsList) {
                const selectedType = $(typeSelect).val();

                if (typesWithOptions.includes(selectedType)) {
                    $(optionsSection).show();
                    if ($(optionsList).children().length === 0) {
                        $(optionsList).append(createOptionInput());
                        $(optionsList).append(createOptionInput());
                    }
                } else {
                    $(optionsSection).hide();
                    $(optionsList).empty();
                }
            }

            // Toggle pricing fields
            function togglePricingFields(pricingCheckbox, optionsList) {
                const enabled = $(pricingCheckbox).is(':checked');

                $(optionsList).find('.option-input-group').each(function() {
                    const label = $(this).find('.option-label').val();
                    const price = $(this).find('.option-price').val() || 0;
                    $(this).replaceWith(createOptionInput(label, price, enabled));
                });
            }

            // Add Question Form - Type change
            $('#type').on('change', function() {
                toggleOptionsSection('#type', '#optionsSection', '#optionsList');
            });

            // Add Question Form - Pricing toggle
            $('#pricingImpact').on('change', function() {
                togglePricingFields('#pricingImpact', '#optionsList');
            });

            // Add Question Form - Add option
            $('#addOptionBtn').on('click', function() {
                const pricingEnabled = $('#pricingImpact').is(':checked');
                $('#optionsList').append(createOptionInput('', 0, pricingEnabled));
            });

            // Remove option
            $(document).on('click', '.removeOptionBtn', function() {
                $(this).closest('.option-input-group').remove();
            });

            // Reset Add Question Form
            $('#resetFormBtn').on('click', function() {
                // Reset all text inputs and selects to default
                $('#addQuestionForm')[0].reset();

                // Hide conditional sections
                $('#optionsSection').hide();
                $('#optionsList').empty();
                $('#dependencySection').hide();
                $('#depends_on_answer_select').hide().empty().attr('name', '');
                $('#depends_on_answer_text').hide().val('').attr('name', 'depends_on_answer');
                $('#priceModifierUnitSection').hide();

                // Reset character counters
                $('#descriptionCount').text('0');
                $('#placeholderCount').text('0');
            });

            // Edit Modal - Type change
            $('#editType').on('change', function() {
                toggleOptionsSection('#editType', '#editOptionsSection', '#editOptionsList');
            });

            // Edit Modal - Pricing toggle
            $('#editPricingImpact').on('change', function() {
                togglePricingFields('#editPricingImpact', '#editOptionsList');
            });

            // Edit Modal - Add option
            $('#editAddOptionBtn').on('click', function() {
                const pricingEnabled = $('#editPricingImpact').is(':checked');
                $('#editOptionsList').append(createOptionInput('', 0, pricingEnabled));
            });

            // DataTables (column sorting) + Sortable (drag-and-drop reorder)
            @if ($questions->isNotEmpty())
                var questionsTable = $('#questionsTable').DataTable({
                    paging: false,
                    info: false,
                    searching: false,
                    ordering: true,
                    order: [],
                    columnDefs: [{
                            orderable: false,
                            targets: [0, 1, 4, 9]
                        } // Checkbox, Order(drag), Options, Actions
                    ],
                    language: {
                        emptyTable: 'No questions found'
                    }
                });

                // Attach Sortable to DataTables' rendered tbody to avoid conflict
                try {
                    $(questionsTable.table().body()).sortable({
                        handle: '.handle',
                        update: function() {
                            const order = [];
                            $(questionsTable.table().body()).find('tr').each(function(index) {
                                order.push({
                                    id: $(this).data('id'),
                                    order: index + 1
                                });
                            });
                            $.ajax({
                                url: "{{ route('eServices.questions.reorder', $eService->id) }}",
                                method: 'POST',
                                data: {
                                    _token: '{{ csrf_token() }}',
                                    order: order
                                },
                                success: function(response) {
                                    if (response.success) location.reload();
                                }
                            });
                        }
                    });
                } catch (e) {
                    console.error('Sortable init failed:', e.message);
                }
            @endif

            // EXT-7: Character counters for description and placeholder
            $('#description').on('input', function() {
                $('#descriptionCount').text($(this).val().length);
            });

            $('#placeholder_text').on('input', function() {
                $('#placeholderCount').text($(this).val().length);
            });

            $('#editDescription').on('input', function() {
                $('#editDescriptionCount').text($(this).val().length);
            });

            $('#editPlaceholder').on('input', function() {
                $('#editPlaceholderCount').text($(this).val().length);
            });

            // EXT-8: Show/hide price modifier unit section
            $('#pricingImpact').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#priceModifierUnitSection').show();
                } else {
                    $('#priceModifierUnitSection').hide();
                }
                togglePricingFields('#pricingImpact', '#optionsList');
            });

            $('#editPricingImpact').on('change', function() {
                if ($(this).is(':checked')) {
                    $('#editPriceModifierUnitSection').show();
                } else {
                    $('#editPriceModifierUnitSection').hide();
                }
                togglePricingFields('#editPricingImpact', '#editOptionsList');
            });

            // EXT-9: Show/hide dependency answer section
            $(document).on('change', '#depends_on_question_id', function() {
                console.log('Depends On changed:', $(this).val());
                if ($(this).val()) {
                    $('#dependencySection').show();
                    updateDependsOnAnswerField('depends_on_question_id', 'depends_on_answer_select',
                        'depends_on_answer_text');
                } else {
                    $('#dependencySection').hide();
                    $('#depends_on_answer_select').hide();
                    $('#depends_on_answer_text').hide();
                }
            });

            $(document).on('change', '#editDependsOn', function() {
                console.log('Edit Depends On changed:', $(this).val());
                if ($(this).val()) {
                    $('#editDependencyAnswerSection').show();
                    updateDependsOnAnswerField('editDependsOn', 'editDependsAnswer_select',
                        'editDependsAnswer_text');
                } else {
                    $('#editDependencyAnswerSection').hide();
                    $('#editDependsAnswer_select').hide();
                    $('#editDependsAnswer_text').hide();
                }
            });

            // Function to update depends_on_answer field based on parent question type
            function updateDependsOnAnswerField(dependsOnSelectId, answerSelectId, answerTextId, callback) {
                const selectedQuestionId = $('#' + dependsOnSelectId).val();

                if (!selectedQuestionId) {
                    $('#' + answerSelectId).hide();
                    $('#' + answerTextId).hide();
                    if (callback) callback();
                    return;
                }

                // Find the selected question from the table
                const questionRow = $('tr[data-id="' + selectedQuestionId + '"]');
                if (questionRow.length === 0) {
                    // Question not found, show text input
                    $('#' + answerSelectId).hide();
                    $('#' + answerTextId).show();
                    if (callback) callback();
                    return;
                }

                // Use .attr() not .data() to avoid jQuery cache issues
                const editBtn = questionRow.find('.editQuestionBtn');
                const questionType = editBtn.attr('data-type');
                const optionsAttr = editBtn.attr('data-options');

                const typesWithOptions = ['select', 'multiselect', 'radio', 'checkbox'];

                if (typesWithOptions.includes(questionType)) {
                    let options = [];
                    try {
                        const parsed = JSON.parse(optionsAttr);
                        options = Array.isArray(parsed) ? parsed : [];
                    } catch (e) {
                        options = [];
                    }

                    if (Array.isArray(options) && options.length > 0) {
                        $('#' + answerSelectId).empty();
                        $('#' + answerSelectId).append('<option value="">Select an option</option>');
                        options.forEach(function(option) {
                            const label = typeof option === 'object' ? (option.label || '') : option;
                            $('#' + answerSelectId).append(
                                $('<option>').val(label).text(label)
                            );
                        });
                        $('#' + answerTextId).hide().attr('name', '');
                        $('#' + answerSelectId).show().attr('name', 'depends_on_answer');
                        if (callback) callback();
                        return;
                    }
                }

                // Fallback: text input
                $('#' + answerSelectId).hide().attr('name', '');
                $('#' + answerTextId).show().attr('name', 'depends_on_answer');
                if (callback) callback();
            }

            // EXT-10: Toggle question status
            $('.toggleStatusBtn').on('click', function() {
                const questionId = $(this).data('id');
                const currentStatus = $(this).data('status') == '1';
                const newStatus = !currentStatus;
                const btn = $(this);

                console.log('Toggle status clicked:', questionId, 'Current:', currentStatus);

                $.ajax({
                    url: '/api/service_questions/' + questionId + '/toggle-status',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    success: function(response) {
                        console.log('Toggle success:', response);
                        if (response.success) {
                            location.reload();
                        }
                    },
                    error: function(xhr) {
                        console.error('Toggle error:', xhr);
                        alert('Error toggling status: ' + (xhr.responseJSON?.message ||
                            'Unknown error'));
                    }
                });
            });

            // Update edit button to load all new fields
            $('.editQuestionBtn').on('click', function() {
                const id = $(this).attr('data-id');
                const question = $(this).attr('data-question');
                const description = $(this).attr('data-description');
                const placeholder = $(this).attr('data-placeholder');
                const type = $(this).attr('data-type');
                const pricingImpact = $(this).attr('data-pricing-impact') == '1';
                const priceModifierUnit = $(this).attr('data-price-modifier-unit') || 'fixed';
                const required = $(this).attr('data-required') == '1';
                const isActive = $(this).attr('data-is-active') == '1';
                const dependsOn = $(this).attr('data-depends-on');
                const dependsAnswer = $(this).attr('data-depends-answer');
                const dependsLogic = $(this).attr('data-depends-logic') || 'equals';

                console.log('Edit button clicked - Raw data:', {
                    id: id,
                    type: type,
                    dependsOn: dependsOn,
                    dependsAnswer: dependsAnswer,
                });

                $('#editQuestion').val(question);
                $('#editDescription').val(description || '');
                $('#editPlaceholder').val(placeholder || '');
                // Clear options list BEFORE triggering type change to prevent
                // toggleOptionsSection() from pre-populating with blank rows
                $('#editOptionsList').empty();
                $('#editType').val(type).trigger('change');
                $('#editPricingImpact').prop('checked', pricingImpact).trigger('change');
                $('#edit_price_modifier_unit').val(priceModifierUnit);
                $('#editRequired').prop('checked', required);
                $('#editIsActive').prop('checked', isActive);
                $('#editDependsOn').val(dependsOn || '');
                $('#editDependencyLogic').val(dependsLogic);

                // Update character counters
                $('#editDescriptionCount').text((description || '').length);
                $('#editPlaceholderCount').text((placeholder || '').length);

                // Show/hide sections
                if (pricingImpact) {
                    $('#editPriceModifierUnitSection').show();
                } else {
                    $('#editPriceModifierUnitSection').hide();
                }

                if (dependsOn) {
                    $('#editDependencyAnswerSection').show();
                    updateDependsOnAnswerField('editDependsOn', 'editDependsAnswer_select',
                        'editDependsAnswer_text',
                        function() {
                            const value = dependsAnswer || '';
                            const $select = $('#editDependsAnswer_select');
                            const $text = $('#editDependsAnswer_text');
                            // Use css('display') not is(':visible') — parent visibility irrelevant here
                            if ($select.css('display') !== 'none') {
                                $select.val(value);
                            } else {
                                $text.val(value);
                            }
                        });
                } else {
                    $('#editDependencyAnswerSection').hide();
                    $('#editDependsAnswer_select').hide();
                    $('#editDependsAnswer_text').hide();
                }

                if (typesWithOptions.includes(type)) {
                    $('#editOptionsSection').show();
                    // Clear any blank rows added by toggleOptionsSection before populating with real data
                    $('#editOptionsList').empty();

                    // Get options from data attribute - handle double-encoded JSON
                    let options = [];
                    const optionsAttr = $(this).attr('data-options');

                    if (optionsAttr && optionsAttr !== '[]') {
                        try {
                            // First parse to get the string
                            let parsed = JSON.parse(optionsAttr);
                            // If result is still a string, parse again
                            if (typeof parsed === 'string') {
                                options = JSON.parse(parsed);
                            } else if (Array.isArray(parsed)) {
                                options = parsed;
                            }
                        } catch (e) {
                            console.error('Error parsing options:', e);
                            options = [];
                        }
                    }

                    if (options && Array.isArray(options) && options.length > 0) {
                        options.forEach(function(option) {
                            let optionLabel = '';
                            let optionPrice = 0;

                            if (typeof option === 'object' && option !== null) {
                                optionLabel = option.label || '';
                                optionPrice = option.price_impact || 0;
                            } else if (typeof option === 'string') {
                                optionLabel = option;
                            }

                            $('#editOptionsList').append(createOptionInput(optionLabel, optionPrice,
                                pricingImpact));
                        });
                    } else {
                        // Add 2 empty options if none exist
                        $('#editOptionsList').append(createOptionInput('', 0, pricingImpact));
                        $('#editOptionsList').append(createOptionInput('', 0, pricingImpact));
                    }
                } else {
                    $('#editOptionsSection').hide();
                }

                const formAction = "{{ route('eServices.questions.update', [$eService->id, ':id']) }}"
                    .replace(':id', id);
                $('#editQuestionForm').attr('action', formAction);

                $('#editQuestionModal').modal('show');
            });

            // Bulk Actions
            function getCheckedIds() {
                const ids = [];
                $('.questionCheckbox:checked').each(function() {
                    ids.push($(this).val());
                });
                return ids;
            }

            function updateBulkBar() {
                const count = getCheckedIds().length;
                if (count > 0) {
                    $('#bulkActionBar').removeClass('d-none').css('display', 'flex');
                    $('#bulkSelectedCount').text(count + ' selected');
                } else {
                    $('#bulkActionBar').addClass('d-none').css('display', '');
                }
            }

            $('#selectAllQuestions').on('change', function() {
                $('.questionCheckbox').prop('checked', $(this).is(':checked'));
                updateBulkBar();
            });

            $(document).on('change', '.questionCheckbox', function() {
                const total = $('.questionCheckbox').length;
                const checked = $('.questionCheckbox:checked').length;
                $('#selectAllQuestions').prop('indeterminate', checked > 0 && checked < total);
                $('#selectAllQuestions').prop('checked', checked === total);
                updateBulkBar();
            });

            $('#bulkCancelBtn').on('click', function() {
                $('.questionCheckbox, #selectAllQuestions').prop('checked', false);
                $('#selectAllQuestions').prop('indeterminate', false);
                updateBulkBar();
            });

            $(document).on('click', '.bulkSubmitBtn', function() {
                const action = $(this).attr('data-bulk');
                const ids = getCheckedIds();
                if (ids.length === 0) return;
                if (action === 'delete') {
                    if (!confirm('Delete ' + ids.length + ' selected question(s)? This cannot be undone.'))
                        return;
                }
                $('#bulkActionInput').val(action);
                $('#bulkCheckboxContainer').find('input[name="question_ids[]"]').remove();
                ids.forEach(function(id) {
                    $('#bulkCheckboxContainer').append(
                        $('<input>').attr({
                            type: 'hidden',
                            name: 'question_ids[]',
                            value: id
                        })
                    );
                });
                $('#bulkActionForm').submit();
            });

            // Delete Question
            $(document).on('click', '.deleteQuestionBtn', function() {
                const questionName = $(this).attr('data-question');
                const action = $(this).attr('data-action');
                const hasDependents = $(this).attr('data-has-dependents') === '1';

                $('#deleteQuestionName').text(questionName);
                $('#deleteQuestionForm').attr('action', action);

                if (hasDependents) {
                    $('#deleteWarningDependents').show();
                } else {
                    $('#deleteWarningDependents').hide();
                }

                $('#deleteQuestionModal').modal('show');
            });
        });
    </script>
@endpush
