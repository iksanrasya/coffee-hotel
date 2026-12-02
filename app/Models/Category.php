<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'type'];

    protected function casts(): array
    {
        return ['name' => 'string', 'type' => 'string'];
    }

    public function menus()
    {
        return $this->hasMany(Menu::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }
}
