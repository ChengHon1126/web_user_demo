<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\InstallDailyTeam;
use App\Models\User;

class InstallTeamSeeder extends Seeder
{
    /**
     * 安裝試車人員洗到新的資料庫
     * sail artisan db:seed --class=InstallTeamSeeder
     */
    public function run(): void
    {
        //InstallDailyTeam::truncate();
        $dbWMS = DB::connection('wms_old');
        $insertData = []; 
        $insertData2 = []; 
        $userMap = User::all()->keyBy('account_id');
        $existingOriginIds = InstallDailyTeam::pluck('origin_id')->toArray();

        $dbWMS->table('wipwholestatus_installteam')
            ->where('status', 1)
            ->where('installation_team', '!=', '')
            ->where('installation_team', '!=', '[]')
            ->where('installation_team', '!=', '[""]')
            ->whereNotNull('installation_team')
            ->get()
            ->each(function ($item) use (&$insertData, &$insertData2, $userMap, $existingOriginIds) {

                $installationTeam = json_decode($item->installation_team, true);
                $teamMembers = []; // 收集團隊成員名稱
                
                if (is_array($installationTeam)) {
                    foreach ($installationTeam as $account_id) {
                        // 根據員工編號找到對應的 user_id
                        $user = $userMap->get($account_id);
                        $creator = $userMap->get($item->installation_team_owner);

                        if ($user) {
                            $teamMembers[] = $user->name;
                            $originId = 'install_'.$item->id.'_'.$user->id;
                            // 檢查 origin_id 是否已存在
                            if (!in_array($originId, $existingOriginIds)) {
                                $insertData[] = [
                                    'wip_id' => $item->wipwholestatus_id,
                                    'user_id' => $user->id,
                                    'work_type' => 1,//安裝
                                    'user_type' => 1,//班長
                                    'created_by' => $creator->id ?? null,
                                    'created_at' => $item->installation_team_at,
                                    'origin_id' => $originId
                                ];
                            }
                        }
                    }
                    if (!empty($teamMembers)) {
                        $insertData2[] = [
                            'wip_id' => $item->wipwholestatus_id,
                            'work_type' => 1, // 安裝
                            'teams' => implode(',', $teamMembers)
                        ];
                    }
                }
            });

        $dbWMS->table('wipwholestatus_tryrunteam')
            ->where('status', 1)
            ->where('tryrun_team', '!=', '')
            ->where('tryrun_team', '!=', '[]')
            ->where('tryrun_team', '!=', '[""]')
            ->whereNotNull('tryrun_team')
            ->get()
            ->each(function ($item) use (&$insertData, &$insertData2, $userMap, $existingOriginIds) {

                $tryrunTeam = json_decode($item->tryrun_team, true);
                $teamMembers = []; // 收集團隊成員名稱

                if (is_array($tryrunTeam)) {
                    foreach ($tryrunTeam as $account_id) {
                        // 根據員工編號找到對應的 user_id
                        $user = $userMap->get($account_id);
                        $creator = $userMap->get($item->tryrun_team_owner);

                        if ($user) {
                            $teamMembers[] = $user->name;
                            $originId = 'tryrun_'.$item->id.'_'.$user->id;
                            // 檢查 origin_id 是否已存在
                            if (!in_array($originId, $existingOriginIds)) {
                                $insertData[] = [
                                    'wip_id' => $item->wipwholestatus_id,
                                    'user_id' => $user->id,
                                    'work_type' => 2,//試車
                                    'user_type' => 1,//班長
                                    'created_by' => $creator->id ?? null,
                                    'created_at' => $item->tryrun_team_at,
                                    'origin_id' => $originId
                                ];
                            }
                        }
                    }
                    if (!empty($teamMembers)) {
                        $insertData2[] = [
                            'wip_id' => $item->wipwholestatus_id,
                            'work_type' => 2,
                            'teams' => implode(',', $teamMembers)
                        ];
                    }
                }
            });
            
        /* echo "準備插入的資料筆數: " . count($insertData) . "\n";
        echo '<pre>' . print_r($insertData, 1) . '</pre>';
 */
        if (!empty($insertData)) {
            InstallDailyTeam::insert($insertData);
            $dbWMS->table('tmp_install_daily_team')->insert($insertData2);
            echo "成功插入 " . count($insertData) . " 筆資料\n";
        } else {
            echo "沒有新資料需要插入\n";
        }
    }
}
