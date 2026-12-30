<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;

class ProfileController extends Controller
{
    use HandlesUploads;

    public function show(Request $request)
    {
        return new UserResource($request->user()->load(['role', 'profile']));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
            'gender' => ['nullable', 'in:male,female'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'bio' => ['nullable', 'string', 'max:500'],
        ]);

        $avatar = $user->avatar;
        if ($request->hasFile('avatar')) {
            $avatar = $this->uploadFile($request, 'avatar', 'avatars', $user->avatar);
        } elseif ($request->boolean('remove_avatar')) {
            $this->deleteFile($user->avatar);
            $avatar = null;
        }

        $user->update([
            ...Arr::only($data, ['name', 'phone']),
            'avatar' => $avatar,
        ]);

        $user->profile()->updateOrCreate([], Arr::only($data, ['gender', 'birth_date', 'bio']));

        return (new UserResource($user->load(['role', 'profile'])))
            ->additional(['message' => 'Profil berhasil diperbarui.']);
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->update(['password' => $data['password']]);

        $currentToken = $user->currentAccessToken();
        $user->tokens()
            ->when($currentToken instanceof PersonalAccessToken, fn ($query) => $query->whereKeyNot($currentToken->getKey()))
            ->delete();

        return response()->json(['message' => 'Password berhasil diubah. Perangkat lain sudah dikeluarkan.']);
    }
}
