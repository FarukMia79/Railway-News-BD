<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SiteVisit extends Model
{
    protected $fillable = ['visit_date', 'visitor_hash', 'hits'];

    /**
     * Record a public page visit, aggregating per unique visitor per day.
     */
    public static function record(Request $request): void
    {
        try {
            $date = today()->toDateString();
            $hash = hash('sha256', ($request->ip() ?? '0.0.0.0') . '|' . substr((string) $request->userAgent(), 0, 200));
            $now = now();

            DB::table('site_visits')->upsert(
                [[
                    'visit_date'   => $date,
                    'visitor_hash' => $hash,
                    'hits'         => 1,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]],
                ['visit_date', 'visitor_hash'],
                [
                    'hits'       => DB::raw('hits + 1'),
                    'updated_at' => $now,
                ]
            );
        } catch (\Throwable $e) {
            // Never fail public requests if migration/DB is unavailable
        }
    }
}
