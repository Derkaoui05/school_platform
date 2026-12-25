<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query()->with('user:id,name,email,role');

        if ($action = $request->string('action')->trim()->toString()) {
            $query->where('action', $action);
        }
        if ($userId = $request->string('user_id')->trim()->toString()) {
            $query->where('user_id', $userId);
        }
        if ($type = $request->string('auditable_type')->trim()->toString()) {
            $query->where('auditable_type', 'like', "%{$type}%");
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->string('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->string('to'));
        }

        $perPage = min(max((int) $request->integer('per_page', 25), 1), 100);

        return response()->json($query->latest('created_at')->paginate($perPage));
    }
}
