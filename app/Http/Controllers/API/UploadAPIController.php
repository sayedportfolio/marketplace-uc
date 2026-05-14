<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadRequest;
use App\Services\UploadService;
use Exception;
use Illuminate\Support\Facades\Log;
use Prettus\Validator\Exceptions\ValidatorException;

/**
 * Class UploadAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class UploadAPIController extends Controller
{
    /** @var UploadService */
    private $uploadService;

    public function __construct(UploadService $uploadService)
    {
        parent::__construct();
        $this->uploadService = $uploadService;
    }

    public function store(UploadRequest $request)
    {
        ob_start();

        $input = $request->all();
        Log::info('Upload request input: ' . print_r($input, true));

        if (!$request->hasFile('file')) {
            ob_end_clean();
            return $this->sendError('File upload failed. Please check your request format.');
        }

        $file = $request->file('file');
        if (!$file->isValid()) {
            ob_end_clean();
            return $this->sendError('Uploaded file is not valid.');
        }

        try {
            $uuid = $this->uploadService->store($input, $file);
            Log::info('Upload created: ' . $uuid);
            ob_end_clean();
            return $this->sendResponse($uuid, 'Uploaded Successfully');
        } catch (ValidatorException $e) {
            ob_end_clean();
            return $this->sendException($e);
        } catch (Exception $e) {
            ob_end_clean();
            return $this->sendError('Upload failed: ' . $e->getMessage());
        }
    }

    public function clear(UploadRequest $request)
    {
        $input = $request->all();
        if (!isset($input['uuid'])) {
            return $this->sendResponse(false, 'Media not found');
        }
        try {
            $result = $this->uploadService->clear($input['uuid']);
            return $this->sendResponse($result, 'Media deleted successfully');
        } catch (Exception $e) {
            return $this->sendResponse(false, 'Error when delete media');
        }
    }
}
