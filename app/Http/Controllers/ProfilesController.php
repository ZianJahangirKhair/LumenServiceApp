<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfilesController extends Controller
{
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $input = $request->all();

        // validation
        $validationRules = [
            'first_name' => 'required|min:2',
            'last_name' => 'required|min:2',
            'summary' => 'required|min:10',
        ];

        $validator = \Validator::make($input, $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }
        // validation end


        // check apah profile dengan user_id terkait ada
        // kalau ada di update
        // kalau tidak ada di create
        $profile = Profile::where('user_id', Auth::user()->id)->first();

        if (!$profile) {
            $profile = new Profile;
            $profile->user_id = Auth::user()->id;
        }

        $profile->first_name = $request->input('first_name');
        $profile->last_name = $request->input('last_name');
        $profile->summary = $request->input('summary');

        // jika ada image yang diupload
        if ($request->hasFile('image')) {
            // menyusun nama file image
            // nama image nya terdiri dari {user_id}_{first_name}_{last_name}
            $firtName = str_replace(' ', '_', $request->input('first_name'));
            $lastName = str_replace(' ', '_', $request->input('last_name'));

            $imagName = Auth::user()->id . '_' . $firtName . '_' . $lastName;
            $request->file('image')->move(storage_path('uploads/image_profile'), $imagName);

            // hapus image yang sebelumnya
            $current_image_path = storage_path('avatar') . '/' . $profile->image;
            if (file_exists($current_image_path)) {
                unlink($current_image_path);
            }

            $profile->image = $imagName;
        }

        // Save profile
        $profile->save();

        return response()->json($profile, 200);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($userId)
    {
        $profile = Profile::where('user_id', $userId)->first();

        if(!$profile) {
            abort(404);
        }

        return response()->json($profile, 200);

    }

    /**
     * Display the specified resource.
     *
     * @param  string  $imageName
     * @return \Illuminate\Http\Response
     */
    public function image($imageName)
    {
        $imagePath = storage_path('uploads/image_profile') . '/' . $imageName;
        if (file_exists($imagePath)) {
            $file = file_get_contents($imagePath);
            return response($file, 200)->header('Content-Type', 'image/jpeg');
        }

        return response()->json(array(
            "message" => "Image not found"
        ), 401);

    }
}