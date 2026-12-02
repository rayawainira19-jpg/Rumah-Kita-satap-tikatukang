<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CbtAnswer extends Model { protected $guarded=['id']; protected function casts(): array {return ['is_correct'=>'boolean','earned_points'=>'decimal:2'];} }
