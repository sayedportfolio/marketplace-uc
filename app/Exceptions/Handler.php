<?php
/*
 * File name: Handler.php
 * Last modified: 2022.04.12 at 12:04:21
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2022
 */

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Report or log an exception.
     *
     * @param Throwable $exception
     * @return void
     *
     * @throws Throwable
     */
    public function report(Throwable $exception)
    {
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param Request $request
     * @param Throwable $exception
     * @return Response
     *
     * @throws Throwable
     */
    public function render($request, Throwable $exception)
    {

        if ($exception instanceof NotFoundHttpException) {
            if ($request->is('api/*') || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'     => false,
                    'status_code' => 404,
                    'message'     => trans('error.page.not_found'),
                    'data'        => null,
                    'errors'      => null,
                ], 404);
            }
            return response()->view('vendor.errors.page', ['code' => 404, 'message' => trans('error.page.not_found')]);
        }

        if ($exception instanceof ModelNotFoundException) {
            if ($request->is('api/*') || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'     => false,
                    'status_code' => 404,
                    'message'     => 'The requested resource was not found.',
                    'data'        => null,
                    'errors'      => null,
                ], 404);
            }
        }

        if ($exception instanceof UnauthorizedException) {
            if ($request->is('api/*') || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'     => false,
                    'status_code' => 403,
                    'message'     => $exception->getMessage(),
                    'data'        => null,
                    'errors'      => null,
                ], 403);
            }
            return response()->view('vendor.errors.page', ['code' => 403, 'message' => $exception->getMessage()]);
        }

        if ($exception instanceof AuthenticationException) {
            if ($request->is('api/*') || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'     => false,
                    'status_code' => 401,
                    'message'     => 'Unauthenticated. Please login first.',
                    'data'        => null,
                    'errors'      => null,
                ], 401);
            }
        }

        if ($exception instanceof ValidationException) {
            if ($request->is('api/*') || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => 'Validation failed',
                    'data'        => null,
                    'errors'      => $exception->errors(),
                ], 422);
            }
        }

        // Catch-all for unhandled exceptions on API routes
        if ($request->is('api/*') || $request->ajax() || $request->wantsJson()) {
            $message = config('app.debug')
                ? $exception->getMessage()
                : 'Something went wrong. Please try again later.';

            return response()->json([
                'success'     => false,
                'status_code' => 500,
                'message'     => $message,
                'data'        => null,
                'errors'      => null,
            ], 500);
        }

        return parent::render($request, $exception);
    }
}
