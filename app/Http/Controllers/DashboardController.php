<?php

namespace App\Http\Controllers;

use App\Actions\Common\OldWms;
use App\Models\AnnouncementType;
use App\Models\ApprovalAssignment;
use App\Models\ApprovalRequest;
use App\Models\ApprovalStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $announcementTypes = AnnouncementType::active()->ordered()->get();

        return view('dashboard', [
            'announcementTypes' => $announcementTypes,
        ]);
    }

    // 待處理
    public function sign()
    {
        $request = ApprovalAssignment::select(
            'approval_assignments.id',
            'approval_assignments.star',
            'approval_assignments.created_at',
            'b.name as flow_name',
            'a.uuid',
            'a.subject',
            'c.account_id',
            'c.name as creator_name',
            'e.dept_name as dept_name',
        )
            ->leftJoin('approval_requests as a', 'a.id', '=', 'approval_assignments.request_id')
            ->leftJoin('approval_flows as b', 'b.id', '=', 'a.flow_id')
            ->leftJoin('users as c', 'c.id', '=', 'a.created_by')
            ->leftJoin('t8_person as d', 'd.person_id', '=', 'c.account_id')
            ->leftJoin('t8_department as e', 'e.dept_id', '=', 'd.dept_id')
            ->where('approval_assignments.status', 1) // 待處理
            ->where('approval_assignments.assigned_user_id', Auth::id())
            ->orderBy('approval_assignments.created_at', 'desc')
            ->get()
            ->map(function ($item) {
                // $creator = $item->request->creator;
                $subject = $item->subject;
                if ($item->flow_name && strpos($subject, $item->flow_name . '：') === 0) {
                    $subject = substr($subject, strlen($item->flow_name . '：'));
                }

                return (object) [
                    'cate' => $item->flow_name ?? '',
                    'doc_subject' => trim($subject),
                    'account_id' => $item->account_id,
                    'name' => $item->creator_name ?? '',
                    'dept_name' => $item->dept_name ?? '',
                    // 'created_at'        => $item->created_at,
                    'start_date' => $item->created_at->format('n/j'),
                    'sort_time' => $item->created_at,
                    'fd_id' => $item->id,
                    'star' => $item->star,
                    'type' => 1,
                    'url' => 'request/' . $item->uuid,
                    'uuid' => $item->uuid,
                    'bpm' => 2,
                ];
            });
        // ddd($request);
        $data = $request->sortByDesc('sort_time')->values();

        return response()->json($data);
    }

    // 已處理
    public function done()
    {
        $request = ApprovalAssignment::select(
            'approval_assignments.id',
            'approval_assignments.star',
            'approval_assignments.created_at',
            'b.name as flow_name',
            'a.uuid',
            'a.subject',
            'c.account_id',
            'c.name as creator_name',
            'e.dept_name as dept_name',
            'a.status',
            'f.status_name'
        )
            ->leftJoin('approval_requests as a', 'a.id', '=', 'approval_assignments.request_id')
            ->leftJoin('approval_flows as b', 'b.id', '=', 'a.flow_id')
            ->leftJoin('users as c', 'c.id', '=', 'a.created_by')
            ->leftJoin('t8_person as d', 'd.person_id', '=', 'c.account_id')
            ->leftJoin('t8_department as e', 'e.dept_id', '=', 'd.dept_id')
            ->leftJoin('approval_status as f', 'f.id', '=', 'a.status')
            ->where('approval_assignments.status', '!=', 1) // 已處理
            ->where('approval_assignments.assigned_user_id', Auth::id())
            ->orderBy('approval_assignments.created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return (object) [
                    'status_name' => $item->status_name,
                    'cate' => $item->flow_name ?? '',
                    'doc_subject' => $item->subject,
                    'account_id' => $item->account_id,
                    'name' => $item->creator_name ?? '',
                    'dept_name' => $item->dept_name ?? '',
                    'start_date' => $item->created_at->format('n/j'),
                    'sort_time' => $item->created_at,
                    'fd_id' => $item->id,
                    'status' => $item->status,
                    'type' => 1,
                    'url' => 'request/' . $item->uuid,
                ];
            });
        $data = $request->sortByDesc('sort_time')->values();

        return response()->json($data);
    }

    // 我發起的簽核
    public function approval()
    {

        $status = ApprovalStatus::pluck('status_name', 'id')->toArray();
        // 自創的簽核
        $requests = ApprovalRequest::with(/* 'status', */'currentStep')
            ->select(
                'id',
                'uuid',
                'subject', // 主旨
                DB::raw("DATE_FORMAT(created_at, '%c/%e') as start_date"),
                'created_at as sort_time',
                'status',
                'current_step_id',
            )
            ->where('created_by', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) use ($status) {
                $item->status_name = $status[$item->status] ?? '';
                $item->now_step_name = $item->currentStep ? $item->currentStep->step_name : '';
                $item->url = 'request/' . $item->uuid;

                return $item;
            });
        $data = $requests->sortByDesc('sort_time')->values();

        return response()->json($data);
    }

    // 系統通知
    public function notice()
    {
        $user_id = Auth::user()->account_id;
        $board = [];

        return response()->json($board);
    }

    // 公告欄
    /* public function board() {
        $dbWMS = DB::connection('wms_old');
        $board = $dbWMS->table('board as a')
                    ->select(
                        'a.id',
                        'a.title',
                        'a.create_at')
                    ->where('a.status', 'Y')
                    ->orderBy('a.create_at', 'desc')
                    ->get();
        return response()->json($board);
    } */

    /* public function boardDetail($id) {
        $dbWMS = DB::connection('wms_old');
        $board = $dbWMS->table('board as a')
                    ->select(
                        'a.id',
                        'a.title',
                        'a.content',
                        'a.attach',
                        'a.create_at',
                        'b.name as creater_name')
                    ->leftJoin('account as b', 'b.accountid', '=', 'a.creater')
                    //->where('a.status', 'Y')
                    ->where('a.id', $id)
                    ->first();
        $board->content = preg_replace('/[\r\n]+/', "\n", trim($board->content));
        $link = OldWms::get_link($board->attach);
        return view('board', compact('board', 'link'));
    } */

    public function updateStar(Request $request)
    {
        if ($request->type == 1) {
            $assignment = ApprovalAssignment::find($request->id);
            if ($assignment) {
                $assignment->star = $request->star;
                $assignment->save();

                return response()->json(['success' => true]);
            }

            return response()->json(['success' => false], 404);
        } elseif ($request->type == 2) {
            $dbBPM = DB::connection('bpm');
            $updated = $dbBPM->table('sys_notify_todo')
                ->where('fd_id', $request->id)
                ->update(['star' => $request->star]);
            if ($updated) {
                return response()->json(['success' => true]);
            }

            return response()->json(['success' => false], 404);
        }
    }

    // 移除通知
    public function removeNotice($id)
    {
        // ddd($id);
        $user_id = Auth::user()->account_id;
        $dbWMS = DB::connection('wms_old');
        $deleted = $dbWMS->table('notice')
            ->where('id', $id)
            ->where(function ($q) use ($user_id) {
                $q->where('permission', 'like', "%{$user_id}%")
                    ->orWhere('permission', 'ALL');
            })
            ->update(['haveread' => '1']);
        if ($deleted) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 404);
    }
}
