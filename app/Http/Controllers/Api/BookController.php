<?php

namespace App\Http\Controllers\Api;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Book;
use App\Models\Category;

class BookController extends Controller
{
    
    public function index(Request $request)
    {
  $validated= $request->validate(['language' => 'required|in:Arabic,English']);
    $isArabic=$validated['language']==='Arabic';

        $books = Book::with('category')->get()->map(function ($book) use($isArabic){
       return[
         'id'=> $book->id,
         'name'=>$isArabic?$book->name_Arabic:$book->name_English,
                  'author'=>$book->author,

         'description'=>$isArabic?$book->description_Arabic:$book->description_English,
         'price'=>$book->price,
         'quantity'=>$book->quantity,
         'category'=>$isArabic?$book->category->name_Arabic:$book->category->name_English,
       ];

        });

        return response()->json([
            'success' => true,
            'data' =>$books
        ]);
    }
// تصنيف حسب الفئة 
public function byCategory(Request $request,$categoryId)
{
    $category = Category::findOrFail($categoryId);
 $validated= $request->validate(['language' => 'required|in:Arabic,English']);
    $isArabic=$validated['language']==='Arabic';
    $books = Book::with('category')->where('category_id', $categoryId)
        ->get()->map(function ($book)use ($isArabic){
         return[
            'id'=> $book->id,
         'name'=>$isArabic?$book->name_Arabic:$book->name_English,
                  'author'=>$book->author,
         'description'=>$isArabic?$book->description_Arabic:$book->description_English,
         'price'=>$book->price,
         'quantity'=>$book->quantity,
         'category'=>$isArabic?$book->category->name_Arabic:$book->category->name_English,
         ];
        });

    return response()->json([
        'success' => true,
        'category' => $isArabic?$category->name_Arabic:$category->name_English,
        'books' => $books
    ]);
}
// Search books by name or category
public function search(Request $request)
{
    $validated = $request->validate([
        'search' => 'required|string',
        'language'=>'required|string|in:Arabic,English'
    ]);
    $keyword = $validated['search'];
    $isArabic=$validated['language']==='Arabic';
    $column=$isArabic?'name_Arabic':'name_English';
        $books = Book::with('category')->where($column,'LIKE', "%{$keyword}%")
        ->get()->map(function ($book)use($isArabic)
        { 
            return[
             'id'=> $book->id,
         'name'=>$isArabic?$book->name_Arabic:$book->name_English,
                  'author'=>$book->author,
         'description'=>$isArabic?$book->description_Arabic:$book->description_English,
         'price'=>$book->price,
         'quantity'=>$book->quantity,
         'category'=>$isArabic?$book->category->name_Arabic:$book->category->name_English,
            ];
        });
return response()->json([
    'success' => true,
    
    'message' => $books->isEmpty()
        ? 'No books found'
        : 'Books found successfully',
    'books' => $books,
]);}   
/*public function search(Request $request)
{
    $validated = $request->validate([
        'type' => 'required|in:name,category',
        'search' => 'required|string',
        'language'=>'required|string|in:Arabic,English'
    ]);
    $keyword = $validated['search'];
    $type = $validated['type'];
    $books = Book::with('category');
    $isArabic=$validated['language']==='Arabic';
    if($isArabic){
    if ($type == 'name') {
        $books->where('name_Arabic', 'LIKE', "%{$keyword}%");
    } else {
        $books->whereHas('category', function ($q) use ($keyword) {
            $q->where('name_Arabic', 'LIKE', "%{$keyword}%");
        });
    }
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
]);}   */
public function store(Request $request)
    {
        $validated = $request->validate([
            'name_Arabic' => 'required|string|max:255',
             'name_English' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'quantity' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0',
            'description_Arabic' => 'nullable|string',
            'description_English' => 'nullable|string'
        ]);

        $book = Book::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Book added successfully',
            'data' => $book
        ], 201);
    }

    public function show(Request $request ,$id)
    {
        $validated= $request->validate(['language' => 'required|in:Arabic,English']);
        
        $book = Book::with('category')->findOrFail($id);
           $isArabic=$validated['language'] ==='Arabic';
        $isfavourite=Auth::check()?Auth::user()->favouriteBooks()->where('book_id',$book->id)->exists():false;
        return response()->json([
            'success' => true,
            'data' => [
                'id'=> $book->id,
                  'name'=>$isArabic?$book->name_Arabic:$book->name_English,      
                     'author'=>$book->author,
                 'description'=>$isArabic?$book->description_Arabic:$book->description_English,
                 'price'=>$book->price,
                 'quantity'=>$book->quantity,
                 'category'=>$isArabic?$book->category->name_Arabic:$book->category->name_English,
                 'isfavourite'=>in_array($book->id,$favouriteIds),
                 ]
        ]);
    }

    public function update(Request $request, $id)
    {
        $book = Book::findOrFail($id);

        $validated = $request->validate([
            'name_Arabic' => 'sometimes|required|string|max:255',
             'name_English' => 'sometimes|required|string|max:255',
            'author' => 'sometimes|required|string|max:255',
            'category_id' => 'sometimes|required|exists:categories,id',
            'quantity' => 'sometimes|required|integer|min:0',
            'price' => 'sometimes|required|numeric|min:0',
            'description_Arabic' => 'nullable|string',
            'description_English' => 'nullable|string'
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