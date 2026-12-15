<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A category the catalogue files products under. Table categories.
 *
 * Deleting one would delete its products too (the foreign key cascades),
 * so Admin\CategoryController::destroy() refuses while it has any.
 */
class Category extends Model
{
    protected $primaryKey = 'category_id';

    protected $fillable = [
        'name',
        'description'
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
