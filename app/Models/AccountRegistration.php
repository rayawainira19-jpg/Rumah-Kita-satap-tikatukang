<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountRegistration extends Model
{
    protected $fillable = [
        'type', 'student_id', 'name', 'username', 'email', 'password',
        'relationship', 'status', 'reviewed_by', 'reviewed_at', 'rejection_reason',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
