<?php

namespace App\Services;

class TreeNode
{
    public $dept_id;          // 改用 dept_id
    public $dept_name;        // 改用 dept_name
    public $parent_dept_id;   // 改用 parent_dept_id
    public $leader_id;        // 改用 leader_id
    public $children = [];
    public $level = 0;

    public function __construct($dept_id, $dept_name, $parent_dept_id = null, $leader_id = null)
    {
        $this->dept_id = $dept_id;
        $this->dept_name = $dept_name;
        $this->parent_dept_id = $parent_dept_id;
        $this->leader_id = $leader_id;
    }

    /**
     * 新增子節點
     */
    public function addChild(TreeNode $child)
    {
        $child->level = $this->level + 1;
        $this->children[] = $child;
    }

    /**
     * 取得所有子節點的部門ID（包含自己）
     */
    public function getAllDepartmentIds()
    {
        $ids = [$this->dept_id];

        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->getAllDepartmentIds());
        }

        return $ids;
    }

    /**
     * 尋找特定部門ID的節點
     */
    public function findNode($dept_id)
    {
        if ($this->dept_id === $dept_id) {
            return $this;
        }

        foreach ($this->children as $child) {
            $result = $child->findNode($dept_id);
            if ($result) {
                return $result;
            }
        }

        return null;
    }

    /**
     * 轉換為陣列
     */
    public function toArray()
    {
        return [
            'dept_id' => $this->dept_id,
            'dept_name' => $this->dept_name,
            'parent_dept_id' => $this->parent_dept_id,
            'leader_id' => $this->leader_id,
            'level' => $this->level,
            'children' => array_map(function ($child) {
                return $child->toArray();
            }, $this->children)
        ];
    }
}
