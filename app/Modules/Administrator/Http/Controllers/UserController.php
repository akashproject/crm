<?php

namespace App\Modules\Administrator\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administrator\Models\Setting;
use App\Modules\Users\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function view(Request $request, $email)
    {
        try {
            $user = User::where('email', base64_decode($email))->first();
            return view('administrator::users.view', compact('user'));
        } catch (\Illuminate\Database\QueryException $e) {
            //throw $th;
        }
    }
}
