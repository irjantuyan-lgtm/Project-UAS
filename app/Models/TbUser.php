<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TbUser extends Model
{
    protected $table = 'Tb_user';

    protected $fillable = ['nama', 'email', 'password', 'no_hp', 'alamat', 'role'];

    protected $hidden = ['password'];

    protected $casts = ['password' => 'hashed'];
}
