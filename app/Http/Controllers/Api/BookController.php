<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Category;

class BookController extends Controller
{
    
    public function index()
    {
        $books = Book::with('category')->get();

        return response()->json([
            'success' => true,
            'data' => $books
        ]);
    }
// تصنيف حسب الفئة 
public function byCategory($categoryId)
{
    $category = Category::findOrFail($categoryId);

    $books = Book::where('category_id', $categoryId)
        ->get(['id', 'name', 'author', 'quantity', 'price']);

    return response()->json([
        'success' => true,
        'category' => $category->name,
        'books' => $books
    ]);
}
// Search books by name or category
public function search(Request $request)
{
    $validated = $request->validate([
        'type' => 'required|in:name,category',
        'search' => 'required|string'
    ]);

    $keyword = $validated['search'];
    $type = $validated['type'];

    $books = Book::with('category');

    if ($type == 'name') {

        $books->where('name', 'LIKE', "%{$keyword}%");

    } else {

        $books->whereHas('category', function ($q) use ($keyword) {
            $q->where('name', 'LIKE', "%{$keyword}%");
        });

    }

    $results = $books->get();

return response()->json([
    'success' => true,
    'type' => $type,
    'search' => $keyword,
    'message' => $results->isEmpty()
        ? 'No books found'
        : 'Books found successfully',
    'data' => $results
]);
}
   
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'quantity' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string'
        ]);

        $book = Book::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Book added successfully',
            'data' => $book
        ], 201);
    }

    public function show($id)
    {
        $book = Book::with('category')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $book
        ]);
    }

    public function update(Request $request, $id)
    {
        $book = Book::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'author' => 'sometimes|required|string|max:255',
            'category_id' => 'sometimes|required|exists:categories,id',
            'quantity' => 'sometimes|required|integer|min:0',
            'price' => 'sometimes|required|numeric|min:0',
            'description' => 'nullable|string'
        ]);

        $book->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Book updated successfully',
            'data' => $book
        ]);
    }

   
    public function destroy($id)
    {
        $book = Book::findOrFail($id);

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Book deleted successfully'
        ]);
    }
}