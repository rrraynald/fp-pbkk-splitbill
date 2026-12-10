<?php

namespace App\Http\Requests;

/** Aturan sama seperti tambah; unique mengabaikan kategori yang sedang diubah. */
class UpdateCategoryRequest extends StoreCategoryRequest {}
