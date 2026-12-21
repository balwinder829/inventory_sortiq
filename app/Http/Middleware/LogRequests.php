<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogRequests
{
    /**
     * Log every incoming HTTP request with IP, method, URL, status, duration, and user info
     * to a daily-rotated log file (storage/logs/requests-YYYY-MM-DD.log).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        $durationMs = round((microtime(true) - $start) * 1000, 2);
        $ip = $this->resolveClientIp($request);

        $user = $request->user();

        $payload = [
            'ip' => $ip,
            'remote_addr' => $request->server('REMOTE_ADDR'),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'status' => $response->getStatusCode(),
            'duration_ms' => $durationMs,
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'referer' => $request->header('referer'),
            'user_agent' => $request->userAgent(),
        ];

        $this->prependRequestLog($payload);

        return $response;
    }

    /**
     * Prepend the latest request log entry to the top of today's log file.
     */
    private function prependRequestLog(array $payload): void
    {
        $logDir = storage_path('logs');
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $filePath = $logDir . DIRECTORY_SEPARATOR . 'requests-' . now()->format('Y-m-d') . '.log';
        $env = app()->environment();
        $line = sprintf(
            "[%s] %s.INFO: HTTP Request %s\n",
            now()->format('Y-m-d H:i:s'),
            $env,
            json_encode($payload, JSON_UNESCAPED_SLASHES)
        );

        $handle = fopen($filePath, 'c+');
        if ($handle === false) {
            Log::channel('requests')->info('HTTP Request', $payload);
            return;
        }

        if (flock($handle, LOCK_EX)) {
            $existing = stream_get_contents($handle);
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, $line . $existing);
            fflush($handle);
            flock($handle, LOCK_UN);
        }

        fclose($handle);
    }

    /**
     * Resolve the real client IP address behind proxies/CDNs (e.g. Cloudflare, Nginx, GoDaddy).
     */
    private function resolveClientIp(Request $request): ?string
    {
        foreach (['CF-Connecting-IP', 'True-Client-IP', 'X-Real-IP'] as $header) {
            $value = $request->header($header);
            if ($value && filter_var(trim($value), FILTER_VALIDATE_IP)) {
                return trim($value);
            }
        }

        $forwardedFor = $request->header('X-Forwarded-For');
        if ($forwardedFor) {
            foreach (explode(',', $forwardedFor) as $part) {
                $candidate = trim($part);
                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    return $candidate;
                }
            }
        }

        return $request->ip();
    }
}
