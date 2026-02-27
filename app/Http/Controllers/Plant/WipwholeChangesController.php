<?php
/*
    作番大日程(修改紀錄)
    @author Zeke
    @date 2025-07-20
*/

namespace App\Http\Controllers\Plant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
//use Illuminate\Support\Facades\Crypt;
use Vinkla\Hashids\Facades\Hashids;
use Spatie\Permission\Models\Role;
use App\Enums\WipwholeEnum;
use App\Enums\Area;
use App\Actions\Common\Table;
use App\Actions\Common\OldWms;
use App\Actions\Common\Users;
use App\Actions\Common\Wipwhole;
use App\Actions\Common\Bpm;
use App\Models\WMS\Wipwholestatus;
use App\Models\InstallDailyTeam;
use App\Models\WipwholestatusChanges;
//use App\Models\WipwholestatusSiteConfirmation;
use App\Models\Files;
use App\Models\User;

class WipwholeChangesController extends Controller implements HasMiddleware
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.5002.view',    only: ['index']),
            new Middleware('permission:menu.5002.create',  only: ['create', 'store']),
            new Middleware('permission:menu.5002.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.5002.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        return view("partials.table", [
            'title' => '作番大日程(修改紀錄)', //
            'main' => 'plant',
            'sub' => 'wipwhole_changes',
            'filter' => ['header','excel'],
            'date' => true,//日期
            'border' => true,//邊框
            'strip' => true,//斑馬紋
        ]);
    }

    //列表資料
    public function data(Request $request)
    {
        [$start, $end] = Table::getRange($request);
        $data = WipwholestatusChanges::select([
                'wipwholestatus_changes.id', 
                'wipwholestatus_changes.contract_no', 
                'wipwholestatus_changes.facility_no', 
                'wipwholestatus_changes.field_name',
                'wipwholestatus_changes.old_value', 
                'wipwholestatus_changes.new_value', 
                'wipwholestatus_changes.reason', 
                'wipwholestatus_changes.change_type',
                'wipwholestatus_changes.status', 
                'wipwholestatus_changes.applied_at', 
                'wipwholestatus_changes.approved_at',
                'wipwholestatus_changes.first_status',
                'applicant.name as applicant_name',
                'approver.name as approver_name',
                DB::raw('COALESCE(c.field_label, wipwholestatus_changes.field_name) as field_label')
            ])
            ->leftJoin('users as applicant', 'wipwholestatus_changes.applicant_id', '=', 'applicant.id')
            ->leftJoin('users as approver', 'wipwholestatus_changes.approver_id', '=', 'approver.id')
            ->leftJoin('wipwholestatus_field as c', 'c.field_name', '=', 'wipwholestatus_changes.field_name')
            ->when($start && $end, function ($query) use ($start, $end) {
                return $query->whereBetween('wipwholestatus_changes.approved_at', [$start, $end]);
            })
            ->orderBy('wipwholestatus_changes.change_type')
            ->orderBy('wipwholestatus_changes.status')
            ->orderByDesc('wipwholestatus_changes.approved_at')
            ->get();

        // 檔案處理保持不變，因為這個關聯比較複雜
        $changeIds = $data->pluck('id');
        $files = Files::whereIn('fileable_id', $changeIds)
                    ->where('fileable_type', WipwholestatusChanges::class)
                    ->select(['id', 'filename', 'fileable_id'])
                    ->get()
                    ->groupBy('fileable_id');

        $data->each(function ($change) use ($files) {
            $changeFiles = $files->get($change->id, collect());
            $change->file_urls = $changeFiles->map(function ($file) {
                $previewUrl = URL::signedRoute('files.preview', [
                    'hash' => Hashids::encode($file->id),
                    'ext' => pathinfo($file->filename, PATHINFO_EXTENSION),
                ], now()->addDay());
                return [
                    'id' => $file->id,
                    'filename' => $file->filename,
                    'hash' => Hashids::encode($file->id),
                    'url' => $previewUrl
                ];
            });
        });

        return response()->json($data);
    }

    //審核
    public function approver(Request $request)
    {
        try {
            //ddd(Auth::user()->person->person_name);
            //ddd($request->all());
            $changeRecord = WipwholestatusChanges::findOrFail($request->id);
            
            // 檢查是否已經處理過
            if ($changeRecord->status != 0) {
                return response()->json([
                    'success' => false,
                    'message' => '此修改申請已經處理過了'
                ], 400);
            }

            DB::beginTransaction();

            $title = '作番號['.$changeRecord->facility_no.']變更申請' ;
            $user = User::find($changeRecord->applicant_id);
            //echo $title . "<br>";die;

            //初審
            if ($request->action == 'first') {

                $changeRecord->update([
                    'first_status' => 1,
                    'first_approver_id' => Auth::id(),
                    'first_approved_at' => now()
                ]);

                Mail::raw('初審通過，資料尚未更新，審核人：'.$user->person->person_name, function ($message) use ($title, $user) {
                    $message->to($user->person->email, $user->person->person_name)
                            ->subject($title.'初審通過');
                });
                
                DB::commit();
                
                return response()->json([
                    'success' => true,
                    'message' => '初審通過'
                ]);
                
            //通過
            }else if ($request->action == 'approve') {
                $wipwholeStatus = Wipwholestatus::where('id', $changeRecord->wip_id)->first();
                
                if( in_array($changeRecord->field_name, ['area_no','facility_area_no']) ) {
                    $new_value = Area::no($changeRecord->new_value);
                }else{
                    $new_value = $changeRecord->new_value;
                }
                //ddd($new_value);

                if ($wipwholeStatus) {
                    $wipwholeStatus->update([
                        $changeRecord->field_name => $new_value
                    ]);
                }
                $changeRecord->update([
                    'status' => 1,
                    'approver_id' => Auth::id(),
                    'approved_at' => now()
                ]);

                Mail::raw('審核通過，資料已更新，審核人：'.$user->person->person_name, function ($message) use ($title, $user) {
                    $message->to($user->person->email, $user->person->person_name)
                            ->subject($title.'已審核通過');
                });
                
                DB::commit();
                
                return response()->json([
                    'success' => true,
                    'message' => '審核通過，資料已更新'
                ]);
            //拒絕
            }else{
                $changeRecord->update([
                    'status' => 2,
                    'approver_id' => Auth::id(),
                    'approved_at' => now(),
                    'reject_reason' => $request->text ?? ''
                ]);
                Mail::raw('駁回理由：' . ($request->text ?? ''), function ($message) use ($title, $user) {
                    $message->to($user->person->email, $user->person->person_name)
                            ->subject($title.'已被駁回');
                });

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => '審核駁回'
                ]);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }

}
