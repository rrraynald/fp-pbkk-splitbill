<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['search' => ['nullable', 'string', 'max:50']]);

        return CategoryResource::collection(Category::withCount('expenses')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')->paginate(10)->withQueryString());
    }

    public function store(StoreCategoryRequest $request)
    {
        return (new CategoryResource(Category::create($request->validated())))->response()->setStatusCode(201);
    }

    public function update(UpdateCategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return new CategoryResource($category);
    }

    public function destroy(Category $category): Response
    {
        abort_if($category->expenses()->exists(), 409, 'Kategori sudah dipakai pengeluaran, nonaktifkan saja.');
        $category->delete();

        return response()->noContent();
    }
}
