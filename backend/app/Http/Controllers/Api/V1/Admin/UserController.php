<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100'], 'per_page' => ['integer', 'between:1,100']]);
        $term = '%'.addcslashes($request->string('search'), '%_\\').'%';

        return JsonResource::collection(
            User::with('roles:id,name')
                ->where(fn ($query) => $query->where('name', 'like', $term)->orWhere('email', 'like', $term))
                ->orderBy('name')->paginate($request->integer('per_page', 15)),
        );
    }

    /**
     * Adds a staff account. Its random password is unknown until one is issued.
     */
    public function store(Request $request): JsonResource
    {
        return $this->saveStaff($request, new User(['password' => Str::password(32)]));
    }

    public function update(Request $request, User $user): JsonResource
    {
        abort_if($user->is($request->user()), 409, 'You cannot change your own role.');
        abort_unless($user->isStaff(), 409, 'Only staff accounts can be edited here.');
        $this->protectStaff($request, $user);

        return $this->saveStaff($request, $user);
    }

    public function status(Request $request, User $user): JsonResource
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        abort_if($user->is($request->user()), 409, 'You cannot change your own account status.');
        $this->protectStaff($request, $user);

        DB::transaction(function () use ($request, $user, $data) {
            $user->forceFill($data)->save();
            AuditLog::record('user.status_changed', $request->user(), $user, $data);
        });

        return new JsonResource($user);
    }

    /**
     * Issues a temporary password. It is shown once and never logged.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), 409, 'Change your own password from the Account page.');
        $this->protectStaff($request, $user);
        $password = Str::password(14, symbols: false);

        DB::transaction(function () use ($request, $user, $password) {
            $user->forceFill(['password' => $password, 'remember_token' => null])->save();
            AuditLog::record('user.password_reset', $request->user(), $user);
        });

        return response()->json(['data' => ['password' => $password]]);
    }

    /** Without this, an administrator could take over a super admin's account. See also assignableRoles(). */
    private function protectStaff(Request $request, User $user): void
    {
        abort_if($user->isStaff() && ! $request->user()->can('manage-staff'), 403, 'You cannot manage staff accounts.');
        abort_if($user->hasRole('super-admin') && ! $request->user()->hasRole('super-admin'), 403, 'Only a super admin can manage this account.');
    }

    /**
     * Only a super admin can make another one.
     *
     * @return array<int, string>
     */
    private function assignableRoles(User $actor): array
    {
        return array_values(array_diff(array_keys(User::STAFF_ROLES), $actor->hasRole('super-admin') ? [] : ['super-admin']));
    }

    private function saveStaff(Request $request, User $user): JsonResource
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in($this->assignableRoles($request->user()))],
        ]);
        $action = $user->exists ? 'user.updated' : 'user.created';

        DB::transaction(function () use ($request, $user, $data, $action) {
            $before = $user->exists ? $user->getRoleNames()->first() : null;
            $user->fill(Arr::only($data, ['name', 'email']))->save();
            $user->syncRoles($data['role']);
            AuditLog::record($action, $request->user(), $user, [...$data, 'previous_role' => $before]);
        });

        return new JsonResource($user->load('roles:id,name'));
    }
}
