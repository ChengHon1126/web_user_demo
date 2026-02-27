<?php
/*
    保養流失報告書審批
    @author Zeke
    @date 2025-12-10
*/

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\FlowController;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Actions\Common\Flow;
use App\Enums\Area;
use App\Models\User;
use App\Models\ApprovalRequest;
use App\Models\WMS\ContractLossReport;
use App\Models\WMS\ContractLossReportFile;
use App\Models\WMS\Account;
use App\Models\WMS\ContractBSignedBack;
use App\Models\WMS\ConMaintanceExamineApply;
use App\Actions\Common\File;
use App\Http\Resources\FileResource;

class ContractLossApprovalController extends FlowController implements HasMiddleware
{
    const FLOW_SLUG   = 'ContractLoss';
    const FLOW_HEIGHT = '300px';
    const FLOW_SCROLL = false;
    const FLOW_TITLE  = '保養流失報告書';
    const FLOW_VIEW   = 'pages.approval.contract_loss.index';
    const FLOW_JS     = 'approval/contract_loss';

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
        $model = ContractLossReport::with([
            'contract.new_contractor',
            'contract.old_contractor',
            'contract.old_contractor_v2.person.department',
            'contract.new_contractor_v2.person.department',
            'contract.facilitys',
            'repairer',
            'approvalRequest.currentUsers.user',
            'creator',
            'signers.account.roles'
        ])->where('id', $id)->firstOrFail();
        
        // 如果沒有 approvalRequest（舊資料），使用舊版 ContractLossController 處理
        if (!$model->approvalRequest) {
            $legacyController = new \App\Http\Controllers\Sales\ContractLossController();
            return $legacyController->show($id);
        }
        
        // 使用已載入的關聯資料
        $contract = $model->contract;
        
        // 取得表單選項資料
        $formData = $this->get_form_data($model->contractno);
        $repairers = $formData['repairers'];

        // 檢查user的role是否為'總經理'
        $is_charmain = Auth::user()->hasRole('總經理');
        if ($is_charmain) {
            $is_charmain = true;
        } else {
            $is_charmain = false;
        }
        
        // 準備作番號資料
        $facilities = $contract ? $contract->facilitys->map(function($facility) {
            return [
                'id' => $facility->id,
                'facilityno' => $facility->facilityno,
            ];
        })->toArray() : [];
        
        // 取得契約起訖日期
        $contractStartDate = $contract ? $contract->contract_start_date : '';
        $contractEndDate = $contract ? $contract->contract_end_date : '';
        
        // 取得檔案
        $files = $this->getContractorFilesWithFallback($model);
        $chairmanFiles = $this->getChairmanFilesWithFallback($model);
        
        // 處理失約日期格式
        $lossDate = $model->loss_date ? $model->loss_date->format('Y-m-d') : '';
        
        // 處理失約原因（處理雙重 JSON 編碼的情況）
        $reasons = $model->reasons;
        //ddd($model);
        // 如果是字串，嘗試解碼
        if (is_string($reasons)) {
            // 第一次解碼
            $decoded = json_decode($reasons, true);
            
            // 如果解碼後還是字串，再解碼一次（處理雙重編碼）
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }
            
