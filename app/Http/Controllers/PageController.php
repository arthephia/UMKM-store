<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Gallery;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function story(): View
    {
        return view('pages.story');
    }

    public function gallery(): View
    {
        return view('pages.gallery', [
            'galleries' => Gallery::active()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function faq(): View
    {
        $faqs = Faq::active()->orderBy('sort_order')->orderBy('id')->get()
            ->groupBy(fn (Faq $faq) => filled($faq->kelompok) ? $faq->kelompok : 'Umum');

        return view('pages.faq', ['groups' => $faqs]);
    }
}
