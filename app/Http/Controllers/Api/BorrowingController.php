<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Borrowing;
use App\Models\Book;

class BorrowingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
 public function index(Request $request)
{
    $user = $request->user();

    if ($user->role === 'owner') {
        $borrowings = Borrowing::with('user', 'items.book')
            ->latest()
            ->get();
    } else {
        $borrowings = $user->borrowings()
            ->with('items.book')
            ->latest()
            ->get();
    }

    return response()->json([
        'success' => true,
        'borrowings' => $borrowings
    ]);
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    $validated = $request->validate([
        'items' => 'required|array|min:1',

        'items.*.book_id' => 'required|exists:books,id',

        'items.*.quantity' => 'required|integer|min:1',

        'items.*.return_date' => 'required|date|after_or_equal:today',
    ]);

    foreach ($validated['items'] as $item) {
        $book = Book::findOrFail($item['book_id']);

        if ($book->quantity < $item['quantity']) {
            return response()->json([
                'message' => 'Not enough books available',
                'book' => $book->name,
            ], 422);
        }
    }

    $borrowing = DB::transaction(function () use ($validated) {

        $borrowing = Borrowing::create([
            'user_id' => Auth::id(),
            'status' => 'preparing',
            'payment_status' => 'unpaid',
        ]);

        foreach ($validated['items'] as $item) {
            $borrowing->items()->create([
                'book_id' => $item['book_id'],
                'quantity' => $item['quantity'],
                'return_date' => $item['return_date'],
            ]);
        }

        return $borrowing;
    });

    return response()->json([
        'message' => 'Borrowing request created successfully',
        'borrowing' => $borrowing->load('items.book'),
    ], 201);
}
    /**
     * Display the specified resource.
     */
public function show(Request $request, $id)
{
    $user = $request->user();

    if ($user->role === 'owner') {
        $borrowing = Borrowing::with('items.book')
            ->findOrFail($id);
    } else {
        $borrowing = $user->borrowings()
            ->with('items.book')
            ->findOrFail($id);
    }

    return response()->json([
        'success' => true,
        'borrowing' => $borrowing
    ]);
}
    /**
     * Update the specified resource in storage.
     */
   public function update(Request $request, $id)
{
    
    if ($request->user()->role !== 'owner') {
        return response()->json([
            'message' => 'Unauthorized'
        ], 403);
    }

    $validated = $request->validate([
        'status' => 'sometimes|in:preparing,sent,received',
        'payment_status' => 'sometimes|in:unpaid,paid',
    ]);

    if (empty($validated)) {
        return response()->json([
            'message' => 'No data provided'
        ], 422);
    }

    $borrowing = DB::transaction(function () use ($validated, $id) {

        $borrowing = Borrowing::with('items')
            ->lockForUpdate()
            ->findOrFail($id);

        
        $order = ['preparing' => 1, 'sent' => 2, 'received' => 3];

        if (
            isset($validated['status']) &&
            $order[$validated['status']] < $order[$borrowing->status]
        ) {
            abort(422, 'Cannot move borrowing status backwards');
        }

        
        if (
            isset($validated['status']) &&
            $validated['status'] === 'sent' &&
            $borrowing->status === 'preparing'
        ) {
            foreach ($borrowing->items as $item) {
                $book = Book::lockForUpdate()->findOrFail($item->book_id);

                if ($book->quantity < $item->quantity) {
                    abort(422, 'Not enough books available: ' . $book->name);
                }

                $book->decrement('quantity', $item->quantity);
            }
        }

        $borrowing->update($validated);

        return $borrowing->load('items.book');
    });

    return response()->json([
        'message' => 'Borrowing updated successfully',
        'borrowing' => $borrowing
    ]);
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
