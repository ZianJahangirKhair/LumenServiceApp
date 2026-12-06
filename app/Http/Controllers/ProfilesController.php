<?php
namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfilesController extends Controller
{
    public function show()
    {
        $user = Auth::user()->load('profile');

        return response()->json($user, 200);
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'phone'   => 'required|max:20',
            'address' => 'required',
        ]);

        $profile = Profile::updateOrCreate(
            ['user_id' => Auth::user()->id],
            $request->only('phone', 'address')
        );

        return response()->json($profile, 200);
    }
}