<?php

namespace App\Http\Controllers;

use App\Models\TbUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('user.index', [
            'data' => TbUser::query()->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('user.form', ['item' => new TbUser]);
    }

    public function store(Request $request): RedirectResponse
    {
        TbUser::query()->create($request->validate($this->rules($request)));

        return redirect()->route('user.index')->with('success', 'Data pengguna berhasil ditambahkan.');
    }

    public function edit(TbUser $user): View
    {
        return view('user.form', ['item' => $user]);
    }

    public function update(Request $request, TbUser $user): RedirectResponse
    {
        $data = $request->validate($this->rules($request, $user));

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('user.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(TbUser $user): RedirectResponse
    {
        $user->delete();

        return redirect()->route('user.index')->with('success', 'Data pengguna berhasil dihapus.');
    }

    private function rules(Request $request, ?TbUser $user = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('Tb_user', 'email')->ignore($user?->getKey())],
            'password' => [
                Rule::requiredIf(
                    $request->input('role') === 'admin' && (! $user || ! $user->password)
                ),
                'nullable',
                'string',
                'min:8',
            ],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'nasabah'])],
        ];
    }
}
