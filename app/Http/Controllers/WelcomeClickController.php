<?php

namespace App\Http\Controllers;

use App\Models\WelcomeClick;
use Illuminate\Http\Request;

class WelcomeClickController extends Controller
{
    public function store(Request $request)
    {
        // Réponse JSON systématique : endpoint appelé en beacon (fire-and-forget),
        // hors convention api/* de l'application.
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'target' => 'required|string|regex:/^[a-z0-9_-]{1,40}$/',
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'errors' => $validator->errors()], 422);
        }

        WelcomeClick::create($validator->validated());

        return response()->json(['ok' => true]);
    }
}
