<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\Response;

class TrackActivity
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Log activity for authenticated users only
        if (Auth::check()) {
            $this->logActivity($request, $response);
        }

        return $response;
    }

    /**
     * Log the HTTP request activity.
     */
    protected function logActivity(Request $request, Response $response): void
    {
        $action = $this->determineAction($request);

        // Skip logging for certain actions (passwords, sensitive data)
        if ($this->shouldSkipLogging($request)) {
            return;
        }

        Activity::create([
            'log_name' => 'http_requests',
            'description' => $action,
            'subject_type' => null,
            'subject_id' => null,
            'causer_type' => 'App\Models\User',
            'causer_id' => Auth::id(),
            'properties' => [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'status_code' => $response->getStatusCode(),
                'user_agent' => $request->userAgent(),
                'ip_address' => $request->ip(),
                'route_name' => $request->route()?->getName(),
                'timestamp' => now()->toISOString(),
            ],
        ]);
    }

    /**
     * Determine the action type from the request.
     */
    protected function determineAction(Request $request): string
    {
        $method = $request->method();
        $routeName = $request->route()?->getName();

        // Map common actions
        if (str_contains($routeName, 'login')) {
            return 'login.attempt';
        }

        if (str_contains($routeName, 'logout')) {
            return 'logout';
        }

        if (str_contains($routeName, 'formations.create') || str_contains($routeName, 'formations.store')) {
            return 'formation.created';
        }

        if (str_contains($routeName, 'formations.enroll')) {
            return 'formation.enrolled';
        }

        if (str_contains($routeName, 'quiz.start')) {
            return 'quiz.started';
        }

        if (str_contains($routeName, 'quiz.submit')) {
            return 'quiz.completed';
        }

        // Generic action based on HTTP method
        return match ($method) {
            'GET' => 'page.viewed',
            'POST' => 'data.created',
            'PUT', 'PATCH' => 'data.updated',
            'DELETE' => 'data.deleted',
            default => 'request.made',
        };
    }

    /**
     * Check if logging should be skipped for sensitive requests.
     */
    protected function shouldSkipLogging(Request $request): bool
    {
        $routeName = $request->route()?->getName() ?? '';

        // Skip password-related routes
        if (str_contains($routeName, 'password')) {
            return true;
        }

        // Skip 2FA challenge routes (sensitive)
        if (str_contains($routeName, 'two-factor-challenge')) {
            return true;
        }

        // Skip file uploads (could contain sensitive data)
        if ($request->hasFile('*')) {
            return true;
        }

        return false;
    }
}
