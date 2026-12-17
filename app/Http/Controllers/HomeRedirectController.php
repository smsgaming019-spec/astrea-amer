<?php

namespace App\Http\Controllers;

use App\Http\Responses\LoginResponse;
use Illuminate\Http\Request;

class HomeRedirectController extends Controller
{
    public function __invoke(Request $request)
    {
        return redirect()->to(LoginResponse::homeFor($request->user()));
    }
}
