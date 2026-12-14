<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LegacyCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Kategori::query()->orderBy('nama_kategori')->paginate(20),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $category = Kategori::query()->create($request->validate($this->rules()));

        return response()->json(['data' => $category], JsonResponse::HTTP_CREATED);
    }

    public function show(Kategori $kategori): JsonResponse
    {
        return response()->json(['data' => $kategori]);
    }

    public function update(Request $request, Kategori $kategori): JsonResponse
    {
        $kategori->update($request->validate($this->rules($kategori)));

        return response()->json(['data' => $kategori->fresh()]);
    }

    public function destroy(Kategori $kategori): JsonResponse
    {
        abort_if(
            $kategori->produk()->exists(),
            JsonResponse::HTTP_CONFLICT,
            'Kategori masih digunakan oleh produk.',
        );

        $kategori->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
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
