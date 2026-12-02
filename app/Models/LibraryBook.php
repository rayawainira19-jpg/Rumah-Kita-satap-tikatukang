<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LibraryBook extends Model { protected $guarded=['id']; public function loans(){return $this->hasMany(LibraryLoan::class,'book_id');} }
