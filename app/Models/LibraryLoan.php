<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LibraryLoan extends Model { protected $guarded=['id']; protected function casts(): array{return ['loaned_at'=>'date','due_at'=>'date','returned_at'=>'date'];} public function book(){return $this->belongsTo(LibraryBook::class,'book_id');} public function student(){return $this->belongsTo(Student::class);} }
