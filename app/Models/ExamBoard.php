<?php

namespace App\Models;

use App\Support\FilterOptions;
use Database\Factories\ExamBoardFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamBoard extends Model
{
    /** @use HasFactory<ExamBoardFactory> */
    use HasFactory;

    protected $fillable = ['name'];

    protected static function booted(): void
    {
        static::saved(fn () => FilterOptions::flush());
        static::deleted(fn () => FilterOptions::flush());
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
