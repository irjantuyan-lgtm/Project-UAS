<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(): View
    {
        return view('AdminEco.kategori.IndexView', [
            'data' => Kategori::query()->orderBy('nama_kategori')->get(),
        ]);
    }

    public function create(): View
    {
        return view('AdminEco.kategori.FormView', ['item' => new Kategori]);
    }

    public function store(Request $request): RedirectResponse
    {
        Kategori::query()->create($request->validate($this->rules()));

        return redirect()->route('kategori.index')->with('success', 'Jenis sampah berhasil ditambahkan.');
    }

    public function edit(Kategori $kategori): View
    {
        return view('AdminEco.kategori.FormView', ['item' => $kategori]);
    }

    public function update(Request $request, Kategori $kategori): RedirectResponse
    {
        $kategori->update($request->validate($this->rules($kategori)));

        return redirect()->route('kategori.index')->with('success', 'Jenis sampah berhasil diperbarui.');
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if ($kategori->produk()->exists()) {
            return redirect()->route('kategori.index')
                ->with('error', 'Jenis sampah tidak dapat dihapus karena masih digunakan oleh produk.');
        }

        $kategori->delete();

        return redirect()->route('kategori.index')->with('success', 'Jenis sampah berhasil dihapus.');
    }

    private function rules(?Kategori $kategori = null): array
    {
        return [
            'nama_kategori' => [
                'required',
                'string',
                'max:100',
                Rule::unique('Tb_kategori', 'nama_kategori')->ignore($kategori?->getKey()),
            ],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ];
    }
}
