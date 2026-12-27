<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;

class FormUser extends Authenticatable
{
    use HasUuids;

    protected $table = 'form_users';

    protected $fillable = ['core_user_id', 'yota_id', 'full_name', 'email', 'role'];

    protected $hidden = ['remember_token'];
}
