<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class QuestionBank extends Model { protected $guarded=['id']; protected function casts(): array {return ['options'=>'array'];} public function assignment(){return $this->belongsTo(TeachingAssignment::class,'teaching_assignment_id');} }
