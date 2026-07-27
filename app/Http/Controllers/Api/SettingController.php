<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $group = $request->get('group');

        $query = Setting::query();

        if ($group) {
            $query->where('group', $group);
        }

        $settings = $query->orderBy('group')->orderBy('key')->get();

        $grouped = $settings->groupBy('group')->map(function ($items) {
            return $items->mapWithKeys(function ($item) {
                return [$item->key => $this->castValue($item->value, $item->type)];
            });
        });

        return response()->json([
            'success' => true,
            'data' => ['settings' => $grouped],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string|max:255',
            'settings.*.value' => 'nullable',
            'settings.*.group' => 'required|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($request) {
                foreach ($request->settings as $setting) {
                    $validTypes = ['text', 'number', 'boolean', 'json', 'file'];
                    $type = $setting['type'] ?? 'text';
                    if (!in_array($type, $validTypes)) {
                        $type = 'text';
                    }

                    Setting::updateOrCreate(
                        ['group' => $setting['group'] ?? 'general', 'key' => $setting['key']],
                        [
                            'value' => $setting['value'] ?? '',
                            'group' => $setting['group'] ?? 'general',
                            'type' => $type,
                        ]
                    );
                }
            });

            Cache::forget('settings');

            return response()->json([
                'success' => true,
                'message' => 'Settings updated successfully.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save settings: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getGroup(Request $request, string $group): JsonResponse
    {
        $settings = Setting::where('group', $group)
            ->orderBy('key')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->key => $this->castValue($item->value, $item->type)];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'group' => $group,
                'settings' => $settings,
            ],
        ]);
    }

    private function castValue(?string $value, ?string $type): mixed
    {
        if ($value === null || $type === null) {
            return $value;
        }
        return match ($type) {
            'integer' => (int) $value,
            'float', 'decimal' => (float) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($value, true),
            default => $value,
        };
    }
}
