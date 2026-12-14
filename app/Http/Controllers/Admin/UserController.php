<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        return UserResource::collection(User::orderBy('id')->get());
    }

    public function show(User $user)
    {
        return new UserResource($user);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'string', Password::min(8)],
            'role' => ['nullable', Rule::in(User::ROLES)],
        ]);
        $user = User::create($data + ['role' => 'admin']);

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'nama' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', Password::min(8)],
            'role' => ['nullable', Rule::in(User::ROLES)],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update(array_filter($data, fn ($v) => $v !== null));

        return new UserResource($user);
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages(['user' => 'Tidak bisa menghapus akun sendiri.']);
        }
        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}
