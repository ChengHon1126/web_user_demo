<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Models\ApprovalFlow;
use App\Models\ApprovalStep;
use App\Models\ApprovalStepRole;
use App\Models\ApprovalTransition;

class FlowDefinitionSyncService
{
    /**
     * 同步 flow_definition JSON 到 DB
     */
    public function sync(ApprovalFlow $flow): array
    {
        $definition = $flow->flow_definition;
        $nodes = $definition['nodes'] ?? [];
        $edges = $definition['edges'] ?? [];

        // 建立 node 索引
        $nodesById = [];
        foreach ($nodes as $n) {
            if (isset($n['id'])) {
                $nodesById[$n['id']] = $n;
            }
        }

        // BFS 排序節點
        $orderedNodeIds = $this->bfsOrder($nodesById, $edges);
        ddd($orderedNodeIds);

        $createdSteps = 0;
        $updatedSteps = 0;
        $createdTransitions = 0;

        DB::transaction(function () use ($flow, $nodesById, $orderedNodeIds, $edges, &$createdSteps, &$updatedSteps, &$createdTransitions) {

            $slugToStepId = [];

            // 1) 處理 nodes → approval_steps
            foreach ($orderedNodeIds as $idx => $nodeId) {
                $node = $nodesById[$nodeId];
                $data = $node['data'] ?? [];

                $stepNumber   = $idx + 1;
                $stepSlug     = $nodeId;
                $approvalType = $data['type'];


                /* if (!in_array($approvalType, ['start','end','single','parallel','or'])) {
                    $approvalType = 'single';
                } */

                $step = ApprovalStep::withTrashed()->firstOrNew([
                    'flow_id'     => $flow->id,
                    'flow_version'=> $flow->current_version,
                    'step_slug'   => $stepSlug,
                ]);

                if ($step->exists) {
                    if ($step->trashed()) $step->restore();
                    $step->step_number  = $stepNumber;
                    $step->step_name    = $data['label'];
                    $step->approval_type= $approvalType;
                    $step->sync_area    = $data['areaAuto'];
                    $step->send_api     = $data['sendApi'];
                    $step->api_method   = $data['apiMethod'];
                    $step->api_url      = $data['apiUrl'];
                    $step->api_params   = $data['apiParams'];
                    $step->api_comment  = $data['apiComment'];
                    $step->save();
                    $updatedSteps++;
                } else {
                    $step->step_number  = $stepNumber;
                    $step->step_name    = $data['label'];//label
                    $step->approval_type= $approvalType;//type
                    $step->sync_area    = $data['areaAuto'];
                    $step->send_api     = $data['sendApi'];
                    $step->api_method   = $data['apiMethod'];
                    $step->api_url      = $data['apiUrl'];
                    $step->api_params   = $data['apiParams'];
                    $step->api_comment  = $data['apiComment'];
                    $step->flow_id      = $flow->id;
                    $step->flow_version = $flow->current_version;
                    $step->save();
                    $createdSteps++;
                }

                $slugToStepId[$stepSlug] = $step->id;

                // 2) 同步角色 (node.data.roles 或其他)
                if (!empty($data['roleId'])) {
                    ApprovalStepRole::where('step_id', $step->id)->delete();

                    $roleIds = is_array($data['roleId']) ? $data['roleId'] : [$data['roleId']];
                    foreach ($roleIds as $rid) {
                        if (!$rid) continue;
                        ApprovalStepRole::create([
                            'step_id'   => $step->id,
                            'role_type' => 1, // 假設都是角色
                            'role_id'   => $rid->id,
                        ]);
                    }
                }
            }

            // 3) 處理 edges → approval_transitions
            /* foreach ($edges as $edge) {
                $fromId = $slugToStepId[$edge['source']] ?? null;
                $toId   = $slugToStepId[$edge['target']] ?? null;

                if (!$fromId || !$toId) continue;

                $conditionValue = $edge['data']['text'] ?? null;

                ApprovalTransition::create([
                    'flow_id'            => $flow->id,
                    'flow_version'       => $flow->current_version,
                    'from_step_id'       => $fromId,
                    'to_step_id'         => $toId,
                    'condition_source'   => $approvalType!='conditional'?null:'form',
                    'condition_field'    => $approvalType!='conditional'?null:'',
                    'condition_operator' => $approvalType!='conditional'?null:'',
                    'condition_value'    => $approvalType!='conditional'?null:'',
                    'condition_priority' => $approvalType!='conditional'?null:'',
                ]);

                $createdTransitions++;
            } */
        });

        return [
            'created_steps' => $createdSteps,
            'updated_steps' => $updatedSteps,
            'created_transitions' => $createdTransitions,
        ];
    }

    /**
     * BFS 排序節點
     */
    protected function bfsOrder(array $nodesById, array $edges): array
    {
        $adj = [];
        foreach ($edges as $e) {
            $src = $e['source'] ?? null;
            $dst = $e['target'] ?? null;
            if ($src && $dst) {
                $adj[$src][] = $dst;
            }
        }

        $startId = null;
        foreach ($nodesById as $id => $n) {
            $t = strtolower($n['data']['type'] ?? '');
            if ($t === 'start') { $startId = $id; break; }
        }
        if (!$startId && isset($nodesById['start'])) $startId = 'start';

        $seen = [];
        $order = [];

        if ($startId) {
            $queue = [$startId];
            $seen[$startId] = true;

            while ($queue) {
                $cur = array_shift($queue);
                $order[] = $cur;
                foreach ($adj[$cur] ?? [] as $next) {
                    if (!isset($seen[$next])) {
                        $seen[$next] = true;
                        $queue[] = $next;
                    }
                }
            }
        }

        foreach (array_keys($nodesById) as $id) {
            if (!isset($seen[$id])) $order[] = $id;
        }

        return $order;
    }
}
