<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TaskSubmission extends Model { protected $guarded=['id']; protected function casts(): array {return ['submitted_at'=>'datetime','score'=>'decimal:2'];} public function task(){return $this->belongsTo(LearningTask::class,'learning_task_id');} public function student(){return $this->belongsTo(Student::class);} }
