<?php

namespace App\Repositories;

use App\Models\ServiceQuestion;
use InfyOm\Generator\Common\BaseRepository;

/**
 * Class ServiceQuestionRepository
 * @package App\Repositories
 * @version February 13, 2026, 5:59 PM UTC
 *
 * @method ServiceQuestion findWithoutFail($id, $columns = ['*'])
 * @method ServiceQuestion find($id, $columns = ['*'])
 * @method ServiceQuestion first($columns = ['*'])
 */
class ServiceQuestionRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'question',
        'type',
        'required',
        'e_service_id',
        'order'
    ];

    /**
     * Configure the Model
     **/
    public function model()
    {
        return ServiceQuestion::class;
    }
}
