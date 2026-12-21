<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditRequestMetadata;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class AuditActivityMiddleware
{
    public function __construct(private AuditRequestMetadata $requestMetadata) {}

    private const AUDITED_ACTIONS = [
        'arsip.status',
        'arsip.file.status',
        'arsip.file.stream',
        'arsip.file.update',
        'audit-logs.export',
        'guide.download',
        'logout',
    ];

    /**
     * Handle an incoming request and record the resulting application activity.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('audit_request_id', (string) Str::uuid());
        $actor = $request->user();
        $isLoginAttempt = $actor === null && $this->isLoginAttempt($request);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            if ($isLoginAttempt) {
                $this->recordActivity($request, null, $this->exceptionStatusCode($request, $exception), 'login.failed');
            } elseif ($actor !== null && $this->shouldRecordException($exception)) {
                $this->recordActivity(
                    $request,
                    $actor,
                    $this->exceptionStatusCode($request, $exception)
                );
            }

            throw $exception;
        }

        if ($actor === null) {
            $actor = $request->user();
        }

        if ($isLoginAttempt) {
            $this->recordActivity(
                $request,
                $actor,
                $response->getStatusCode(),
                $actor === null ? 'login.failed' : 'login.succeeded'
            );
        } elseif ($actor !== null && $this->shouldRecordResponse($request, $response->getStatusCode())) {
            $action = $request->route()?->getName() === 'logout' ? 'logout.succeeded' : null;
            $this->recordActivity($request, $actor, $response->getStatusCode(), $action);
        }

        return $response;
    }

    private function recordActivity(
        Request $request,
        ?Authenticatable $actor,
        int $statusCode,
        ?string $action = null
    ): void {
        $route = $request->route();

        if ($route === null) {
            return;
        }

        AuditLog::query()->create([
            'user_id' => $actor instanceof User && ! $actor->exists
                ? null
                : $actor?->getAuthIdentifier(),
            'actor_name' => $actor instanceof User ? $actor->name : null,
            'action' => $action ?? $route->getName() ?? $route->getActionName(),
            'method' => $request->method(),
            'status_code' => $statusCode,
            'created_at' => now(),
            ...$this->requestMetadata->fromRequest($request),
        ]);
    }

    private function isLoginAttempt(Request $request): bool
    {
        return $request->isMethod('post') && $request->is('login');
    }

    private function shouldRecordResponse(Request $request, int $statusCode): bool
    {
        return $statusCode >= 400
            || in_array($request->route()?->getName(), self::AUDITED_ACTIONS, true);
    }

    private function shouldRecordException(Throwable $exception): bool
    {
        return ! ($exception instanceof ValidationException || $exception instanceof AuthenticationException);
    }

    private function exceptionStatusCode(Request $request, Throwable $exception): int
    {
        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }

        if ($exception instanceof AuthorizationException) {
            return 403;
        }

        if ($exception instanceof ModelNotFoundException) {
            return 404;
        }

        if ($exception instanceof ValidationException) {
            return $request->expectsJson() ? 422 : 302;
        }

        if ($exception instanceof AuthenticationException) {
            return $request->expectsJson() ? 401 : 302;
        }

        return 500;
    }
}
