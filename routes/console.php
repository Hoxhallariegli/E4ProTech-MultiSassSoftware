<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// 1. Process Message Queue (Try to send pending SMS to gateways)
Schedule::command('sms:send-queued')->everyMinute()->withoutOverlapping();

// 2. Generate Reminder SMS Queues (X hours before appointment)
Schedule::command('sms:send-reminders')->everyFiveMinutes()->withoutOverlapping();

// 3. External Keep-Alive Ping to Render WhatsApp Gateway so it never sleeps
Schedule::call(function () {
    try {
        $gatewayUrl = config('services.whatsapp.gateway_url', 'https://maroon-dove-866256.hostingersite.com/api/whatsapp/send');
        $parsed = parse_url($gatewayUrl);
        if (!empty($parsed['scheme']) && !empty($parsed['host'])) {
            $port = !empty($parsed['port']) ? ':' . $parsed['port'] : '';
            $healthUrl = "{$parsed['scheme']}://{$parsed['host']}{$port}/health";
            \Illuminate\Support\Facades\Http::timeout(8)->get($healthUrl);
        }
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::debug('WhatsApp Gateway keep-alive ping failed: ' . $e->getMessage());
    }
})->name('whatsapp-gateway-keep-alive')->everyFiveMinutes()->withoutOverlapping();
