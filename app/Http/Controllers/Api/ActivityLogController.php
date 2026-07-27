<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActivityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('activity_logs')
            ->leftJoin('users', 'users.id', '=', 'activity_logs.user_id');

        if ($request->has('user_id') && $request->user_id !== null) {
            $query->where('activity_logs.user_id', $request->user_id);
        }

        if ($request->has('action') && $request->action !== null) {
            $query->where('activity_logs.action', $request->action);
        }

        if ($request->has('model_type') && $request->model_type !== null) {
            $query->where('activity_logs.model_type', $request->model_type);
        }

        if ($request->has('model_id') && $request->model_id !== null) {
            $query->where('activity_logs.model_id', $request->model_id);
        }

        if ($request->has('from_date') && $request->from_date !== null) {
            $query->where('activity_logs.created_at', '>=', now()->parse($request->from_date)->startOfDay());
        }

        if ($request->has('to_date') && $request->to_date !== null) {
            $query->where('activity_logs.created_at', '<=', now()->parse($request->to_date)->endOfDay());
        }

        if ($request->has('search') && $request->search !== null) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('activity_logs.description', 'like', "%{$search}%")
                  ->orWhere('activity_logs.action', 'like', "%{$search}%");
            });
        }

        $perPage = min($request->get('per_page', 15), 100);
        $page = $request->get('page', 1);

        $total = $query->count();

        $logs = $query->select(
                'activity_logs.*',
                'users.name as user_name'
            )
            ->orderBy('activity_logs.created_at', 'desc')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->map(function ($log) {
                $log->properties = json_decode($log->properties, true);
                return $log;
            });

        return response()->json([
            'success' => true,
            'data' => [
                'logs' => $logs,
                'pagination' => [
                    'total' => $total,
                    'per_page' => $perPage,
                    'current_page' => (int) $page,
                    'last_page' => (int) ceil($total / $perPage),
                ],
            ],
        ]);
    }
}
