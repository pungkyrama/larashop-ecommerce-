<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        Gate::authorize('viewAny', User::class);

        $users = User::with('role')
            ->withCount('orders')
            ->when($request->role, fn ($query, $role) => $query->whereRelation('role', 'slug', $role))
            ->when($request->search, function ($query, $search) {
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $roles = Role::pluck('name', 'slug');

        return view('admin.users.index', compact('users', 'roles'));
    }

    public function create()
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', [
            'user' => new User(['is_active' => true]),
            'roles' => Role::pluck('name', 'id'),
        ]);
    }

    public function store(UserRequest $request)
    {
        Gate::authorize('create', User::class);

        $data = $request->safe()->except('avatar');
        $data['avatar'] = $this->uploadFile($request, 'avatar', 'avatars');

        $user = User::create($data);
        $user->markEmailAsVerified();
        $user->profile()->create();

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', [
            'user' => $user,
            'roles' => Role::pluck('name', 'id'),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        Gate::authorize('update', $user);

        $data = $request->safe()->except(['avatar', 'password', 'remove_avatar']);

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $this->uploadFile($request, 'avatar', 'avatars', $user->avatar);
        } elseif ($request->boolean('remove_avatar')) {
            $this->deleteFile($user->avatar);
            $data['avatar'] = null;
        }

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        if (isset($data['password'])) {
            $user->tokens()->delete();
        }

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);

        if ($user->orders()->exists()) {
            return back()->with('error', "{$user->name} punya riwayat pesanan, jadi tidak bisa dihapus. Nonaktifkan akunnya lewat menu edit.");
        }

        $user->delete();
        $this->deleteFile($user->avatar);

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
