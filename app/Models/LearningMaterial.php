<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LearningMaterial extends Model { protected $guarded=['id']; protected function casts(): array { return ['published_at'=>'datetime']; } public function assignment(){return $this->belongsTo(TeachingAssignment::class,'teaching_assignment_id');} }
