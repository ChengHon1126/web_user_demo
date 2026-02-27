<?php
/*
    流程管理
    @author Zeke
    @date 2025-08-21
*/
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\MeetingLink;

class MeetingController extends Controller /* implements HasMiddleware */{

    //權限
    /* public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1006.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1006.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1006.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1006.delete',  only: ['destroy']),
        ];
    } */

    //列表
    public function index() {
        return view("partials.table", [
            'title' => '會議連結',
            'main' => 'admin',
            'sub' => 'meeting',
            'filter' => ['header'],
            'border' => true,//邊框
            'strip' => true,//斑馬紋
            'create' => '新增連結',
        ]);
    }

    //列表資料
    public function data() {
        $data = MeetingLink::with('creator:id,name')->orderBy('id','desc')->get()->map(function($item) {
            return [
                'id'            => $item->id,
                'meeting_name'  => $item->meeting_name,
                'meeting_link'  => $item->meeting_link,
                'meeting_type'  => $item->meeting_type,
                'weekday'       => $item->weekday,
                'remark'        => $item->remark,
                'created_id'    => $item->creator ? $item->creator->id : '',
                'created_by'    => $item->creator ? $item->creator->name : '',
                'created_at'    => $item->created_at ? $item->created_at->format('Y-m-d H:i') : '',
            ];
        });
        return response()->json($data);
    }

    //新增
    public function create() {
        return view('pages.admin.meeting.meeting-edit', [
            'isEdit' => false,
        ]);
    }
    
    //建立
    public function store(Request $request) {

        MeetingLink::create([
            'meeting_name'  => $request->meeting_name,
            'meeting_link'  => $request->meeting_link,
            'meeting_type'  => $request->meeting_type,
            'weekday'       => $request->weekday,
            'remark'        => $request->remark??null,
            'created_by'    => Auth::id(),
        ]);

        return response()->json(['success' => true]);
    }

    //編輯
    public function edit($id) {
        return view('pages.admin.meeting.meeting-edit', [
            'data' => MeetingLink::findOrFail($id),
            'isEdit' => true,
        ]);
    }

    //更新
    public function update(Request $request, $id) {

        DB::beginTransaction();
        try {
            $link = MeetingLink::findOrFail($id);
            $link->meeting_name = $request->meeting_name;
            $link->meeting_link = $request->meeting_link;
            $link->meeting_type = $request->meeting_type;
            $link->weekday = $request->weekday;
            $link->remark = $request->remark;
            $link->save();

            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }
    
}