<?php

namespace App\Services;

use App\Models\ErrorLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Throwable;

class ErrorReportService
{
    /**
     * Report an unhandled exception or error with full diagnostic context.
     */
    public function report(Throwable $e, array $extraContext = []): ?ErrorLog
    {
        try {
            $context = array_merge([
                'url' => Request::fullUrl(),
                'method' => Request::method(),
                'ip' => Request::ip(),
                'user_agent' => Request::userAgent(),
                'user_id' => Auth::id(),
                'user_email' => Auth::user()?->email,
            ], $extraContext);

            // 1. Log to error_reports channel
            Log::channel('error_reports')->error(
                sprintf('[%s] %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()),
                array_merge($context, ['exception' => $e])
            );

            // 2. Persist to database error_logs table
            return ErrorLog::create([
                'severity' => 'error',
                'exception_class' => get_class($e),
                'message' => $e->getMessage() ?: 'No exception message',
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'url' => Request::fullUrl(),
                'method' => Request::method(),
                'ip_address' => Request::ip(),
                'user_id' => Auth::id(),
                'context' => $context,
                'stack_trace' => substr($e->getTraceAsString(), 0, 5000),
            ]);
        } catch (Throwable $reportFailure) {
            // Failsafe: Never allow error reporting itself to crash the system
            Log::error('ErrorReportService recording failed: '.$reportFailure->getMessage());

            return null;
        }
    }

    /**
     * Log a custom application event or warning into the reporting pipeline.
     */
    public function log(string $severity, string $message, array $context = []): ?ErrorLog
    {
        try {
            $diagContext = array_merge([
                'url' => Request::fullUrl(),
                'method' => Request::method(),
                'ip' => Request::ip(),
                'user_id' => Auth::id(),
            ], $context);

            Log::channel('error_reports')->log($severity, $message, $diagContext);

            $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
            $caller = $backtrace[1] ?? ($backtrace[0] ?? null);

            return ErrorLog::create([
                'severity' => $severity,
                'exception_class' => 'CustomLog',
                'message' => $message,
                'file' => $caller['file'] ?? null,
                'line' => $caller['line'] ?? null,
                'url' => Request::fullUrl(),
                'method' => Request::method(),
                'ip_address' => Request::ip(),
                'user_id' => Auth::id(),
                'context' => $diagContext,
                'stack_trace' => null,
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Get recent error logs.
     */
    public function getRecent(int $limit = 20)
    {
        return ErrorLog::with('user')->latest()->limit($limit)->get();
    }

    /**
     * Get statistics summary of error logs.
     */
    public function getSummary(): array
    {
        return [
            'total' => ErrorLog::count(),
            'errors' => ErrorLog::where('severity', 'error')->count(),
            'warnings' => ErrorLog::where('severity', 'warning')->count(),
            'last_24h' => ErrorLog::where('created_at', '>=', now()->subDay())->count(),
        ];
    }
}
