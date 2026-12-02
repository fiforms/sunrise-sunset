<?php

namespace App\Http\Controllers;

use App\Support\Branding;

class BrandingController extends Controller
{
    public function logo()
    {
        $logo = Branding::logo();
        abort_unless($logo, 404);

        return response()->file($logo['path'], ['Content-Type' => $logo['mime']]);
    }
}
