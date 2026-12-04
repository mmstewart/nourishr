<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

#[Fillable([
    'user_id',
    'url',
    'method',
    'exception',
    'message',
    'input',
    'stack_trace',
    'ip'
])]
class ErrorLog extends Model
{
    use Prunable;

    // protected $connection = 'pgsql_logs';

    protected function casts(): array
    {
        return [
            'input' => 'array',
            'stack_trace' => 'array',
        ];
    }

    public function prunable()
    {
        return static::where('created_at', '<', now()->subDays(30));
    }

    /**
     * Save an exception without ever throwing. A failure here must not turn
     * into another reported exception, or reporting loops until the request
     * crashes (which is what broke Google sign-in on Vercel).
     */
    public static function record(\Throwable $e): void
    {
        static $recording = false;

        if ($recording) {
            return;
        }

        $recording = true;

        try {
            static::create([
                'user_id' => auth()->id(),
                'url' => mb_substr(request()->fullUrl(), 0, 255),
                'method' => request()->method(),
                'exception' => get_class($e),
                'message' => mb_substr($e->getMessage(), 0, 5000),
                'input' => request()->except([
                    'password',
                    'password_confirmation',
                    'current_password',
                    'code',
                    'recovery_code',
                    'token',
                    'question',
                ]),
                // File, line, and function only: arguments can hold secrets or objects that can't be stored.
                'stack_trace' => collect($e->getTrace())->take(10)->map(fn($frame) => [
                    'file' => $frame['file'] ?? null,
                    'line' => $frame['line'] ?? null,
                    'function' => isset($frame['class']) ? $frame['class'] . '::' . $frame['function'] : ($frame['function'] ?? null),
                ])->all(),
                'ip' => request()->ip(),
            ]);
        } catch (\Throwable $loggingFailure) {
            error_log('ErrorLog::record failed: ' . $loggingFailure->getMessage() . ' | original: ' . $e->getMessage());
        } finally {
            $recording = false;
        }
    }

    /**
     * Production logs on a separate connection so they survive rolled-back
     * transactions. In tests, use the default connection so RefreshDatabase's
     * open transaction can't block the insert.
     */
    public function getConnectionName(): ?string
    {
        return app()->runningUnitTests() ? null : 'pgsql_logs';
    }
}
