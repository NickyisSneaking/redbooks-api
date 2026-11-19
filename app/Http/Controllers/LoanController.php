<?php

namespace App\Http\Controllers;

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

}
