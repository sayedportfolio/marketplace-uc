<?php

namespace App\Services;

use App\Repositories\UploadRepository;
use Exception;
use Illuminate\Http\UploadedFile;
use Prettus\Validator\Exceptions\ValidatorException;

class UploadService
{
    /** @var UploadRepository */
    protected $uploadRepository;

    public function __construct(UploadRepository $uploadRepository)
    {
        $this->uploadRepository = $uploadRepository;
    }

    /**
     * Store uploaded file
     * @throws ValidatorException|Exception
     */
    public function store(array $input, UploadedFile $file): string
    {
        $upload = $this->uploadRepository->create($input);

        $upload->addMedia($file)
            ->withCustomProperties(['uuid' => $input['uuid'], 'user_id' => auth()->id()])
            ->toMediaCollection($input['field']);

        return $input['uuid'];
    }

    /**
     * Clear upload cache by uuid(s)
     * @throws Exception
     */
    public function clear(array|string $uuid): mixed
    {
        if (is_array($uuid)) {
            return $this->uploadRepository->clearWhereIn($uuid);
        }
        return $this->uploadRepository->clear($uuid);
    }
}
