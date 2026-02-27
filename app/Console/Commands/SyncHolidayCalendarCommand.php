<?php

namespace App\Console\Commands;

use App\Models\WMS\HolidayCalendars;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncHolidayCalendarCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'holiday:sync {--year=}';
    protected $description = '同步假日行事曆';
    /**
     * The console command description.
     *
     * @var string
     */

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $year = $this->option('year') ?: date('Y');

        try {
            $url = "https://cdn.jsdelivr.net/gh/ruyut/TaiwanCalendar/data/{$year}.json";
            $response = Http::timeout(30)->get($url);

            if (!$response->successful()) {
                $this->error("API 呼叫失敗: " . $response->status());
                return Command::FAILURE;
            }

            $holidays = $response->json();
            // dd($holidays);
            $syncCount = 0;

            foreach ($holidays as $holiday) {
                HolidayCalendars::updateOrCreate(
                    ['date' => $holiday['date']],
                    [
                        'week' => $holiday['week'],
                        'isHoliday' => $holiday['isHoliday'],
                        'description' => $holiday['description'] ?? ''
                    ]
                );
                $syncCount++;
            }

            $this->info("成功同步 {$syncCount} 筆假日資料");
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("同步失敗: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
