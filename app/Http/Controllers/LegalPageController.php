<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class LegalPageController extends Controller
{
    /**
     * @var list<string>
     */
    private const PAGES = ['about', 'terms', 'privacy', 'cookies'];

    public function show(string $page): View
    {
        abort_unless(in_array($page, self::PAGES, true), 404);

        return view('pages.legal', [
            'page' => $page,
            'title' => __('legal.pages.'.$page.'.title'),
            'lead' => __('legal.pages.'.$page.'.lead'),
            'sections' => __('legal.pages.'.$page.'.sections'),
        ]);
    }
}
