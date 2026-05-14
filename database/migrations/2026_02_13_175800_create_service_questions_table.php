<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateServiceQuestionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('service_questions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('question', 255);
            $table->string('type', 20)->default('text'); // text, number, date, select, multiselect
            $table->text('options')->nullable(); // JSON string for select options
            $table->boolean('required')->default(false);
            $table->integer('e_service_id')->unsigned();
            $table->integer('order')->unsigned()->default(0);
            $table->timestamps();

            $table->foreign('e_service_id')->references('id')->on('e_services')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('service_questions');
    }
}
