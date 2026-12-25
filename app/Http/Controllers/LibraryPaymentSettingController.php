<?php

namespace App\Http\Controllers;

use App\Models\LibraryPaymentSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LibraryPaymentSettingController extends Controller
{
    
    public function show()
    {
        $settings = LibraryPaymentSetting::first();

        return response()->json([
            'settings' => $settings,
            'qr_code_url' => $settings
    ? asset('storage/' . $settings->qr_code_image)
    : null
        ]);
    }

    
    public function update(Request $request)
    {
         if ($request->user()->role !== 'owner') {
        return response()->json([
            'message' => 'Unauthorized'
        ], 403);
    }

        $request->validate([
            'sham_cash_number' => 'required|string|max:255',
            'qr_code_image' => 'nullable|image|max:2048',
        ]);

        $settings = LibraryPaymentSetting::first();

        if (!$settings) {
            $settings = new LibraryPaymentSetting();
        }

        $settings->sham_cash_number = $request->sham_cash_number;

        if ($request->hasFile('qr_code_image')) {

            if ($settings->qr_code_image) {
                Storage::disk('public')->delete($settings->qr_code_image);
            }

            $settings->qr_code_image =
                $request->file('qr_code_image')->store('payment_qr', 'public');
        }

        $settings->updated_by = $request->user()->id;
        $settings->save();

        return response()->json([
            'message' => 'Payment settings updated successfully',
            'settings' => $settings
        ]);
    }
}