<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Traits\LogsActivity;
use Database\Seeders\LevelAccessSeeder;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.roles');
        }

        return response()->json(['ok' => true, 'data' => Role::with('permissions:id,name')->get()]);
    }

    public function permissions()
    {
        return response()->json(['ok' => true, 'data' => Permission::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        // Hanya 3 level tetap. Pembuatan role bebas dinonaktifkan.
        return response()->json(['ok' => false, 'message' => 'Hanya level Developer, Penanggung Jawab, Member yang tersedia.'], 422);
    }

    protected function isLocked(Role $role): bool
    {
        return in_array($role->slug ?? null, ['developer', 'super-admin'], true)
            || in_array($role->name ?? null, ['Developer', 'Super Admin'], true);
    }

    protected function isFixedLevel(Role $role): bool
    {
        return in_array($role->slug ?? null, ['developer', 'penanggung-jawab', 'member'], true);
    }

    public function update(Request $request, Role $role)
    {
        if ($this->isLocked($role)) {
            // Developer tidak dapat dikurangi: wajib memegang semua izin resmi.
            $data = $request->validate([
                'permissions' => 'nullable|array',
                'permissions.*' => 'exists:permissions,id',
            ]);
            $wanted = collect($data['permissions'] ?? []);
            $allIds = Permission::whereIn('name', array_keys(LevelAccessSeeder::PERMISSIONS))->pluck('id');
            if ($wanted->isNotEmpty() && $wanted->diff($allIds)->isNotEmpty()) {
                return response()->json(['ok' => false, 'message' => 'Izin tidak dikenal.'], 422);
            }
            if ($wanted->isNotEmpty() && $wanted->count() < $allIds->count()) {
                return response()->json(['ok' => false, 'message' => 'Izin Developer tidak dapat dikurangi.'], 422);
            }
            $role->permissions()->sync($allIds);

            return response()->json(['ok' => true, 'data' => $role->load('permissions:id,name')]);
        }

        if (! $this->isFixedLevel($role)) {
            return response()->json(['ok' => false, 'message' => 'Hanya matriks Penanggung Jawab dan Member yang dapat diubah.'], 422);
        }

        $data = $request->validate([
            'label' => 'nullable|string|max:100',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);
        // Matriks level lain bebas ditentukan Developer dari 21 izin resmi.
        $allowed = Permission::whereIn('name', array_keys(LevelAccessSeeder::PERMISSIONS))->pluck('id');
        $ids = collect($data['permissions'] ?? [])->intersect($allowed);
        if (array_key_exists('label', $data)) {
            $role->update(['label' => $data['label']]);
        }
        $role->permissions()->sync($ids);
        $this->logActivity('role.update', $role);

        return response()->json(['ok' => true, 'data' => $role->load('permissions:id,name')]);
    }

    public function destroy(Role $role)
    {
        return response()->json(['ok' => false, 'message' => 'Level tetap tidak dapat dihapus.'], 422);
    }
}
