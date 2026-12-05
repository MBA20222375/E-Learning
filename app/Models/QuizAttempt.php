<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $table = 'quiz_attempts';

    protected $fillable = [
        'student_id',
        'quiz_id',
        'score',
        'total_questions',
        'correct_answers',
        'is_passed',
        'status',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'score'      => 'decimal:2',
        'is_passed'  => 'boolean',
        'started_at' => 'datetime',
        'finished_at'=> 'datetime',
    ];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function studentAnswers()
    {
        return $this->hasMany(StudentAnswer::class, 'attempt_id');
    }
}
