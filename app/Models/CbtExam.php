<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CbtExam extends Model { protected $guarded=['id']; protected function casts(): array {return ['starts_at'=>'datetime','ends_at'=>'datetime','is_published'=>'boolean'];} public function assignment(){return $this->belongsTo(TeachingAssignment::class,'teaching_assignment_id');} public function questions(){return $this->hasMany(CbtExamQuestion::class)->orderBy('position');} public function attempts(){return $this->hasMany(CbtAttempt::class);} }
