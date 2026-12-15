<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

abstract class Controller
{
    protected function passwordMatches(Request $request): bool
    {
        $password = $request->input('password');

        return is_string($password)
            && Hash::check($password, $request->user()->getAuthPassword());
    }
}
