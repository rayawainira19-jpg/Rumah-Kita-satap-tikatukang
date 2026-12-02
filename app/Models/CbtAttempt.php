<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CbtAttempt extends Model { protected $guarded=['id']; protected function casts(): array {return ['started_at'=>'datetime','submitted_at'=>'datetime','score'=>'decimal:2'];} public function exam(){return $this->belongsTo(CbtExam::class,'cbt_exam_id');} public function answers(){return $this->hasMany(CbtAnswer::class);} }
