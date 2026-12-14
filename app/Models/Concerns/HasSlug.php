<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** Slug otomatis dari kolom sumber bila kosong, dan dijaga unik. */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::saving(function ($model) {
            $base = Str::slug($model->slug ?: $model->{$model->slugSource()}) ?: 'item';
            $slug = $base;
            $i = 2;
            while (static::where('slug', $slug)->when($model->exists, fn ($q) => $q->whereKeyNot($model->getKey()))->exists()) {
                $slug = $base.'-'.$i++;
            }
            $model->slug = $slug;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
