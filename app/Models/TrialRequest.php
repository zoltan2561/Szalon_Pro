<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'email', 'theme', 'phone', 'consented_at', 'status'])]
class TrialRequest extends Model
{
    use HasFactory;

    public const STATUSES = ['new', 'contacted', 'created', 'rejected'];

    protected static function booted(): void
    {
        static::saving(function (self $request): void {
            $open = in_array($request->status, ['new', 'contacted'], true);
            $request->open_email = $open ? $request->email : null;
            $request->open_slug = $open ? $request->slug : null;
        });
    }

    protected $attributes = ['status' => 'new'];
}
