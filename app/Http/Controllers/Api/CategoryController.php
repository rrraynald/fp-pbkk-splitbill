<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryController extends Controller
{
    /** Kategori aktif untuk dropdown. */
    public function __invoke()
    {
        return CategoryResource::collection(Category::where('is_active', true)->orderBy('name')->get());
    }
}
