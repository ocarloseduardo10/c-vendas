<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Inscrito da newsletter.
 */
class NewsletterSubscriber extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'email',
        'name',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
