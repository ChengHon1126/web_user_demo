<?php
/*
    簽核範本
    @author Zeke
    @date 2025-12-03
*/

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\FlowController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Actions\Common\File;
use App\Enums\Area;
use App\Models\User;
use App\Models\ApprovalRequest;
use App\Models\Announcement;
use App\Models\AnnouncementType;
use App\Models\AnnouncementRead;
use App\Models\T8Department;
use Spatie\Permission\Models\Role;
use App\Http\Resources\FileResource;


class AnnouncementRequestController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'AnnouncementRequest';
    const FLOW_HEIGHT = '80px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '發布公告';
    const FLOW_VIEW   = 'pages.approval.announcement_request.index';
    const FLOW_JS     = 'approval/announcement_request';

    //權限
    public static function middleware(): array
    {
        return [
            //new Middleware('permission:menu.6003.view',    only: ['index']),
            //new Middleware('permission:menu.6003.create',  only: ['create', 'store']),
            //new Middleware('permission:menu.6003.edit',    only: ['edit', 'update']),
            //new Middleware('permission:menu.6003.delete',  only: ['destroy']),
        ];
    }

    //顯示
    public function show($id)
    {
        $model = Announcement::with(['attachments'])->where('id', $id)->firstOrFail();
        extract($this->get_form_data());
        return $this->showApprovalForm($model, [
            'mainData' => [
                'title'                    => $model->title,
                'content'                  => $model->content,
                'type_id'                  => $model->type_id,
                'is_pinned'                => $model->is_pinned,
                'is_forced_read'           => $model->is_forced_read,
                'start_at'                 => $model->start_at,
                'end_at'                   => $model->end_at,
                'target_all'               => $model->isTargetAll(),
                'target_roles'             => $model->getSelectedRoleIds(),
                'target_departs'           => $model->getSelectedDepartmentIds(),
                'excluded_roles'           => $model->getExcludedRoleIds(),
                'excluded_departs'         => $model->getExcludedDepartmentIds(),
                'attachments'               => FileResource::collection($model->attachments),
            ],
            'options' => [
                'types'  => $types,
                'roles'  => $roles,
                'departs' => $departs,
            ],
        ]);
    }

    //新增
    public function create(Request $request)
    {
        extract($this->get_form_data());
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'is_forced_read'        => true,
                'target_all'            => true,
            ],
            'options' => [
                'types'  => $types,
                'roles'  => $roles,
                'departs' => $departs,
            ],
        ]);
    }

    //取得表單資料
    protected function get_form_data()
    {
        $types = AnnouncementType::active()->ordered()->get();
        $roles = Role::where('name', '!=', '超級管理員')->get();
        $departs = T8Department::getActive();
        return [
            'types'    => $types,
            'roles'    => $roles,
            'departs'  => $departs,
        ];
    }

    //建立
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表與明細
            'createModel' => function ($request) {
                $model = Announcement::create([
                    'title' => $request->input('title'),
                    'content' => $request->input('content', NULL),
                    'type_id' => $request->input('type_id'),
                    'status' => Announcement::STATUS_PUBLISHED,
                    'is_pinned' => $request->has('is_pinned') ? 1 : 0,
                    'is_forced_read' => $request->has('is_forced_read') ? 1 : 0,
                    'start_at' => $request->input('start_at', NULL),
                    'end_at' => $request->input('end_at', NULL),
                    'created_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);

                //寫入附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'announcement', 'attachments');
                }
                
                //同步對象
                $model->syncTargets($request);

                return $model;
            },
            // 自訂主旨
            'subject' => function ($model, $request) {
                return self::FLOW_TITLE . "：" . $model->title;
            },
        ]);
    }

    //更新
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            // 更新主表與明細
            'updateModel' => function ($model, $request) {
                //ddd($request->all());
                //智能更新主表
                $this->smartUpdate($model, $request, [
                    'title',
                    'content',
                    'type_id',
                    'is_pinned',
                    'is_forced_read',
                    'start_at',
                    'end_at',                    
                ]);
                //更新附件
                if ($request->filled('attachments')) {
                    File::syncFiles($model, $request->attachments, 'announcement', 'attachments');
                }                
                //同步對象
                $model->syncTargets($request);
            },
        ]);
    }
}