            $reasons = is_array($decoded) ? $decoded : [];
        }
        
        // 確保是陣列
        if (!is_array($reasons)) {
            $reasons = [];
        }
        
        return $this->showApprovalForm($model, [
            'mainData' => [
                'contract_no'           => $model->contractno,
                'company'               => $contract ? $contract->company : '',
                'repairerid'           => $model->repairerid,
                'repairer_name'         => $model->repairer ? $model->repairer->name . '(' . $model->repairer->account_id . ')' : '',
                'loss_date'             => $lossDate,
                'contract_start_date'   => $contractStartDate,
                'contract_end_date'     => $contractEndDate,
                'is_expired'            => $model->is_expired ?? 0,
                'facilities'            => $facilities,
                'notes'                 => $model->notes,
                'reasons'               => $reasons,
                'is_charmain'           => $is_charmain,
                // 'files'                 => $files,
                // 'chairman_files'        => $chairmanFiles,
                'contractor_files'      => FileResource::collection($model->contractor_files),
                'chairman_files'        => FileResource::collection($model->chairman_files),
            ],
            //下拉選項
            'options' => [
                'repairers' => $repairers,
            ],
        ]);
    }

    //新增
    public function create(Request $request)
    {
        $contract_no = $request->input('contractno', '');
        
        // 取得表單資料（不使用 extract，避免變數覆蓋）
        $formData = $this->get_form_data($contract_no);
        $contract = $formData['contract'];
        $repairers = $formData['repairers'];
        
        // 準備作番號資料
        $facilities = $contract ? $contract->facilitys->map(function($facility) {
            return [
                'id' => $facility->id,
                'facilityno' => $facility->facilityno,
            ];
        })->toArray() : [];
        
        // 取得契約起訖日期
        $contractStartDate = $contract ? $contract->contract_start_date : '';
        $contractEndDate = $contract ? $contract->contract_end_date : '';
        
        return $this->createApprovalForm([
            //主資料
            'mainData' => [
                'contract_no'           => $contract_no,
                'company'               => $contract ? $contract->company : '',
                'contract_start_date'   => $contractStartDate,
                'contract_end_date'     => $contractEndDate,
                'is_expired'            => 0,  // 預設為否
                'facilities'            => $facilities,
                'files'                 => [],  // 新增時檔案為空陣列
                'chairman_files'        => [],  // 董事長附件為空陣列
                'reasons'               => [],  // 失約原因為空陣列
            ],
            //下拉選項
            'options' => [
                'repairers' => $repairers,
            ],
        ]);
    }

    //取得表單資料
    protected function get_form_data($contract_no)
    {
        $contract = ContractBSignedBack::with([
            'new_contractor',
            'old_contractor',
            'old_contractor_v2.person.department',
            'new_contractor_v2.person.department',
            'facilitys'
        ])->where('contract_no', $contract_no)->first();
        
        // 取得保養員列表
        $repairers = Account::where('accounttype', 'B')
            ->whereNotNull('name')
            ->orderBy('name')
            ->pluck('name', 'accountid')
            ->toArray();
        
        return [
            'contract'  => $contract,
            'repairers' => $repairers,
        ];
    }

    //建立
    public function store(Request $request)
    {
        return $this->storeApprovalForm($request, [
            // 建立主表
            'createModel' => function($request) {
                $user = Auth::user();
                $contract = ContractBSignedBack::where('contract_no', $request->contract_no)->first();
                
                // 取得區域
                $area = $this->getAreaFromContract($request->contract_no);

            //    if $area不存在或是null，因為舊價審區域有南區，故改抓契約員的部門代碼判斷區域
                if($area == null || $area == '' || $area == '南區'){ 
                   $contractor = $contract->new_contractor_v2 ?: $contract->old_contractor_v2;
                    $deptid = $contractor?->person?->department?->dept_id;
                    if ($deptid) {
                        $area = $this->getAreaFromDeptid($deptid);
                    }
                }
         
                // if (!$area) {
                //     $contractor = $contract->new_contractor_v2 ?: $contract->old_contractor_v2;
                //     $deptid = $contractor?->person?->department?->dept_id;
                //     if ($deptid) {
                //         $area = $this->getAreaFromDeptid($deptid);
                //     }
                // }
                
                // 轉換區域名稱為短代碼
                // 如果已經是短代碼 (N, T, C, J, K, Y) 則直接使用
                // 否則嘗試從完整名稱或簡稱轉換
                $areaNo = null;
                if ($area) {
                    // 先檢查是否已經是有效的短代碼
                    if (in_array($area, ['N', 'T', 'C', 'J', 'K', 'Y'])) {
                        $areaNo =  $area;
                    } else {
                        // 嘗試從完整名稱轉換 (例如：北區 -> N)
                        $areaNo = Area::no($area);
                        // 如果失敗，嘗試從簡稱轉換 (例如：桃竹 -> T)
                        if (!$areaNo) {
                            $areaNo = Area::noShort($area);
                        }
                    }
                }
                
                // 調試日誌
                // 處理失約原因（處理可能的 JSON 字串或陣列）
                $reasons = $request->input('reasons', []);
                
                // 如果是 JSON 字串，先解碼
                if (is_string($reasons)) {
                    $decoded = json_decode($reasons, true);
                    $reasons = is_array($decoded) ? $decoded : [];
                }
                
                // 確保是陣列格式
                if (!is_array($reasons)) {
                    $reasons = [];
                }
                
                $model = ContractLossReport::create([
                    'contractno'    => $request->contract_no,
                    'repairerid'    => $request->repairerid,
                    'loss_date'     => $request->loss_date,
                    'reasons'       => $reasons,  // 直接傳陣列，模型會自動 JSON 編碼
                    'notes'         => $request->notes,
                    'is_expired'    => $request->is_expired ?? 0,  // 直接使用前端傳來的值
                    'area_no'       => $areaNo,
                    'created_by'    => $user->account_id,
                    'created_at'    => now(),
                ]);
                
             
                //寫入附件
                if ($request->filled('contractor_files')) {
                    File::syncFiles($model, $request->contractor_files, 'contract_loss', 'contractor_files');
                }
                
                return $model;
            },
            // 自訂主旨
            'subject' => function($model, $request) {
                $contract = ContractBSignedBack::where('contract_no', $request->contract_no)->first();
                return self::FLOW_TITLE . "：" . $request->contract_no . " " . ($contract ? $contract->company : '');
            },
        ]);
    }

 
   
    /**
     * 更新（處理審批流程）
     */
    public function update(Request $formData, $uuid)
    {
        return $this->updateApprovalForm($formData, $uuid, [
            'updateModel' => function($model, $request) {
                //智能更新主表
                $this->smartUpdate($model, $request, [
                    'repairerid',   
                    'loss_date',
                    'reasons',
                    'notes',
                    'is_expired',
                ]);
                //更新附件
                if ($request->filled('contractor_files')) {
                    File::syncFiles($model, $request->contractor_files, 'contract_loss', 'contractor_files');
                }
                //更新總經理附件
                if ($request->filled('chairman_files')) {
                    File::syncFiles($model, $request->chairman_files, 'contract_loss', 'chairman_files');
                }
            },
        ]);
    }

    /**
     * 統一檔案處理：檔案刪除
     */
    private function handleFileDeletion(Request $request, ContractLossReport $lossReport, $inputKey = 'remove_files')
    {
        $removeFiles = $request->input($inputKey);
        if (!$removeFiles) return;

        $removeFileIds = is_string($removeFiles) ? json_decode($removeFiles, true) : $removeFiles;
        if (!is_array($removeFileIds) || empty($removeFileIds)) return;

        $filesToDelete = \App\Models\Files::whereIn('id', $removeFileIds)
            ->where('fileable_type', ContractLossReport::class)
            ->where('fileable_id', $lossReport->id)
            ->get();
        
        foreach ($filesToDelete as $file) {
            Storage::disk($file->disk)->delete($file->path);
            $file->delete();
            
            ContractLossReportFile::where('contract_loss_id', $lossReport->id)
                ->where('file_name', $file->filename)
                ->delete();
        }
    }

    /**
     * 統一檔案處理：檔案上傳
     */
    private function handleFileUpload(Request $request, ContractLossReport $lossReport, $user, $inputKey, $category, $legacyType)
    {
        if (!$request->hasFile($inputKey)) return;

        foreach ($request->file($inputKey) as $file) {
            $newFile = \App\Models\Files::storeFile($file, $lossReport, $category, $user->id);
            
            ContractLossReportFile::create([
                'contract_loss_id' => $lossReport->id,
                'type'             => $legacyType,
                'file_name'        => $newFile->filename,
                'file_mime'        => $newFile->mime_type,
                'file_size'        => $newFile->size,
                'created_by'       => $user->account_id
            ]);
        }
    }

    /**
     * 統一檔案獲取（新舊版本向後相容）
     * 返回符合 x-approval.files 元件期望的格式
     */
    private function getFilesWithFallback(ContractLossReport $lossReport, $category, $legacyType = null)
    {
        try {
            if ($legacyType === null) {
                $legacyType = $category === 'contractor' ? 'A' : 'B';
            }
            
            $method = $category === 'contractor' ? 'contractor_files' : 'chairman_files';
            $newFiles = $lossReport->$method()->get();
            
            if ($newFiles && $newFiles->count() > 0) {
                return $newFiles->map(function($file) {
                    return [
                        'id'            => $file->id,
                        'name'          => $file->filename,
                        'url'           => $file->url(),
                        'size'          => $file->size,
                        'size_formatted' => $this->formatBytes($file->size),
                        'type'          => $file->type(),
                    ];
                })->toArray();
            }
            
            // 向後相容：處理舊版檔案格式
            $oldFiles = ContractLossReportFile::where('contract_loss_id', $lossReport->id)
                ->where('type', $legacyType)
                ->get();
            
            return $oldFiles->map(function($file) use ($legacyType) {
                // 為舊檔案建立下載 URL（使用舊版路由）
                $url = url("/sales/contract_loss/file/{$file->id}");
                
                return [
                    'id'            => $file->id,
                    'name'          => $file->file_name,
                    'url'           => $url,
                    'size'          => $file->file_size ?? 0,
                    'size_formatted' => $this->formatBytes($file->file_size ?? 0),
                    'type'          => $this->getFileTypeFromName($file->file_name),
                ];
            })->toArray();
        } catch (\Exception $e) {
            \Log::error("Error in getFilesWithFallback for {$category}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * 獲取契約員檔案（向後相容）
     */
    private function getContractorFilesWithFallback(ContractLossReport $lossReport)
    {
        return $this->getFilesWithFallback($lossReport, 'contractor', 'A');
    }

    /**
     * 獲取董事長附件（向後相容）
     */
    private function getChairmanFilesWithFallback(ContractLossReport $lossReport)
    {
        return $this->getFilesWithFallback($lossReport, 'chairman', 'B');
    }

    /**
     * 從合約獲取區域資訊
     */
    private function getAreaFromContract($contractno)
    {
        return ConMaintanceExamineApply::where('vol_no', $contractno)
            ->value('area');
    }

    /**
     * 從部門代碼獲取區域
     */
       private function getAreaFromDeptid($deptid)
    {
        // 開頭符合就算
        $area_dept_mapping = [
            'A502' => '宜花',
            'A503' => '北區',
            'A505' => '桃竹',
            'A506' => '中區',
            'A508' => '嘉南',
            'A507' => '高屏',
        ];
        return $area_dept_mapping[substr($deptid, 0, 4)] ?? null;
    }

    /**
     * 檔案下載/預覽
     */
    public function downloadFile($fileId)
    {
        try {
            $file = \App\Models\Files::findOrFail($fileId);
            
            // 使用 Storage facade 取得完整路徑
            $filePath = Storage::disk($file->disk)->path($file->path);
            
            if (!file_exists($filePath)) {
                abort(404, '檔案不存在：' . $filePath);
            }
            
            // 根據檔案類型決定是顯示還是下載
            $mimeType = $file->mime_type;
            
            // 圖片、PDF 直接在瀏覽器中顯示
            if (str_starts_with($mimeType, 'image/') || $mimeType === 'application/pdf') {
                return response()->file($filePath, [
                    'Content-Type' => $mimeType,
                    'Content-Disposition' => 'inline; filename="' . $file->filename . '"'
                ]);
            }
            
            // 其他檔案類型提供下載
            return response()->download($filePath, $file->filename);
            
        } catch (\Exception $e) {
            abort(404, '檔案讀取失敗：' . $e->getMessage());
        }
    }

    /**
     * 董事長附件下載/預覽
     */
    public function downloadChairmanFile($fileId)
    {
        return $this->downloadFile($fileId);
    }

    /**
     * 從檔名取得檔案類型（用於舊版檔案向後相容）
     */
    protected function getFileTypeFromName($filename)
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            return 'image';
        } elseif (in_array($ext, ['doc', 'docx'])) {
            return 'word';
        } elseif (in_array($ext, ['xls', 'xlsx'])) {
            return 'excel';
        } elseif ($ext === 'pdf') {
            return 'pdf';
        } elseif (in_array($ext, ['zip', '7z'])) {
            return 'zip';
        } else {
            return 'other';
        }
    }
}
