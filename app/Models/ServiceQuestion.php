<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

/**
 * Class ServiceQuestion
 * @package App\Models
 * @version February 13, 2026, 5:57 PM UTC
 *
 * @property EService eService
 * @property string question
 * @property string type
 * @property string options
 * @property boolean required
 * @property integer e_service_id
 * @property integer order
 */
class ServiceQuestion extends Model
{
    /**
     * Validation rules
     * 
     * Milestone 2: Supported question types - text, number, single choice (select/radio), multi-choice (multiselect/checkbox)
     *
     * @var array
     */
    public static $rules = [
        'question' => 'required|max:255',
        'description' => 'nullable|max:1000',
        'placeholder_text' => 'nullable|max:100',
        'type' => 'required|in:text,number,select,multiselect,radio,checkbox',
        'e_service_id' => 'required|exists:e_services,id',
        'order' => 'required|integer|min:0',
        'price_modifier_type' => 'nullable|in:percentage,fixed,multiplier',
        'price_modifier_value' => 'nullable|numeric|min:0',
        'price_modifier_unit' => 'nullable|in:fixed,hourly,per_minute'
    ];

    /**
     * Business Rule BR-PRICING-01: Pricing impact requires both type and value
     * Validates pricing configuration completeness
     */
    public static function validatePricingImpact($data)
    {
        $pricingImpact = $data['pricing_impact'] ?? false;
        $modifierType = $data['price_modifier_type'] ?? null;
        $modifierValue = $data['price_modifier_value'] ?? null;

        if ($pricingImpact) {
            if (empty($modifierType)) {
                throw new \Exception('Pricing impact requires price_modifier_type to be set (BR-PRICING-01)');
            }
            if ($modifierValue === null || $modifierValue === '') {
                throw new \Exception('Pricing impact requires price_modifier_value to be set (BR-PRICING-01)');
            }
            if (!in_array($modifierType, ['percentage', 'fixed', 'multiplier'])) {
                throw new \Exception('Invalid price_modifier_type. Must be: percentage, fixed, or multiplier (BR-PRICING-01)');
            }
            if ($modifierValue < 0) {
                throw new \Exception('price_modifier_value must be a positive number (BR-PRICING-01)');
            }
        }

        return true;
    }

    /**
     * Business Rule BR-SQ-01: Service can have 0 to 20 questions
     * Validates question count before creation
     */
    public static function validateQuestionLimit($serviceId)
    {
        $count = self::where('e_service_id', $serviceId)->count();
        if ($count >= 20) {
            throw new \Exception('Service cannot have more than 20 questions (BR-SQ-01)');
        }
        return true;
    }

    /**
     * Business Rule BR-SQ-03: Select/multiselect/radio/checkbox must have at least 2 options
     * Validates options for select/multiselect/radio/checkbox types
     */
    public static function validateOptions($type, $options)
    {
        if (in_array($type, ['select', 'multiselect', 'radio', 'checkbox'])) {
            $optionsArray = is_string($options) ? json_decode($options, true) : $options;
            if (!is_array($optionsArray) || count($optionsArray) < 2) {
                throw new \Exception('Select, multiselect, radio, and checkbox questions must have at least 2 options (BR-SQ-03)');
            }
        }
        return true;
    }

    /**
     * Business Rule BR-SQ-04: Cannot delete questions referenced in bookings
     * Checks if question is used in any booking answers
     */
    public function canBeDeleted()
    {
        // Check if this question has any answers in booking_answers table
        $hasAnswers = DB::table('booking_answers')
            ->where('service_question_id', $this->id)
            ->exists();

        if ($hasAnswers) {
            throw new \Exception('Cannot delete question that has been answered in bookings (BR-SQ-04)');
        }
        return true;
    }

    /**
     * Business Rule BR-SQ-02: Question order must be unique per service
     * Validates order uniqueness within service
     */
    public static function validateOrderUniqueness($serviceId, $order, $excludeId = null)
    {
        $query = self::where('e_service_id', $serviceId)
            ->where('order', $order);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        if ($query->exists()) {
            throw new \Exception('Question order must be unique within service (BR-SQ-02)');
        }
        return true;
    }

    public $table = 'service_questions';
    public $fillable = [
        'question',
        'description',
        'placeholder_text',
        'type',
        'options',
        'validation_rules',
        'required',
        'e_service_id',
        'order',
        'is_active',
        'pricing_impact',
        'price_modifier_type',
        'price_modifier_value',
        'price_modifier_unit',
        'depends_on_question_id',
        'depends_on_answer',
        'dependency_logic'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'question' => 'string',
        'description' => 'string',
        'placeholder_text' => 'string',
        'type' => 'string',
        'options' => 'array',  // Cast to array for JSON storage
        'validation_rules' => 'array',  // Cast to array for JSON storage
        'required' => 'boolean',
        'e_service_id' => 'integer',
        'order' => 'integer',
        'is_active' => 'boolean',
        'pricing_impact' => 'boolean',
        'price_modifier_value' => 'decimal:2',
        'price_modifier_unit' => 'string',
        'depends_on_answer' => 'array',
        'dependency_logic' => 'string'
    ];

