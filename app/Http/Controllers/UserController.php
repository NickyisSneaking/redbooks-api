<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * @group Users
 */
class UserController extends Controller
{
    /**
     * List users
     *
     * Librarian only.
     *
     * @authenticated
     * @queryParam role string Filter by librarian or user. Example: user
     * @queryParam search string Search name or email. Example: jane
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query();

        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        return UserResource::collection(
            $query->orderBy('id')->paginate(10)->withQueryString()
        );
    }

    /**
     * Create a user
     *
     * Librarian only.
     *
     * @authenticated
     * @bodyParam name string required Example: Jane Reader
     * @bodyParam email string required Must be unique. Example: jane@books.com
     * @bodyParam password string required Minimum 8 characters. Example: secret123
     * @bodyParam role string required librarian or user. Example: user
     */
    public function store(Request $request)
    {
        Gate::authorize('create', User::class);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(['librarian', 'user'])],
        ]);

        $user = new User(Arr::only($data, ['name', 'email', 'password']));
        $user->role = $data['role'];
        $user->save();

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    /**
     * View a user
     *
     * Librarians can view anyone. Users can view only themselves.
     *
     * @authenticated
     */
    public function show(User $user)
    {
        Gate::authorize('view', $user);

        return new UserResource($user);
    }

    /**
     * Update a user
     *
     * Librarian only. Send only the fields you want to change.
     *
     * @authenticated
     * @bodyParam name string Example: Jane Reader
     * @bodyParam email string Example: jane@books.com
     * @bodyParam password string Minimum 8 characters.
     * @bodyParam role string librarian or user. Example: user
     */
    public function update(Request $request, User $user)
    {
        Gate::authorize('update', $user);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'sometimes|string|min:8',
            'role' => ['sometimes', Rule::in(['librarian', 'user'])],
        ]);

        if (isset($data['role']) && $user->id === $request->user()->id && $data['role'] !== 'librarian') {
            return response()->json(['message' => 'You cannot remove your own librarian role.'], 422);
        }

        $user->fill(Arr::only($data, ['name', 'email', 'password']));

        if (isset($data['role'])) {
            $user->role = $data['role'];
        }

        $user->save();

        return new UserResource($user);
    }

    /**
     * Delete a user
     *
     * Librarian only. Not allowed for yourself, or for users with unreturned books.
     *
     * @authenticated
     */
    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);

        $hasActiveLoans = Loan::where('user_id', $user->id)
            ->whereNull('returned_at')
            ->exists();

        if ($hasActiveLoans) {
            return response()->json(['message' => 'This user still has borrowed books.'], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}