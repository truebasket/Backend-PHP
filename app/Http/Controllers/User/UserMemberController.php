<?php

namespace App\Http\Controllers\User;

use App\Models\UserMember;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class UserMemberController extends Controller
{
    /**
     * GET /api/user/members
     * List all members linked to the authenticated user
     * Used for "For me" dropdown in My Cart / Booking screen
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $members = UserMember::where('user_id', $user->id)->get();

        // Build the list starting with "Me" (the user themselves)
        $list = [
            [
                'id' => null,
                'type' => 'self',
                'name' => $user->name ?? 'Me',
                'phone' => $user->phone,
                'photo' => $user->photo ?? null,
                'relationship' => 'self'
            ]
        ];

        foreach ($members as $member) {
            $list[] = [
                'id' => $member->id,
                'type' => 'member',
                'name' => $member->name,
                'phone' => $member->phone,
                'photo' => $member->photo ?? null,
                'relationship' => $member->relationship ?? null
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $list
        ], 200);
    }

    /**
     * POST /api/user/members
     * Add a new member (friend/relative)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:15',
            'relationship' => 'nullable|string|max:50',
            'photo' => 'nullable|string|max:500'
        ]);

        $user = $request->user();

        $member = UserMember::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'relationship' => $validated['relationship'] ?? null,
            'photo' => $validated['photo'] ?? null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Member added successfully',
            'data' => [
                'id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'relationship' => $member->relationship,
                'photo' => $member->photo
            ]
        ], 201);
    }

    /**
     * GET /api/user/members/{member_id}
     * Get a single member's details
     */
    public function show(Request $request, $member_id)
    {
        $user = $request->user();
        $member = UserMember::where('id', $member_id)->where('user_id', $user->id)->first();

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Member not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'relationship' => $member->relationship,
                'photo' => $member->photo,
                'created_at' => $member->created_at
            ]
        ], 200);
    }

    /**
     * PUT /api/user/members/{member_id}
     * Update an existing member
     */
    public function update(Request $request, $member_id)
    {
        $user = $request->user();
        $member = UserMember::where('id', $member_id)->where('user_id', $user->id)->first();

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Member not found'
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:100',
            'phone' => 'sometimes|string|max:15',
            'relationship' => 'nullable|string|max:50',
            'photo' => 'nullable|string|max:500'
        ]);

        $member->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Member updated successfully',
            'data' => [
                'id' => $member->id,
                'name' => $member->name,
                'phone' => $member->phone,
                'relationship' => $member->relationship,
                'photo' => $member->photo
            ]
        ], 200);
    }

    /**
     * DELETE /api/user/members/{member_id}
     * Remove a member
     */
    public function destroy(Request $request, $member_id)
    {
        $user = $request->user();
        $member = UserMember::where('id', $member_id)->where('user_id', $user->id)->first();

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Member not found'
            ], 404);
        }

        $member->delete();

        return response()->json([
            'success' => true,
            'message' => 'Member removed successfully'
        ], 200);
    }
}