    // Removed $hidden for options - we need it accessible in views

    /**
     * New Attributes
     *
     * @var array
     */
    protected $appends = ['custom_fields'];

    /**
     * Get the options as an array, handling both JSON string and array formats
     *
     * @return array
     */
    public function getOptionsArrayAttribute(): array
    {
        $options = $this->options;

        if (is_null($options)) {
            return [];
        }

        if (is_string($options)) {
            $decoded = json_decode($options, true);
            return is_array($decoded) ? $decoded : [];
        }

        if (is_array($options)) {
            return $options;
        }

        return [];
    }

    /**
     * Get depends_on_answer as a plain string, safely handling both
     * JSON array format ["Yes"] and plain string "Yes" in the DB.
     */
    public function getDependsOnAnswerStringAttribute(): string
    {
        $raw = $this->getRawOriginal('depends_on_answer');

        if (is_null($raw) || $raw === '') {
            return '';
        }

        // Try to decode as JSON array
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded[0] ?? '';
        }

        // Plain string stored directly
        return (string) $raw;
    }

    public function getCustomFieldsAttribute()
    {
        $hasCustomField = in_array(static::class, setting('custom_field_models', []));
        if (!$hasCustomField) {
            return [];
        }
        $array = $this->customFieldsValues()
            ->join('custom_fields', 'custom_fields.id', '=', 'custom_field_values.custom_field_id')
            ->where('custom_fields.in_table', '=', true)
            ->get()->toArray();

        return convertToAssoc($array, 'name');
    }

    public function customFieldsValues()
    {
        return $this->morphMany('App\Models\CustomFieldValue', 'customizable');
    }

    /**
     * @return BelongsTo
     **/
    public function eService(): BelongsTo
    {
        return $this->belongsTo(EService::class, 'e_service_id', 'id');
    }

    /**
     * Scope: Filter only active questions
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Filter only inactive questions
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Toggle the is_active status of the question
     * 
     * @return bool New status after toggle
     */
    public function toggleStatus()
    {
        $this->is_active = !$this->is_active;
        $this->save();

        return $this->is_active;
    }

    /**
     * Relationship: Question this question depends on
     * 
     * @return BelongsTo
     */
    public function dependsOn(): BelongsTo
    {
        return $this->belongsTo(ServiceQuestion::class, 'depends_on_question_id');
    }

    /**
     * Relationship: Questions that depend on this question
     * 
     * @return HasMany
     */
    public function dependentQuestions(): HasMany
    {
        return $this->hasMany(ServiceQuestion::class, 'depends_on_question_id');
    }

    /**
     * Check if this question has a dependency
     * 
     * @return bool
     */
    public function hasDependency(): bool
    {
        return !is_null($this->depends_on_question_id);
    }

    /**
     * Evaluate if dependency condition is met
     * 
     * @param mixed $answer The answer to the parent question
     * @return bool
     */
    public function evaluateDependency($answer): bool
    {
        if (!$this->hasDependency()) {
            return true; // No dependency, always show
        }

        $expectedAnswer = $this->depends_on_answer;

        switch ($this->dependency_logic) {
            case 'equals':
                return $this->evaluateEquals($answer, $expectedAnswer);

            case 'not_equals':
                return !$this->evaluateEquals($answer, $expectedAnswer);

            case 'contains':
                return $this->evaluateContains($answer, $expectedAnswer);

            case 'not_contains':
                return !$this->evaluateContains($answer, $expectedAnswer);

            default:
                return true;
        }
    }

    /**
     * Evaluate equals logic
     * 
     * @param mixed $answer
     * @param mixed $expectedAnswer
     * @return bool
     */
    protected function evaluateEquals($answer, $expectedAnswer): bool
    {
        // Handle array answers (multiselect, checkbox)
        if (is_array($answer) && is_array($expectedAnswer)) {
            sort($answer);
            sort($expectedAnswer);
            return $answer === $expectedAnswer;
        }

        // Handle single value
        return $answer == $expectedAnswer;
    }

    /**
     * Evaluate contains logic
     * 
     * @param mixed $answer
     * @param mixed $expectedAnswer
     * @return bool
     */
    protected function evaluateContains($answer, $expectedAnswer): bool
    {
        // If answer is array, check if it contains any expected value
        if (is_array($answer)) {
            $expectedValues = is_array($expectedAnswer) ? $expectedAnswer : [$expectedAnswer];
            return !empty(array_intersect($answer, $expectedValues));
        }

        // If answer is string, check if it contains expected string
        if (is_string($answer) && is_string($expectedAnswer)) {
            return stripos($answer, $expectedAnswer) !== false;
        }

        return false;
    }
}
