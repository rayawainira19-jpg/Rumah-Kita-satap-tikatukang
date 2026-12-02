<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ParentConversation extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['last_message_at' => 'datetime']; }
    public function student() { return $this->belongsTo(Student::class); }
    public function parent() { return $this->belongsTo(User::class, 'parent_user_id'); }
    public function messages() { return $this->hasMany(ParentMessage::class, 'conversation_id'); }
}
