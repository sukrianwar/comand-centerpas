<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $query = User::with('role')
            ->select('id', 'role_id', 'name', 'username', 'email', 'phone', 'status', 'created_at')
            ->orderBy('name', 'asc');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        if ($request->filled('status') && in_array($request->status, ['active', 'inactive'])) {
            $query->where('status', $request->status);
        }

        $users = $query->paginate(15)->withQueryString();
        $roles = Role::select('id', 'role_name')->get();

        return view('petugas.index', compact('users', 'roles'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('petugas.create', ['roles' => $this->assignableRoles()]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $user = User::create($request->validated());
        $user->load('role');

        Log::info('User account created', [
            'actor_id' => auth()->id(),
            'target_id' => $user->id,
            'target_role' => $user->role?->role_name,
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('petugas.index')
            ->with('success', "Akun petugas \"{$user->name}\" berhasil dibuat.");
    }

    public function edit(User $petuga): View
    {
        $this->authorize('update', $petuga);

        return view('petugas.edit', ['user' => $petuga, 'roles' => $this->assignableRoles()]);
    }

    public function update(UpdateUserRequest $request, User $petuga): RedirectResponse
    {
        $this->authorize('update', $petuga);

        $data = $request->validated();
        $newRole = Role::find($data['role_id']);
        $wasSuperAdmin = $petuga->isSuperAdmin();
        $willRemainSuperAdmin = $newRole?->role_name === 'Super Admin'
            && $data['status'] === 'active';

        if ($wasSuperAdmin && ! $willRemainSuperAdmin && $this->isLastActiveSuperAdmin($petuga)) {
            return redirect()
                ->back()
                ->with('error', 'Super Admin aktif terakhir tidak dapat diturunkan role atau dinonaktifkan.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $oldRole = $petuga->role?->role_name;
        $petuga->update($data);
        $petuga->load('role');

        Log::info('User account updated', [
            'actor_id' => auth()->id(),
            'target_id' => $petuga->id,
            'old_role' => $oldRole,
            'new_role' => $petuga->role?->role_name,
            'status' => $petuga->status,
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('petugas.index')
            ->with('success', "Data petugas \"{$petuga->name}\" berhasil diperbarui.");
    }

    public function destroy(User $petuga): RedirectResponse
    {
        $this->authorize('delete', $petuga);

        if (auth()->id() === $petuga->id) {
            return redirect()
                ->back()
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($petuga->isSuperAdmin() && $this->isLastActiveSuperAdmin($petuga)) {
            return redirect()
                ->back()
                ->with('error', 'Super Admin aktif terakhir tidak dapat dihapus.');
        }

        $suffix = '#deleted-'.$petuga->id;

        $petuga->update([
            'username' => Str::limit($petuga->username, 100 - strlen($suffix), '').$suffix,
            'email' => null,
        ]);

        $petuga->delete();

        return redirect()
            ->route('petugas.index')
            ->with('success', 'Akun petugas berhasil dihapus.');
    }

    public function toggleStatus(User $petuga): JsonResponse
    {
        $this->authorize('toggleStatus', $petuga);
        // Cegah user menonaktifkan akunnya sendiri
        if (auth()->id() === $petuga->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ], 403);
        }

        if ($petuga->isSuperAdmin() && $petuga->status === 'active' && $this->isLastActiveSuperAdmin($petuga)) {
            return response()->json([
                'success' => false,
                'message' => 'Super Admin aktif terakhir tidak dapat dinonaktifkan.',
            ], 403);
        }

        $petuga->status = $petuga->status === 'active' ? 'inactive' : 'active';
        $petuga->save();

        return response()->json([
            'success' => true,
            'new_status' => $petuga->status,
            'message' => 'Status berhasil diubah.',
        ]);
    }

    /**
     * Role yang boleh dipilih aktor saat ini.
     */
    private function assignableRoles()
    {
        return Role::select('id', 'role_name')
            ->when(! auth()->user()?->isSuperAdmin(), fn ($query) => $query->where('role_name', '!=', 'Super Admin'))
            ->get();
    }

    /**
     * Cegah sistem kehilangan Super Admin aktif terakhir.
     */
    private function isLastActiveSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin()
            && User::whereKeyNot($user->id)
                ->where('status', 'active')
                ->whereHas('role', fn ($query) => $query->where('role_name', 'Super Admin'))
                ->doesntExist();
    }
}
