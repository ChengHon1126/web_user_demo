<?php

namespace App\Http\Controllers\Finance;

use App\Exports\DepartmentBudgetExport;
use App\Http\Controllers\Controller;
use App\Models\DepartmentBudget;
use App\Models\T8Department;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\DelegationService; // 改用通用 DelegationService
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BudgetController extends Controller implements HasMiddleware
{
    private Carbon $editDeadline;
    private Carbon $openStart;
    private ?User $user;
    private DelegationService $delegationService;

    public function __construct()
    {
        $this->user = auth()->user();
        $this->delegationService = app(DelegationService::class); // 解析通用 service
        $this->openStart = Carbon::parse(config('budget.open_start'));
        $this->editDeadline = Carbon::parse(config('budget.edit_deadline'));
    }
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.11004.view', only: ['index']),
            new Middleware('permission:menu.11004.edit', only: ['edit', 'update', 'editBudget', 'updateBudget']),
        ];
    }

    public function index(): View
    {
        $permissions = $this->getUserPermissions();
        $now = Carbon::now();
        $isExpired = $now->isAfter($this->editDeadline);
        $hasStarted = $now->greaterThanOrEqualTo($this->openStart);
        $notYetOpen = !$hasStarted;
        $timeRemaining = $isExpired ? 0 : $now->diffInSeconds($this->editDeadline);
        $timeUntilOpen = $hasStarted ? 0 : $now->diffInSeconds($this->openStart, false);
        return view("partials.table", [
            'title' => '編列預算',
            'main' => 'finance',
            'sub' => 'budget',
            'type' => 'list',
            'filter' => ['excel', 'header'],
            'fixhead' => false,
            'border' => true,
            'strip' => true,
            'hasfoot' => true,
            'nsort' => true,
            'date' => true,
            'data' => [
//                'defaultDate' => Carbon::now()->addYear()->format('Y'),
                'defaultDate' => Carbon::now()->format('Y'), // 1月還要編輯2026的預算先改
                'permissions' => $permissions,
                'openStart' => $this->openStart->toISOString(),
                'editDeadline' => $this->editDeadline->toISOString(),
                'hasStarted' => $hasStarted,
                'notYetOpen' => $notYetOpen,
                'isExpired' => $isExpired,
                'timeRemaining' => $timeRemaining,
                'timeUntilOpen' => $timeUntilOpen,
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $year = $request->input('year');
        $permissions = $this->getUserPermissions();

        $query = DepartmentBudget::with(['department', 'accountingSubject', 'updatedBy'])
            ->where('year', $year);

        if (!$permissions['is_root'] && !$permissions['can_review']) {
            $deptIds = $this->getManageableDepartmentIds();
            if (!empty($deptIds)) {
                $query->whereIn('t8_department_id', $deptIds);
            } else {
                $query->whereRaw('1=0');
            }
        }

        return response()->json($query->get());
    }

    // 編輯
    public function editBudget(Request $request, $department_id): View|RedirectResponse
    {
        $now = Carbon::now();
        $isExpired = $now->isAfter($this->editDeadline);
        $notYetOpen = $now->lt($this->openStart);
        if ($notYetOpen) {
            return redirect()->route('finance.budget.index')
                ->with('error', '尚未開放編輯，請於開放時間後再試！');
        }
        if ($isExpired) {
            return redirect()->route('finance.budget.index')
                ->with('error', '編輯期限已過，無法進行編輯操作！');
        }
        $permissions = $this->getUserPermissions();
        if (!$permissions['is_root'] && !$permissions['can_review']) {
            $manageableDeptIds = $this->getManageableDepartmentIds();
            if (!in_array($department_id, $manageableDeptIds)) {
                return redirect()->route('finance.budget.index')
                    ->with('error', '您沒有該部門的編輯權限！');
            }
        }
        $year = $request->input('year');
        $department = T8Department::findOrFail($department_id);
        $budgets = DepartmentBudget::with('accountingSubject')
            ->where('t8_department_id', $department_id)
            ->where('year', $year)
            ->get();

        return view('pages.finance.budget.budget-edit', [
            'department' => $department,
            'year' => $year,
            'budgets' => $budgets,
            'openStart' => $this->openStart->toISOString(),
            'editDeadline' => $this->editDeadline->toISOString(),
            'isExpired' => $isExpired,
            'notYetOpen' => $notYetOpen,
            'timeRemaining' => $now->diffInSeconds($this->editDeadline),
            'timeUntilOpen' => $notYetOpen ? $now->diffInSeconds($this->openStart, false) : 0,
        ]);
    }

    public function updateBudget(Request $request): JsonResponse
    {
        $now = Carbon::now();
        if ($now->lt($this->openStart)) {
            return response()->json([
                'message' => '尚未開放編輯，請於開放時間後再試！',
                'error' => true
            ], 403);
        }
        if ($now->isAfter($this->editDeadline)) {
            return response()->json([
                'message' => '編輯期限已過，無法進行更新操作！',
                'error' => true
            ], 403);
        }

        $validated = $request->validate([
            'department_id' => 'required|string',
            'year' => 'required|integer',
            'items' => 'required|array',
        ]);

        $permissions = $this->getUserPermissions();
        if (!$permissions['is_root'] && !$permissions['can_review']) {
            $manageableDeptIds = $this->getManageableDepartmentIds();
            if (!in_array($validated['department_id'], $manageableDeptIds)) {
                return response()->json([
                    'message' => '您沒有該部門的編輯權限！',
                    'error' => true
                ], 403);
            }
        }

        foreach ($validated['items'] as $item) {
            $updateData = ['remark' => $item['remark'] ?? '', 'updated_by' => auth()->id()];

            for ($i = 1; $i <= 12; $i++) {
                $key = 'm' . str_pad($i, 2, '0', STR_PAD_LEFT);
                $updateData[$key] = $item[$key] ?? 0;
            }

            DepartmentBudget::where('id', $item['id'])->update($updateData);
        }

        return response()->json(['message' => '更新成功']);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['year']);
        $fileName = '部門預算_' . ($filters['year'] ?? date('Y')) . '.xlsx';
        return Excel::download(new DepartmentBudgetExport($filters), $fileName);
    }

    private function getUserPermissions(): array
    {
        if (!$this->user) return ['is_root' => false, 'can_review' => false];
        return $this->delegationService->getFeatureRoleFlags($this->user, 'budget');
    }

    private function getManageableDepartmentIds(): array
    {
        if (!$this->user) return [];
        return $this->delegationService->getManagedDepartmentIds($this->user, 'budget');
    }
}
