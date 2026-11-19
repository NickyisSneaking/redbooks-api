<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Gate;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    /**
     * List books.
     * 
     * Public. Supports search, sorting and pagination
     * 
     * @unauthenticated
     * @queryParam title string Search by title. Example: clean
     * @queryParam author string Search by author. Example: martin
     * @queryParam available boolean Only books with copies left. Example: true
     * @queryParam sort string Comma-seperated fields, prefix with - descending. Example: -title,author
     * @queryParam per_page integer Items per page (max 50). Example: 10
     */
   public function index(Request $request)
{
    $request->validate([
        'per_page' => 'nullable|integer|min:1|max:50',
    ]);

    $query = Book::query();

    if ($request->filled('title')) {
        $query->where('title', 'like', '%'.$request->query('title').'%');
    }

    if ($request->filled('author')) {
        $query->where('author', 'like', '%'.$request->query('author').'%');
    }

    if ($request->boolean('available')) {
        $query->where('copies', '>', 0);
    }

    $allowed = ['title', 'author', 'copies', 'created_at'];

    foreach (array_filter(explode(',', (string) $request->query('sort'))) as $field) {
        $column = ltrim($field, '-');

        if (in_array($column, $allowed, true)) {
            $query->orderBy($column, str_starts_with($field, '-') ? 'desc' : 'asc');
        }
    }

    $query->orderBy('id');

    return BookResource::collection(
        $query->paginate($request->integer('per_page', 10))->withQueryString()
    );
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', Book::class);
        //store books
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'isbn' => 'required|string|unique:books,isbn',
            'copies' => 'required|integer|min:0',
        ]);

        return new BookResource(Book::create($data));
    }

    /**
     * Display the specified resource.
     */
    public function show(Book $book)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Book $book)
    {
        Gate::authorize('update', $book);
        //update the books
          $data = $request->validate([
            'title' => 'sometimes|string|max:255',
            'author' => 'sometimes|string|max:255',
            'isbn' => 'sometimes|string|unique:books,isbn,' .$book->id,
            'copies' => 'sometimes|integer|min:0',
        ]);

        $book->update($data);

        return new BookResource($book);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Book $book)
    {
        Gate::authorize('delete', $book);
        //delete book
        $book->delete();

        return response()->noContent();
    }
}
