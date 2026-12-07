<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    // Post -> table_name = posts
    // custome table name :
    // protected $table='table_name'

    // define cloumn name
    protected $fillable = array('user_id', 'first_name', 'last_name', 'summary', 'image');

    // untuk melakukan update field created_at dan updated_at secara otomatis
    public $timestamps = true;


    /** -----Realationship----- */
    /**
     * Get the user for the blog post.
     * ini untuk menghubungkan model User dengan Model Post
     */
    public function user()
    {
        return $this->belongsTo('App\Models\User');
    }
}