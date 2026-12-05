<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $table = 'quizzes';

    protected $fillable = [
        'title',
        'description',
        'course_id',
        'pass_mark',
    ];

    protected $casts = [
        'pass_mark' => 'integer',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('id');
    }

    public function attempts()
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function bestAttemptFor($userId)
    {
        return $this->attempts()
            ->where('student_id', $userId)
            ->where('status', 'completed')
            ->orderByDesc('score')
            ->first();
    }

    public function passedBy($userId): bool
    {
        return $this->attempts()
            ->where('student_id', $userId)
            ->where('status', 'completed')
            ->where('is_passed', true)
            ->exists();
    }
}
