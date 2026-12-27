<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Um aviso do sino que o usuário já viu. Os avisos em si não são guardados: são calculados a cada acesso.
 */
class NotificationRead extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'notification_key',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
