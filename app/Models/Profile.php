<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $fillable = array('user_id', 'phone', 'address');

    public $timestamps = true;

    public function user()
    {
        return $this->belongsTo('App\Models\User');
    }
}