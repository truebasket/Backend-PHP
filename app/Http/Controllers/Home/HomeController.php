<?php

namespace App\Http\Controllers\Home;

use App\Http\Controllers\Controller;
use App\Models\Faq;

class HomeController extends Controller
{
    public function index()
    {
        $faqs = Faq::active()->get()->map(fn($f) => [
            'id'       => $f->id,
            'question' => $f->question,
            'answer'   => $f->answer,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'faqs' => $faqs,
            ],
        ]);
    }
}
