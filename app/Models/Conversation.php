<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model {
    protected $fillable = ['store_id', 'user_id', 'product_id', 'buyer_name', 'channel', 'status',
        'seller_read_at', 'seller_last_read_message_id', 'flagged_at', 'archived_at', 'spam_at',
        'reminder_at', 'reminder_note', 'is_simulation'];
    protected $casts = [
        'seller_read_at' => 'datetime', 'flagged_at' => 'datetime', 'archived_at' => 'datetime',
        'spam_at' => 'datetime', 'reminder_at' => 'datetime', 'is_simulation' => 'boolean',
        'seller_last_read_message_id' => 'integer',
    ];

    public function store(): BelongsTo { return $this->belongsTo(Store::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function messages(): HasMany { return $this->hasMany(Message::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function approvals(): HasMany { return $this->hasMany(Approval::class); }
    public function agentLogs(): HasMany { return $this->hasMany(AgentLog::class); }

    public function simulasi(): bool {
        // Kanal lama bawaan database adalah 'simulasi' untuk banyak chat
        // nyata, jadi penanda uji hanya kolom eksplisit ini.
        return (bool) $this->is_simulation;
    }
}
