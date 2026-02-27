<?php
return [
    // 特定功能的代理判斷規則
    'features' => [
        'budget' => [
            // 這些 menu_sub id 代表擁有該功能範圍的代理時視為取得原使用者部門管理權
            'menu_sub_ids' => [11004],
            // 這些 permission name 代表預算相關權限
            'permissions' => [
                'menu.11004.view',
                'menu.11004.edit',
            ],
            // 角色對應：可視情況擴充其它功能使用不同角色集合
            'role_map' => [
                'root_roles' => ['超級管理員'],
                'review_roles' => ['預算審核員'],
            ],
        ],
         'collection' => [
             'menu_sub_ids' => [13006],
             'permissions' => ['menu.13006.view'],
             'role_map' => [
                'root_roles' => ['超級管理員'],
                'review_roles' => ['稽核室-協理','催收統計表審核員'],
                'role_patterns' => ['/^會計/'],
             ],
         ],
    ],
];

