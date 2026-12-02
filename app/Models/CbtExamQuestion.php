<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CbtExamQuestion extends Model { public $timestamps=false; protected $guarded=['id']; public function question(){return $this->belongsTo(QuestionBank::class,'question_bank_id');} }
