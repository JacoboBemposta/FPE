<?php

namespace App\Http\Controllers;

use App\Services\Chatbot;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function __invoke(Request $request, Chatbot $chatbot)
    {
        abort_unless(config('chatbot.activo'), 404);

        $datos = $request->validate(['pregunta' => ['required', 'string', 'max:200']]);

        return response()->json($chatbot->responder($datos['pregunta']));
    }
}
