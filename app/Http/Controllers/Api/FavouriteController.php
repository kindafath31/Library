<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;

use Illuminate\Support\Facades\Auth;
use App\Models\Book;
use Illuminate\Http\Request;

class FavouriteController extends Controller
{
    public function index(Request $request)
    {
        $validated=$request->validate([
         'language'=>'required|in:Arabic,English'
        ]);
        $isArabic=$validated['language']==='Arabic';
        $books=Auth::user()->favouriteBooks()->with('category')->get()->map(function($book) use($isArabic)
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
            'data' =>$books
        ]);
    }
    /*public function addToFavourite($bookId){
        Book::findOrFail($bookId);
        $user=Auth::user();
       if($user->bookfavourite()->where('book_id'.$bookId)->exist())
        {
             return response()->json([
            'success' => false,
            'message' =>'this book is already in your favourite',
             ],422);
        }
        $user->bookfavourite()->attached($bookId);
       return response()->json([
            'success' => true,
            'message' =>' book added to favourite',
            ],422);
    }
    public function deleteFromFavourite($bookId){
        Book::findOrFail($bookId);
        $user=Auth::user();
       if($user->bookfavourite()->where('book_id'.$bookId)->exist())
        {
             return response()->json([
            'success' => false,
            'message' =>'this book is not in your favourite',
             ],422);
        }
        $user->bookfavourite()->detach($bookId);
       return response()->json([
            'success' => true,
            'message' =>' book added to favourite',
            ],422);
    }*/
public function toggle($bookId)
{
    Book::findOrFail($bookId);
    $changes = Auth::user()->favouriteBooks()->toggle($bookId);

    // إذا تم إضافة الكتاب في مصفوفة attached تكون القيمة true، وإذا حُذف تكون false
    $isFavorite = count($changes['attached']) > 0;

    return response()->json([
        'success'     => true,
        'is_favorite' => $isFavorite,
        'message'     => $isFavorite ? 'Added to favorites' : 'Removed from favorites',
    ]);
}
}
