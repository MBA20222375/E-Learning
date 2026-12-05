<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Certificate extends Model
{
    protected $table = 'certificates';

    protected $fillable = [
        'student_id',
        'course_id',
        'reference',
        'final_score',
        'issued_at',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
    ];

    /**
     * Human readable, verifiable reference such as ELN-7K4Q-9M2B.
     */
    public static function newReference(): string
    {
        do {
            $reference = 'ELN-'
                . strtoupper(Str::random(4)) . '-'
                . strtoupper(Str::random(4));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
