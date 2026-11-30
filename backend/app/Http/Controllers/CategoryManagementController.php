<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryManagementController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => 'required|in:income,expense',
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('user_id', $request->user()->id)->where('type', $request->input('type'))],
        ]);

        return response()->json(Category::create([...$data, 'user_id' => $request->user()->id]), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $category = Category::where('user_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($category->id)->where('user_id', $request->user()->id)->where('type', $category->type)],
        ]);
        $category->update($data);

        return response()->json($category);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $category = Category::where('user_id', $request->user()->id)->findOrFail($id);
        abort_if(Transaction::where('category_id', $id)->exists() || Budget::where('category_id', $id)->exists() || DB::table('budget_categories')->where('category_id', $id)->exists(), 409, 'Category is in use.');
        $category->delete();

        return response()->json(null, 204);
    }
}
