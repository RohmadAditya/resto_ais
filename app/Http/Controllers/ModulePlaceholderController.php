<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    public function show(string $title, string $phase, string $description): View
    {
        return view('modules.placeholder', [
            'title' => $title,
            'phase' => $phase,
            'description' => $description,
        ]);
    }
}
