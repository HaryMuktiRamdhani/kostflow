<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class CronBillingController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $configuredSecret = (string) (config('app.cron_secret') ?: getenv('CRON_SECRET') ?: '');
        $providedSecret = (string) $request->header('X-Cron-Secret', '');

        if ($configuredSecret === '' || ! hash_equals($configuredSecret, $providedSecret)) {
            return response()->json([
                'ok' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $exitCode = Artisan::call('kostflow:billing');

        return response()->json([
            'ok' => $exitCode === 0,
            'exit_code' => $exitCode,
            'output' => trim(Artisan::output()),
            'ran_at' => now('Asia/Jakarta')->toIso8601String(),
        ], $exitCode === 0 ? 200 : 500);
    }
}