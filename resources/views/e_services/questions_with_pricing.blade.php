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
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ trans('lang.service_questions_management') }}</h3>
                    <div>
                        <a href="{{ route('eServices.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fa fa-arrow-left"></i> {{ trans('lang.back') }}
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <!-- Add Question Form -->
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">{{ trans('lang.add_question') }}</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('eServices.questions.store', $eService->id) }}" method="POST"
                            id="addQuestionForm">
                            @csrf
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="question">{{ trans('lang.question') }} <span
                                                class="text-danger">*</span></label>
                                        <input type="text" name="question" id="question" class="form-control" required
                                            maxlength="255" placeholder="e.g., What is the size of your property?">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="type">{{ trans('lang.type') }} <span
                                                class="text-danger">*</span></label>
                                        <select name="type" id="type" class="form-control" required>
                                            <option value="text">{{ trans('lang.text') }}</option>
                                            <option value="number">{{ trans('lang.number') }}</option>
                                            <option value="date">{{ trans('lang.date') }}</option>
                                            <option value="select">{{ trans('lang.select') }}</option>
                                            <option value="multiselect">{{ trans('lang.multiselect') }}</option>
                                            <option value="radio">{{ trans('lang.radio') }}</option>
                                            <option value="checkbox">{{ trans('lang.checkbox') }}</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" name="required" id="required"
                                                class="custom-control-input" value="1">
                                            <label class="custom-control-label"
                                                for="required">{{ trans('lang.required') }}</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Options Section -->
                            <div id="optionsSection" style="display: none;">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label>{{ trans('lang.options') }} <span class="text-danger">*</span></label>
                                            <small class="form-text text-muted mb-2">Add at least 2 options</small>

                                            <!-- Pricing Impact Toggle -->
                                            <div class="custom-control custom-checkbox mb-3 bg-light p-3 rounded">
                                                <input type="checkbox" name="pricing_impact" id="pricingImpact"
                                                    class="custom-control-input" value="1">
                                                <label class="custom-control-label" for="pricingImpact">
                                                    <strong>Enable Price Impact</strong>
                                                    <small class="d-block text-muted">Each option can have different price
                                                        impact</small>
                                                </label>
                                            </div>

                                            <div id="optionsList" class="mb-2">
                                                <!-- Options will be added here -->
                                            </div>
                                            <button type="button" class="btn btn-sm btn-success" id="addOptionBtn">
                                                <i class="fa fa-plus"></i> Add Option
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-plus"></i> {{ trans('lang.add_question') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Questions List -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">{{ trans('lang.questions_list') }} ({{ $questions->count() }}/20)</h5>
                    </div>
                    <div class="card-body">
                        @if ($questions->isEmpty())
                            <div class="alert alert-info">
                                <i class="fa fa-info-circle"></i> No questions yet
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th width="50">#</th>
                                            <th>Question</th>
                                            <th width="120">Type</th>
                                            <th>Options</th>
                                            <th width="100">Pricing</th>
                                            <th width="100">Required</th>
                                            <th width="150">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="questionsSortable">
                                        @foreach ($questions as $question)
                                            <tr data-id="{{ $question->id }}">
                                                <td>
                                                    <i class="fa fa-grip-vertical handle" style="cursor: move;"></i>
                                                    {{ $question->order }}
                                                </td>
                                                <td>{{ $question->question }}</td>
                                                <td>
                                                    <span class="badge badge-info">{{ ucfirst($question->type) }}</span>
                                                </td>
                                                <td>
                                                    @if (in_array($question->type, ['select', 'multiselect', 'radio', 'checkbox']))
                                                        @if (is_array($question->options) && count($question->options) > 0)
                                                            <small>
                                                                @foreach (array_slice($question->options, 0, 2) as $opt)
                                                                    {{ is_array($opt) ? $opt['label'] : $opt }}{{ !$loop->last ? ', ' : '' }}
                                                                @endforeach
                                                                @if (count($question->options) > 2)
                                                                    <span class="text-muted">...
                                                                        (+{{ count($question->options) - 2 }})</span>
                                                                @endif
                                                            </small>
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($question->pricing_impact)
                                                        <span class="badge badge-success"><i
                                                                class="fa fa-dollar-sign"></i> Yes</span>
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
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-warning editQuestionBtn"
                                                        data-id="{{ $question->id }}"
                                                        data-question="{{ $question->question }}"
                                                        data-type="{{ $question->type }}"
                                                        data-options="{{ is_array($question->options) ? json_encode($question->options) : '[]' }}"
                                                        data-pricing-impact="{{ $question->pricing_impact ? '1' : '0' }}"
                                                        data-required="{{ $question->required ? '1' : '0' }}">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                    <form
                                                        action="{{ route('eServices.questions.destroy', [$eService->id, $question->id]) }}"
                                                        method="POST" style="display: inline-block;"
                                                        onsubmit="return confirm('Are you sure?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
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

                                <div id="editOptionsList" class="mb-2">
                                    <!-- Options will be loaded here -->
                                </div>
                                <button type="button" class="btn btn-sm btn-success" id="editAddOptionBtn">
                                    <i class="fa fa-plus"></i> Add Option
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" name="required" id="editRequired" class="custom-control-input"
                                    value="1">
                                <label class="custom-control-label" for="editRequired">Required</label>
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

@push('scripts')
    <script>
        $(document).ready(function() {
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

            // Edit button click
            $('.editQuestionBtn').on('click', function() {
                const id = $(this).data('id');
                const question = $(this).data('question');
                const type = $(this).data('type');
                const optionsJson = $(this).data('options');
                const pricingImpact = $(this).data('pricing-impact') == '1';
                const required = $(this).data('required') == '1';

                $('#editQuestion').val(question);
                $('#editType').val(type);
                $('#editPricingImpact').prop('checked', pricingImpact);
                $('#editRequired').prop('checked', required);

                $('#editOptionsList').empty();

                if (typesWithOptions.includes(type)) {
                    $('#editOptionsSection').show();

                    let options = [];
                    try {
                        options = typeof optionsJson === 'string' ? JSON.parse(optionsJson) : optionsJson;
                    } catch (e) {
                        options = [];
                    }

                    if (Array.isArray(options) && options.length > 0) {
                        options.forEach(function(option) {
                            if (typeof option === 'object' && option.label) {
                                $('#editOptionsList').append(createOptionInput(option.label, option
                                    .price_impact || 0, pricingImpact));
                            } else {
                                $('#editOptionsList').append(createOptionInput(option, 0,
                                    pricingImpact));
                            }
                        });
                    } else {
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

            // Sortable
            @if ($questions->isNotEmpty())
                $("#questionsSortable").sortable({
                    handle: '.handle',
                    update: function(event, ui) {
                        const order = [];
                        $('#questionsSortable tr').each(function(index) {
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
                                if (response.success) {
                                    location.reload();
                                }
                            }
                        });
                    }
                });
            @endif
        });
    </script>
@endpush
