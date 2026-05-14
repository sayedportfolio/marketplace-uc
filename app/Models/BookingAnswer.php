<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class BookingAnswer
 * @package App\Models
 * @version February 22, 2026
 *
 * @property int id
 * @property int booking_id
 * @property int service_question_id
 * @property string answer
 * @property Booking booking
 * @property ServiceQuestion serviceQuestion
 */
class BookingAnswer extends Model
{
    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        'booking_id' => 'required|exists:bookings,id',
        'service_question_id' => 'required|exists:service_questions,id',
        'answer' => 'nullable'
    ];

    public $table = 'booking_answers';

    public $fillable = [
        'booking_id',
        'service_question_id',
        'answer'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'booking_id' => 'integer',
        'service_question_id' => 'integer',
        'answer' => 'string'
    ];

    /**
     * @return BelongsTo
     */
    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'id');
    }

    /**
     * @return BelongsTo
     */
    public function serviceQuestion()
    {
        return $this->belongsTo(ServiceQuestion::class, 'service_question_id', 'id');
    }
}
