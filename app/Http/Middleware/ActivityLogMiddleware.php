<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActivityLogMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('POST') || $request->isMethod('PUT') || $request->isMethod('PATCH') || $request->isMethod('DELETE')) {
            $user = $request->user();
            $method = $request->method();
            $path = $request->path();

            $action = match ($method) {
                'POST' => 'created',
                'PUT', 'PATCH' => 'updated',
                'DELETE' => 'deleted',
                default => 'accessed',
            };

            $modelClass = $this->resolveModel($path);
            $modelId = $request->route('id') ?? $request->route()->parameter('id');

            ActivityLog::create([
                'user_id' => $user?->id,
                'activity' => $action,
                'description' => $this->buildDescription($method, $path, $user),
                'subject_type' => $modelClass,
                'subject_id' => $modelId,
                'old_values' => $this->getOldValues($request, $modelClass, $modelId),
                'new_values' => $this->getNewValues($request),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return $response;
    }

    private function resolveModel(string $path): ?string
    {
        $segments = explode('/', trim($path, '/'));
        $resource = $segments[0] ?? '';

        $modelMap = [
            'products' => \App\Models\Product::class,
            'categories' => \App\Models\Category::class,
            'customers' => \App\Models\Customer::class,
            'suppliers' => \App\Models\Supplier::class,
            'sales' => \App\Models\Sale::class,
            'purchases' => \App\Models\Purchase::class,
            'returns' => \App\Models\ReturnRecord::class,
            'users' => \App\Models\User::class,
        ];

        return $modelMap[$resource] ?? null;
    }

    private function buildDescription(string $method, string $path, $user): string
    {
        $resource = ucfirst(str_replace('/', ' ', $path));
        $userName = $user?->name ?? 'System';

        return match ($method) {
            'POST' => "{$userName} created {$resource}",
            'PUT', 'PATCH' => "{$userName} updated {$resource}",
            'DELETE' => "{$userName} deleted {$resource}",
            default => "{$userName} accessed {$resource}",
        };
    }

    private function getOldValues(Request $request, ?string $modelClass, $modelId): ?array
    {
        if (! $modelClass || ! $modelId) {
            return null;
        }

        if (! class_exists($modelClass)) {
            return null;
        }

        $model = $modelClass::find($modelId);

        return $model ? $model->toArray() : null;
    }

    private function getNewValues(Request $request): ?array
    {
        $data = $request->except(['password', 'password_confirmation', 'token']);

        return ! empty($data) ? $data : null;
    }
}
