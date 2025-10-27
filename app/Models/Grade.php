<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'score',
        'feedback',
        'submission_id',
        'graded_by',
    ];

    /**
     * Get the submission that owns the grade.
     */
    public function submission()
    {
        return $this->belongsTo(Submission::class);
    }

    /**
     * Get the grader (teacher) that owns the grade.
     */
    public function grader()
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
