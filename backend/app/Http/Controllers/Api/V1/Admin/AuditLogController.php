<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100'], 'per_page' => ['integer', 'between:1,100']]);

        return JsonResource::collection(
            AuditLog::with('user:id,name')
                ->when($request->filled('search'), fn ($query) => $query
                    ->where('action', 'like', '%'.addcslashes($request->string('search'), '%_\\').'%'))
                ->latest('id')->paginate($request->integer('per_page', 15)),
        );
    }
}
