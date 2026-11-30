<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(Tag::where('user_id', $request->user()->id)->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('tags')->where('user_id', $request->user()->id)],
        ]);

        return response()->json(Tag::create([...$data, 'user_id' => $request->user()->id]), 201);
    }

    public function sync(Request $request, int $id): JsonResponse
    {
        $transaction = Transaction::where('user_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate([
            'tag_ids' => 'present|array|max:30',
            'tag_ids.*' => ['integer', 'distinct', Rule::exists('tags', 'id')->where('user_id', $request->user()->id)],
        ]);
        $transaction->tags()->sync($data['tag_ids']);

        return response()->json($transaction->load('tags'));
    }
}
