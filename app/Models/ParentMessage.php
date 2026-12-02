<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ParentMessage extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['read_at' => 'datetime']; }
    public function conversation() { return $this->belongsTo(ParentConversation::class, 'conversation_id'); }
    public function sender() { return $this->belongsTo(User::class, 'sender_id'); }
}
