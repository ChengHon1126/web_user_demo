<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Files;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Vinkla\Hashids\Facades\Hashids;

class AttachmentController extends Controller
{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1008.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1008.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1008.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1008.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index() {
        return view("partials.table", [
            'title' => '常用表單',
            'main' => 'admin',
            'sub' => 'attachment',
            'filter' => ['header'],
            'border' => true,//邊框
            'strip' => true,//斑馬紋
            'create' => '新增',
        ]);
    }

    //列表資料
    public function data() {
        $attachments = Attachment::with('createdBy:id,name','updatedBy:id,name')
            ->orderBy('is_pinned','desc')
            ->orderBy('updated_at','desc')
            ->get();

        // 取得所有附件 id
        $ids = $attachments->pluck('id');

        // 批次取得檔案並依附件分組
        $filesGrouped = Files::whereIn('fileable_id', $ids)
            ->where('fileable_type', Attachment::class)
            ->select(['id','filename','fileable_id'])
            ->get()
            ->groupBy('fileable_id');

        $data = $attachments->map(function($item) use ($filesGrouped) {
            $files = $filesGrouped->get($item->id, collect());

            $fileUrls = $files->map(function ($file) {
                $previewUrl = URL::signedRoute('files.preview', [
                    'hash' => Hashids::encode($file->id),
                    'ext' => pathinfo($file->filename, PATHINFO_EXTENSION),
                ], now()->addMinutes(5));
                $downloadUrl = URL::signedRoute('files.download', [
                    'hash' => Hashids::encode($file->id),
                    'ext' => pathinfo($file->filename, PATHINFO_EXTENSION),
                ], now()->addMinutes(5));

                return [
                    'id'       => $file->id,
                    'filename' => $file->filename,
                    'hash'     => Hashids::encode($file->id),
                    'url'      => $previewUrl,
                    'download'      => $downloadUrl,
                ];
            })->values();

            return [
                'id'         => $item->id,
                'title'      => $item->title,
                'is_pinned'  => $item->is_pinned,
                'created_id' => $item->createdBy ? $item->createdBy->id : '',
                'created_by' => $item->createdBy ? $item->createdBy->name : '',
                'created_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i') : '',
                'updated_by' => $item->updatedBy ? $item->updatedBy->name : '',
                'updated_at' => $item->updated_at ? $item->updated_at->format('Y-m-d H:i') : '',
                'file_urls'  => $fileUrls,
            ];
        });

        return response()->json($data);
    }

    //新增
    public function create() {
        return view('pages.admin.attachment.create', [
            'isEdit' => false,
        ]);
    }

    //建立
    public function store(Request $request) {
        $file = $request->file('attachment');
        $attachment = Attachment::create([
            'title'        => $request->title,
            'is_pinned'    => $request->is_pinned,
            'created_by'   => Auth::id(),
            'updated_by'   => Auth::id(),
        ]);
        if($file){
            //儲存檔案
            Files::storeFile($file, $attachment);
        }

        return response()->json(['success' => true]);
    }

    //編輯
    public function edit($id) {
        return view('pages.admin.attachment.create', [
            'data' => Attachment::findOrFail($id),
            'isEdit' => true,
        ]);
    }

    //更新
    public function update(Request $request, $id) {

        DB::beginTransaction();
        try {
            $file = $request->file('attachment');
            $attachment = Attachment::findOrFail($id);
            $attachment->title = $request->title;
            $attachment->is_pinned = $request->is_pinned;
            $attachment->updated_by = Auth::id();
            if($file){
                //儲存檔案
                Files::storeFile($file, $attachment);
            }
            $attachment->save();

            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return error_response($e);
        }
    }
    public function destroy($id)
    {
        try {
            $attachment = Attachment::findOrFail($id);
            $attachment->deleted_by = Auth::id();
            $attachment->save();
            $attachment->delete(); // 軟刪除
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return error_response($e);
        }
    }
}
