<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanController extends Controller
{
    //controller browwer
    public function index(Request $request)
    {
        $user = $request->user();

        $loans = Loan::with('book')
            ->when($user->role !== 'librarian', fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->paginate(10);

        return response()->json($loans);
    }

    public function borrow(Request $request, Book $book)
    {
        $user = $request->user();

        if ($book->copies < 1) {
            return response()->json(['message' => 'No copies available'], 422);
        }

        $alreadyBorrowed = Loan::where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->whereNull('returned_at')
            ->exists();

        if ($alreadyBorrowed) {
            return response()->json(['message' => 'You already borrowed this book'], 422);
        }

        $loan = DB::transaction(function () use ($user, $book) {
            $book->decrement('copies');

            return Loan::create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'borrowed_at' => now(),
                'due_at' => now()->addDays(14),
            ]);
        });

        return response()->json($loan->load('book'), 201);
    }

    public function returnBook(Request $request, Loan $loan)
    {
        $user = $request->user();

        if ($user->role !== 'librarian' && $loan->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($loan->returned_at) {
            return response()->json(['message' => 'Already returned'], 422);
        }

        DB::transaction(function () use ($loan) {
            $loan->update(['returned_at' => now()]);
            $loan->book->increment('copies');
        });

        return response()->json($loan->load('book'));
    }
    /**
 * List a user's loans
 *
 * Users see only their own loans. Librarians can see anyone's.
 *
 * @authenticated
 * @queryParam status string Filter by active, returned, or overdue. Example: active
 */
public function userLoans(Request $request, User $user)
{
    $auth = $request->user();

    if ($auth->role !== 'librarian' && $auth->id !== $user->id) {
        return response()->json(['message' => 'You are not allowed to do this.'], 403);
    }

    $status = $request->query('status');

    $loans = $user->loans()
        ->with('book')
        ->when($status === 'active', fn ($q) => $q->whereNull('returned_at'))
        ->when($status === 'returned', fn ($q) => $q->whereNotNull('returned_at'))
        ->when($status === 'overdue', fn ($q) => $q->whereNull('returned_at')->where('due_at', '<', now()))
        ->latest()
        ->paginate(10)
        ->withQueryString();

    return response()->json($loans);
}

/**
 * List a book's loan history
 *
 * Librarian only.
 *
 * @authenticated
 */
public function bookLoans(Request $request, Book $book)
{
    if ($request->user()->role !== 'librarian') {
        return response()->json(['message' => 'You are not allowed to do this.'], 403);
    }

    $loans = $book->loans()
        ->with('user:id,name,email')
        ->latest()
        ->paginate(10);

    return response()->json($loans);
}

}
