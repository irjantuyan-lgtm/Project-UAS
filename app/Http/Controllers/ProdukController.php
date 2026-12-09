<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Produk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProdukController extends Controller
{
    public function index(): View
    {
        return view('AdminEco.produk.IndexView', [
            'data' => Produk::query()->with('kategori')->orderBy('nama_produk')->get(),
        ]);
    }

    public function create(): View
    {
        return view('AdminEco.produk.FormView', [
            'item' => new Produk,
            'kategori' => Kategori::query()->orderBy('nama_kategori')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Produk::query()->create($request->validate($this->rules()));

        return redirect()->route('produk.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Produk $produk): View
    {
        return view('AdminEco.produk.FormView', [
            'item' => $produk,
            'kategori' => Kategori::query()->orderBy('nama_kategori')->get(),
        ]);
    }

    public function update(Request $request, Produk $produk): RedirectResponse
    {
        $produk->update($request->validate($this->rules()));

        return redirect()->route('produk.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Produk $produk): RedirectResponse
    {
        $produk->delete();

        return redirect()->route('produk.index')->with('success', 'Produk berhasil dihapus.');
    }

    private function rules(): array
    {
        return [
            'kategori_id' => ['required', Rule::exists('Tb_kategori', 'id')],
            'nama_produk' => ['required', 'string', 'max:100'],
            'harga_per_kg' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'stok_kg' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }
}
