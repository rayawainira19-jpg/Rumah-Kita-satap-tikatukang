<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LearningTask extends Model { protected $guarded=['id']; protected function casts(): array {return ['due_at'=>'datetime','published_at'=>'datetime'];} public function assignment(){return $this->belongsTo(TeachingAssignment::class,'teaching_assignment_id');} public function submissions(){return $this->hasMany(TaskSubmission::class);} }
