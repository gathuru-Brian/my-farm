<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class RecordLandingPageVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Schema::hasTable('landing_page_daily_visits')) {
            $date = now()->toDateString();
            DB::table('landing_page_daily_visits')->insertOrIgnore([
                'visit_date' => $date,
                'visits' => 0,
            ]);
            DB::table('landing_page_daily_visits')
                ->where('visit_date', $date)
                ->increment('visits');
        }

        return $next($request);
    }
}
