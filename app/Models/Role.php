<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;
     protected $table = 'm_roles';

    protected $fillable = ['name', 'slug'];

    /**
     * Relasi Many-to-Many ke Users.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'm_role_user');
    }
}