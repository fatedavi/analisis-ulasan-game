<?php

namespace App\Http\Controllers;

use App\Support\TextPreprocessor;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SentimentPreprocessController extends Controller
{
    public function __invoke(Request $request, TextPreprocessor $preprocessor): Response
    {
        $text = $request->string('text')->trim()->toString();

        return Inertia::render('sentiment/pra-pemrosesan', [
            'text' => $text === '' ? null : $text,
        ]);
    }
}
