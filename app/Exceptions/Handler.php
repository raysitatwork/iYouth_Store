<?php

namespace App\Exceptions;

use App\Utility\NgeniusUtility;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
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
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $e)
    {
        if ($e instanceof ThrottleRequestsException) {
            if (!$request->expectsJson()) {
                $seconds = $e->getHeaders()['Retry-After'] ?? 900;
                $minutes = ceil($seconds / 60);
                $message = translate("Too many attempts. Please try again in {$minutes} minutes.");
                flash($message)->error();

                if ($request->isMethod('GET')) {
                    abort(429, $message);
                }

                return redirect()->back()->withErrors([
                    'email' => $message,
                    'phone' => $message,
                    'code' => $message,
                ])->withInput();
            }
        }

        if ($e instanceof Redirectingexception) {
            return redirect()->back();
        }

        if($this->isHttpException($e))
        {
         
            
            return parent::render($request, $e);
        }
        else
        {
            return parent::render($request, $e);
        }
    }
}