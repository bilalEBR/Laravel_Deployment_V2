<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Illuminate\Http\Request;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Get a safe, size-limited trace string for exceptions.
     * Prevents extremely large traces from exhausting PHP memory while debugging.
     *
     * @param  \Throwable  $e
     * @param  int  $maxChars
     * @return string|null
     */
    protected function getSafeTrace(Throwable $e, int $maxChars = 8192)
    {
        if (!config('app.debug')) {
            return null;
        }

        try {
            $trace = method_exists($e, 'getTraceAsString') ? $e->getTraceAsString() : null;
            if (is_string($trace) && mb_strlen($trace) > $maxChars) {
                return mb_substr($trace, 0, $maxChars) . "\n[truncated]";
            }

            return $trace;
        } catch (Throwable $ex) {
            // If extracting the trace itself causes an error, avoid further memory use.
            return '[trace unavailable]';
        }
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render($request, Throwable $e)
    {
        // Force JSON for API requests (expectsJson from Accept header)
        if ($request->expectsJson()) {
            if (method_exists($e, 'getStatusCode')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'status_code' => $e->getStatusCode(),
                    'trace' => $this->getSafeTrace($e),
                ], $e->getStatusCode());
            }

            return response()->json([
                'message' => 'Server Error',
                'trace' => $this->getSafeTrace($e),
            ], 500);
        }

        // ← TEMPORARY FALLBACK: Forces JSON + trace for all 500s during debug
        return response()->json([
            'message' => 'Custom Server Error',
            'trace' => $this->getSafeTrace($e),
        ], 500);

        // Original fallback (comment out for testing)
        // return parent::render($request, $e);
    }
}