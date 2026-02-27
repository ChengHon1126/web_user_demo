<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Vinkla\Hashids\Facades\Hashids;
use App\Actions\Common\File;
use App\Models\Files;
use App\Models\Announcement;
use App\Models\AnnouncementType;
use App\Models\AnnouncementRead;
use App\Models\T8Department;
use Spatie\Permission\Models\Role;
use App\Http\Resources\FileResource;


class AnnouncementController extends Controller
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1013.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1013.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1013.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1013.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index() {
        return view("partials.table", [
            'title' => '公告管理',
            'main' => 'admin',
            'sub' => 'announcement',
            'filter' => ['header'],
            'border' => true,//邊框
            'strip' => true,//斑馬紋
            'create' => '新增公告',
        ]);
    }

    //列表資料
    public function data() 
    {
        $announcements = Announcement::with([
                'type:id,type_name,color',
                'creator:id,name',
                'updater:id,name',
                //'approvalStatus',
            ])
            ->select(['announcement.*', 'approval_status.status_name as approval_status_name'])
            ->leftJoin('approval_status', 'approval_status.id', '=', 'announcement.approval_status')
            ->orderBy('is_pinned', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // 取得所有公告 ID
        $ids = $announcements->pluck('id');

        // 批次取得檔案並依公告分組
        $filesGrouped = Files::whereIn('fileable_id', $ids)
            ->where('fileable_type', Announcement::class)
            ->select(['id', 'filename', 'fileable_id'])
            ->get()
            ->groupBy('fileable_id');

        $data = $announcements->map(function($item) use ($filesGrouped) {
            //ddd($item->approval_status);
            $files = $filesGrouped->get($item->id, collect());

            $fileUrls = $files->map(function ($file) {
                $previewUrl = URL::signedRoute('files.preview', [
                    'hash' => Hashids::encode($file->id),
                    'ext' => pathinfo($file->filename, PATHINFO_EXTENSION),
                ], now()->addDay());
                
                $downloadUrl = URL::signedRoute('files.download', [
                    'hash' => Hashids::encode($file->id),
                    'ext' => pathinfo($file->filename, PATHINFO_EXTENSION),
                ], now()->addDay());

                return [
                    'id' => $file->id,
                    'filename' => $file->filename,
                    'hash' => Hashids::encode($file->id),
                    'url' => $previewUrl,
                    'download' => $downloadUrl,
                ];
            })->values();

            return [
                'id' => $item->id,
                'title' => $item->title,
                'type_name' => $item->type ? $item->type->type_name : '',
                'type_color' => $item->type ? $item->type->color : '',
                'status' => $item->status,
                'status_text' => match($item->status) {
                    Announcement::STATUS_DRAFT => '草稿',
                    Announcement::STATUS_PUBLISHED => '發布',
                    Announcement::STATUS_ARCHIVED => '下架',
                    default => '未知',
                },
                'approval_status' => $item->approval_status_name ?? '',
                //'approval_status' => $item->approval_status?->label() ?? '',
                //'approval_status' => $item->approvalStatus ? $item->approvalStatus->name : '',
                'is_pinned' => $item->is_pinned,
                'is_forced_read' => $item->is_forced_read,
                'start_at' => $item->start_at ? $item->start_at->format('Y-m-d H:i') : '',
                'end_at' => $item->end_at ? $item->end_at->format('Y-m-d H:i') : '',
                'created_by' => $item->creator ? $item->creator->name : '',
                'created_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i') : '',
                'updated_by' => $item->updater ? $item->updater->name : '',
                'updated_at' => $item->updated_at ? $item->updated_at->format('Y-m-d H:i') : '',
                'file_urls' => $fileUrls,
            ];
        });

        return response()->json($data);
    }

    //新增
    public function create() 
    {
        extract($this->getFormData());
        return view('pages.admin.announcement.create', [
            'isEdit' => false,
            'types' => $types,
            'roles' => $roles,
            'departs' => $departs,
        ]);
    }

    //編輯
    public function edit($id) 
    {
        extract($this->getFormData());
        $announcement = Announcement::with('targets')->findOrFail($id);
        $announcement->isAll = $announcement->isTargetAll();
        $announcement->selectedRoles = $announcement->getSelectedRoleIds();
        $announcement->selectedDeparts = $announcement->getSelectedDepartmentIds();
        $announcement->excludedRoles = $announcement->getExcludedRoleIds();
        $announcement->excludedDeparts = $announcement->getExcludedDepartmentIds();

        return view('pages.admin.announcement.create', [
            'isEdit'        => true,
            'types'         => $types,
            'roles'         => $roles,
            'departs'       => $departs,
            'data'          => $announcement,
            'attachments'   => FileResource::collection($announcement->attachments),
        ]);
    }

    //取得選單資料
    private function getFormData()
    {
        $types = AnnouncementType::active()->ordered()->get();
        $roles = Role::where('name', '!=', '超級管理員')->get();
        $departs = T8Department::getActive();
        //ddd($departs);
        return [
            'types'    => $types,
            'roles'    => $roles,
            'departs'  => $departs,
        ];
    }

    //建立
    public function store(Request $request) 
    {
        //ddd($request->all());
        $validated = $request->validate([
            'title' => 'required|max:200',
            'type_id' => 'required|exists:announcement_types,id',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
        ]);
        DB::beginTransaction();
        try {
            $announcement = Announcement::create([
                'title' => $validated['title'],
                'content' => $request->input('content', NULL),
                'type_id' => $validated['type_id'],
                'status' => $request->has('is_draft') ? Announcement::STATUS_DRAFT : Announcement::STATUS_PUBLISHED,
                'is_pinned' => $request->has('is_pinned') ? 1 : 0,
                'is_forced_read' => $request->has('is_forced_read') ? 1 : 0,
                'start_at' => $validated['start_at'] ?: NULL,
                'end_at' => $validated['end_at'] ?: NULL,
                'approval_status' => NULL,
                'approval_flow_id' => NULL,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            // 儲存檔案
            if ($request->filled('attachments')) {
                File::syncFiles($announcement, $request->attachments, 'announcement', 'attachments');
            }

            // 處理發布對象
            $announcement->syncTargets($request);
            //$this->handleTargets($announcement, $request);

            DB::commit();
            return response()->json(['success' => true, 'message' => '公告建立成功']);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }

    //更新
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'title' => 'required|max:200',
            'type_id' => 'required|exists:announcement_types,id',
            'start_at' => 'nullable|date',
            'end_at' => 'nullable|date|after_or_equal:start_at',
        ]);

        DB::beginTransaction();
        try {
            $announcement = Announcement::findOrFail($id);
            
            $announcement->update([
                'title' => $validated['title'],
                'content' => $request->input('content', NULL),
                'type_id' => $validated['type_id'],
                'status' => $request->has('is_draft') ? Announcement::STATUS_DRAFT : Announcement::STATUS_PUBLISHED,
                'is_pinned' => $request->has('is_pinned') ? 1 : 0,
                'is_forced_read' => $request->has('is_forced_read') ? 1 : 0,
                'start_at' => $validated['start_at'] ?: null,
                'end_at' => $validated['end_at'] ?: null,
                'updated_by' => Auth::id(),
            ]);

            // 更新檔案
            if ($request->filled('attachments')) {
                File::syncFiles($announcement, $request->attachments, 'announcement', 'attachments');
            }

            // 清除舊的發布對象設定,重新建立
            $announcement->syncTargets($request);
            /* $announcement->targets()->delete();
            $this->handleTargets($announcement, $request); */

            DB::commit();
            return response()->json(['success' => true, 'message' => '公告更新成功']);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }

    public function readView($id)
    {
        return view('partials.table-detail', [
            'title'    => '已閱讀明細',
            'detailId' => $id,
        ]);
    }

    public function readData($id) 
    {
        $data = AnnouncementRead::with('user:id,name,account_id')
            ->where('announcement_id', $id)
            ->orderBy('read_at', 'desc')
            ->get()
            ->map(function($item) {
                // 計算閱讀時長(秒)
                $readingDuration = null;
                if ($item->read_at && $item->acknowledged_at) {
                    $readSeconds = $item->read_at->diffInSeconds($item->acknowledged_at);
                    
                    // 格式化為易讀格式
                    if ($readSeconds < 60) {
                        $readingDuration = $readSeconds . '秒';
                    } elseif ($readSeconds < 3600) {
                        $minutes = floor($readSeconds / 60);
                        $seconds = $readSeconds % 60;
                        $readingDuration = $minutes . '分' . ($seconds > 0 ? $seconds . '秒' : '');
                    } else {
                        $hours = floor($readSeconds / 3600);
                        $minutes = floor(($readSeconds % 3600) / 60);
                        $readingDuration = $hours . '小時' . ($minutes > 0 ? $minutes . '分' : '');
                    }
                }
                return [
                    'id' => $item->id,
                    'user_name' => $item->user ? $item->user->name : '',
                    'account_id' => $item->user ? $item->user->account_id : '',
                    'read_seconds' => $readSeconds ?? null,
                    'reading_duration' => $readingDuration,
                    'read_at' => $item->read_at ? $item->read_at->format('Y-m-d H:i:s') : '',
                    'acknowledged_at' => $item->acknowledged_at ? $item->acknowledged_at->format('Y-m-d H:i:s') : '',
                    'ip_address' => $item->ip_address,
                ];
            });
        return response()->json($data);
    }


    //刪除
    public function destroy($id)
    {
        try {
            $announcement = Announcement::findOrFail($id);
            $announcement->deleted_by = Auth::id();
            $announcement->save();
            $announcement->delete(); // 軟刪除
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return error_response($e);
        }
    }


    //顯示強制閱讀頁面
    public function forceRead($id)
    {
        $user = auth()->user();

        $announcement = Announcement::find($id);
        if (!$announcement) {
            session()->forget('intended_url');
            return redirect()->route('dashboard');
        }
        
        // 檢查是否已確認閱讀 (acknowledged_at)
        $hasAcknowledged = $announcement->reads()
            ->where('user_id', $user->id)
            ->whereNotNull('acknowledged_at')
            ->exists();
        
        // 已讀過就直接重導回原本要去的頁面
        if ($hasAcknowledged) {
            $intendedUrl = session('intended_url', route('dashboard'));
            session()->forget('intended_url');
            return redirect($intendedUrl);
        }

        // 檢查是否為強制閱讀公告
        if (!$announcement->is_forced_read) {
            return redirect()->route('announcement.index');
        }       

        // 記錄開啟時間 (read_at)
        $announcement->markAsReadBy($user);
        /* AnnouncementRead::updateOrCreate(
            [
                'announcement_id' => $announcement->id,
                'user_id' => $user->id,
            ],
            [
                'read_at' => now(), // 首次開啟或更新開啟時間
                'ip_address' => request()->ip(),
            ]
        ); */

        $announcement->attachments = FileResource::collection($announcement->attachments)->resolve();
        //ddd($announcement);
        return view('pages.admin.announcement.force-read', [
            'announcement' => $announcement,
        ]);
    }

    //點擊我已閱讀
    public function markAsRead(Request $request, Announcement $announcement)
    {
        $user = auth()->user();
    
        // 取得或建立閱讀記錄
        $read = $announcement->markAsReadBy($user);
        
        // 記錄確認閱讀時間 (acknowledged_at)
        if (!$read->acknowledged_at) {
            $read->update(['acknowledged_at' => now()]);
        }

        // 取得原本要去的頁面
        $intendedUrl = session('intended_url', route('dashboard'));
        session()->forget('intended_url');
        
        return response()->json([
            'success' => true,
            'redirect' => $intendedUrl,
        ]);
    }


    //公告列表
    public function list()
    {
        $user = auth()->user();

        $announcements = Announcement::with(['type:id,type_name,color','creator:id,name'])
            ->select(
                'id',
                'title',
                DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d') as created_date"),
                'type_id',
                'created_by',
                )
            ->where('status', Announcement::STATUS_PUBLISHED)
            // ✅ 已核准(3) 或 無需簽核(NULL)
            ->where(function($query) {
                $query->where('approval_status', 3)
                      ->orWhereNull('approval_status');
            })
            ->where(function($query) {
                $query->whereNull('start_at')
                      ->orWhere('start_at', '<=', now());
            })
            ->where(function($query) {
                $query->whereNull('end_at')
                      ->orWhere('end_at', '>=', now());
            })
            // ✅ 檢查發布對象
            ->where(function($query) use ($user) {
                // 全體員工
                $query->whereHas('targets', function($q) {
                    $q->where('target_type', 'all')
                        ->where('is_excluded', false);
                })
                // 或指定角色
                ->orWhereHas('targets', function($q) use ($user) {
                    $q->where('target_type', 'role')
                        ->where('is_excluded', false)
                        ->whereIn('target_id', $user->roles->pluck('id'));
                })
                // 或指定部門
                ->orWhereHas('targets', function($q) use ($user) {
                    $q->where('target_type', 'department')
                        ->where('is_excluded', false)
                        ->where('target_id', $user->dept_id);
                });
            })
            // ✅ 排除被排除的對象
            ->whereDoesntHave('targets', function($query) use ($user) {
                // 排除的角色
                $query->where('target_type', 'role')
                        ->where('is_excluded', true)
                        ->whereIn('target_id', $user->roles->pluck('id'));
            })
            ->whereDoesntHave('targets', function($query) use ($user) {
                // 排除的部門
                $query->where('target_type', 'department')
                        ->where('is_excluded', true)
                        ->where('target_id', $user->dept_id);
            })
            ->orderBy('is_pinned', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($announcements);
    }


    public function detail($id)
    {
        $announcement = Announcement::with(['type:id,type_name,color','creator:id,name'])->findOrFail($id);
        $announcement->attachments = FileResource::collection($announcement->attachments)->resolve();
        return view('pages.admin.announcement.detail', [
            'announcement' => $announcement,
        ]);
    }

}
