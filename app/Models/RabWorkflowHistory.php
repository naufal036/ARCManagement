<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RabWorkflowHistory extends Model
{
    protected $fillable = ['rab_id', 'actor_id', 'recipient_id', 'status', 'note'];
    public function rab(): BelongsTo { return $this->belongsTo(Rab::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
    public function recipient(): BelongsTo { return $this->belongsTo(User::class, 'recipient_id'); }
}
