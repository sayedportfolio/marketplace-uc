<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\BookingAnswer;
use App\Models\EService;
use App\Models\ServiceQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Service Question Business Rules Tests
 * Tests BR-SQ-01 to BR-SQ-06 from Milestone 02
 */
class ServiceQuestionBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = EService::factory()->create();
    }

    /**
     * Test BR-SQ-01: Service can have 0 to 20 questions
     * @test
     */
    public function test_service_can_have_maximum_20_questions()
    {
        // Create 20 questions
        for ($i = 1; $i <= 20; $i++) {
            ServiceQuestion::create([
                'e_service_id' => $this->service->id,
                'question' => "Question $i",
                'type' => 'text',
                'order' => $i,
                'required' => false,
            ]);
        }

        // Verify 20 questions exist
        $this->assertEquals(20, ServiceQuestion::where('e_service_id', $this->service->id)->count());

        // Try to add 21st question - should throw exception
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Service cannot have more than 20 questions (BR-SQ-01)');
        
        ServiceQuestion::validateQuestionLimit($this->service->id);
    }

    /**
     * Test BR-SQ-01: Service can have 0 questions
     * @test
     */
    public function test_service_can_have_zero_questions()
    {
        $count = ServiceQuestion::where('e_service_id', $this->service->id)->count();
        $this->assertEquals(0, $count);
        
        // Should not throw exception
        $result = ServiceQuestion::validateQuestionLimit($this->service->id);
        $this->assertTrue($result);
    }

    /**
     * Test BR-SQ-02: Question order must be unique per service
     * @test
     */
    public function test_question_order_must_be_unique_per_service()
    {
        // Create first question with order 1
        ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Question 1',
            'type' => 'text',
            'order' => 1,
            'required' => false,
        ]);

        // Try to create another question with same order - should throw exception
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Question order must be unique within service (BR-SQ-02)');
        
        ServiceQuestion::validateOrderUniqueness($this->service->id, 1);
    }

    /**
     * Test BR-SQ-02: Different services can have same order numbers
     * @test
     */
    public function test_different_services_can_have_same_order_numbers()
    {
        $service2 = EService::factory()->create();

        // Create question with order 1 in first service
        ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Question 1',
            'type' => 'text',
            'order' => 1,
            'required' => false,
        ]);

        // Create question with order 1 in second service - should not throw exception
        $result = ServiceQuestion::validateOrderUniqueness($service2->id, 1);
        $this->assertTrue($result);
    }

    /**
     * Test BR-SQ-03: Select/multiselect must have at least 2 options
     * @test
     */
    public function test_select_must_have_minimum_2_options()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Select, multiselect, and radio questions must have at least 2 options (BR-SQ-03)');
        
        ServiceQuestion::validateOptions('select', ['Option 1']);
    }

    /**
     * Test BR-SQ-03: Multiselect must have at least 2 options
     * @test
     */
    public function test_multiselect_must_have_minimum_2_options()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Select, multiselect, and radio questions must have at least 2 options (BR-SQ-03)');
        
        ServiceQuestion::validateOptions('multiselect', []);
    }

    /**
     * Test BR-SQ-03: Radio must have at least 2 options
     * @test
     */
    public function test_radio_must_have_minimum_2_options()
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Select, multiselect, and radio questions must have at least 2 options (BR-SQ-03)');
        
        ServiceQuestion::validateOptions('radio', ['Option 1']);
    }

    /**
     * Test BR-SQ-03: Select with 2 or more options is valid
     * @test
     */
    public function test_select_with_2_or_more_options_is_valid()
    {
        $result = ServiceQuestion::validateOptions('select', ['Option 1', 'Option 2']);
        $this->assertTrue($result);

        $result = ServiceQuestion::validateOptions('select', ['Option 1', 'Option 2', 'Option 3']);
        $this->assertTrue($result);
    }

    /**
     * Test BR-SQ-03: Text/number/date types don't require options
     * @test
     */
    public function test_text_number_date_types_dont_require_options()
    {
        $result = ServiceQuestion::validateOptions('text', null);
        $this->assertTrue($result);

        $result = ServiceQuestion::validateOptions('number', []);
        $this->assertTrue($result);

        $result = ServiceQuestion::validateOptions('date', null);
        $this->assertTrue($result);
    }

    /**
     * Test BR-SQ-04: Cannot delete questions referenced in bookings
     * @test
     */
    public function test_cannot_delete_question_used_in_bookings()
    {
        $question = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Test Question',
            'type' => 'text',
            'order' => 1,
            'required' => false,
        ]);

        // Create a booking with answer to this question
        $booking = Booking::factory()->create([
            'e_service_id' => $this->service->id,
        ]);

        // Create booking answer
        \DB::table('booking_answers')->insert([
            'booking_id' => $booking->id,
            'service_question_id' => $question->id,
            'answer' => 'Test Answer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Try to delete question - should throw exception
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot delete question that has been answered in bookings (BR-SQ-04)');
        
        $question->canBeDeleted();
    }

    /**
     * Test BR-SQ-04: Can delete questions not referenced in bookings
     * @test
     */
    public function test_can_delete_question_not_used_in_bookings()
    {
        $question = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Test Question',
            'type' => 'text',
            'order' => 1,
            'required' => false,
        ]);

        // Should not throw exception
        $result = $question->canBeDeleted();
        $this->assertTrue($result);
    }

    /**
     * Test BR-SQ-06: Required questions validation
     * @test
     */
    public function test_required_questions_are_marked_correctly()
    {
        $requiredQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Required Question',
            'type' => 'text',
            'order' => 1,
            'required' => true,
        ]);

        $optionalQuestion = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Optional Question',
            'type' => 'text',
            'order' => 2,
            'required' => false,
        ]);

        $this->assertTrue($requiredQuestion->required);
        $this->assertFalse($optionalQuestion->required);
    }

    /**
     * Test question types validation
     * @test
     */
    public function test_question_types_are_validated()
    {
        $validTypes = ['text', 'number', 'date', 'select', 'multiselect', 'checkbox', 'radio'];

        foreach ($validTypes as $type) {
            $question = ServiceQuestion::create([
                'e_service_id' => $this->service->id,
                'question' => "Question for $type",
                'type' => $type,
                'order' => rand(1, 100),
                'required' => false,
                'options' => in_array($type, ['select', 'multiselect', 'radio']) 
                    ? json_encode(['Option 1', 'Option 2']) 
                    : null,
            ]);

            $this->assertEquals($type, $question->type);
        }
    }

    /**
     * Test options are stored as JSON for select/multiselect
     * @test
     */
    public function test_options_are_stored_as_json()
    {
        $options = ['Option 1', 'Option 2', 'Option 3'];
        
        $question = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Select Question',
            'type' => 'select',
            'order' => 1,
            'required' => false,
            'options' => json_encode($options),
        ]);

        $this->assertIsString($question->options);
        $this->assertEquals($options, json_decode($question->options, true));
    }

    /**
     * Test order uniqueness validation excludes current question on update
     * @test
     */
    public function test_order_uniqueness_excludes_current_question_on_update()
    {
        $question = ServiceQuestion::create([
            'e_service_id' => $this->service->id,
            'question' => 'Question 1',
            'type' => 'text',
            'order' => 1,
            'required' => false,
        ]);

        // Should not throw exception when checking same question's order
        $result = ServiceQuestion::validateOrderUniqueness($this->service->id, 1, $question->id);
        $this->assertTrue($result);
    }
}
