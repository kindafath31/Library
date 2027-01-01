<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Book;


class CategoryController extends Controller
{
   public function showall (Request $request)
   {
     $validated= $request->validate(['language' => 'required|in:Arabic,English']);
                $isArabic=$validated['language'] ==='Arabic';

       $categories = Category::all()->map(function ($category) use($isArabic){
       return[
         'id'=> $category->id,
         'name'=>$isArabic?$category->name_Arabic:$category->name_English,
       ];
        });
         return response()->json([
            'success' => true,
            'data' =>$categories,
        ]);

   }
   public function store (Request $request)
   {
     $validated= $request->validate([
        'name_Arabic'=>'required|string|max:20',
         'name_English'=>'required|string|max:20'
     ]);
       $category = Category::create($validated);
    
         return response()->json([
            'success' => true,
            'data' =>$category,
        ],201);

   }
   public function delete ($categoryId)
   {
    
       $category = Category::FindOrFail($categoryId);
       if($category->books()->exists()){
         return response()->json(['message' => 'cannot delete category because it has books',422]);
       }
      $category->delete();

         return response()->json([
            'message' => 'deleted successfully',
            
        ]);

   }
}
