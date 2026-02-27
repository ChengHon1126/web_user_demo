<?php

namespace App\Jobs;

/* use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable; */

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class CallApiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $url;
    protected $params;

    public function __construct(string $url, array $params = [])
    {
        $this->url = $url;
        $this->params = $params;
        if (!is_array($this->params)) {
            throw new \Exception('Params 必須是 array');
        }
    }

    public function handle()
    {
        Http::timeout(20)->post($this->url, $this->params);
    }
}
