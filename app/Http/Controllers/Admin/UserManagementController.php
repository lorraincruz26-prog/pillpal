<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserManagementController extends Controller
{
    /**
     * Display list of all users
     */
    public function index(Request $request)
    {
        $query = User::withCount('medicines');

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        // Get users
        $users = $query->get();

        // Apply client-side filtering and sorting
        if ($request->filled('role')) {
            $roleFilter = $request->role;
            $users = $users->filter(function($user) use ($roleFilter) {
                return $user->role === $roleFilter;
            });
        }

        if ($request->filled('medicines')) {
            $medicinesFilter = $request->medicines;
            $users = $users->filter(function($user) use ($medicinesFilter) {
                if ($medicinesFilter === 'with_medicines') {
                    return $user->medicines_count > 0;
                } elseif ($medicinesFilter === 'no_medicines') {
                    return $user->medicines_count === 0;
                }
                return true;
            });
        }

        // Sort
        if ($request->filled('sort')) {
            $sort = $request->sort;
            if ($sort === 'name_asc') {
                $users = $users->sortBy('name');
            } elseif ($sort === 'name_desc') {
                $users = $users->sortByDesc('name');
            } elseif ($sort === 'role') {
                $users = $users->sortBy('role')->sortByDesc('created_at');
            } elseif ($sort === 'joined_desc') {
                $users = $users->sortByDesc('created_at');
            } elseif ($sort === 'joined_asc') {
                $users = $users->sortBy('created_at');
            } elseif ($sort === 'medicines_desc') {
                $users = $users->sortByDesc('medicines_count');
            } elseif ($sort === 'medicines_asc') {
                $users = $users->sortBy('medicines_count');
            } else {
                // Default: role first, then by creation date
                $users = $users->sortBy('role')->sortByDesc('created_at');
            }
        } else {
            // Default: role first, then by creation date
            $users = $users->sortBy('role')->sortByDesc('created_at');
        }

        return view('pages.admin.users', compact('users'));
    }

    /**
     * Store a new user
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:4',
            'role' => 'required|in:admin,user',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully!');
    }

    /**
     * Update an existing user
     */
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:admin,user',
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully!');
    }

    /**
     * Delete a user
     */
    public function destroy(User $user)
    {
        // Prevent admin from deleting themselves
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete your own account!');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully!');
    }
}

