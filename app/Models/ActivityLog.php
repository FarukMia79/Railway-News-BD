<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Lightweight audit trail that feeds the dashboard "recent activity" widget.
 */
class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'subject_title',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an activity. Never throws - logging must not break the request.
     */
    public static function record(
        string $action,
        ?string $type = null,
        $id = null,
        ?string $title = null,
        ?int $userId = null
    ): void {
        try {
            static::create([
                'user_id'       => $userId ?? auth()->id(),
                'action'        => $action,
                'subject_type'  => $type,
                'subject_id'    => $id,
                'subject_title' => $title ? mb_substr($title, 0, 250) : null,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
