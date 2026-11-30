<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function updateRole(Request $request, int $id): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_if($request->user()->id === $id, 409, 'Cannot change your own administrator role.');
        $data = $request->validate(['role' => 'required|in:user,admin']);
        $target = User::findOrFail($id);
        $target->forceFill(['role_id' => $data['role'] === 'admin' ? 1 : 2])->save();

        return response()->json(['id' => $target->id, 'role' => $target->roleName()]);
    }
}
