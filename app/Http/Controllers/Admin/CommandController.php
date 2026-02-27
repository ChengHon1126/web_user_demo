<?php
/*
    指令管理
    @author Zeke
    @date 2025-07-20
*/
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class CommandController extends Controller implements HasMiddleware{

    //權限
    public static function middleware(): array
    {
        return [
            new Middleware('permission:menu.1005.view',    only: ['index', 'data']),
            new Middleware('permission:menu.1005.create',  only: ['create', 'store']),
            new Middleware('permission:menu.1005.edit',    only: ['edit', 'update']),
            new Middleware('permission:menu.1005.delete',  only: ['destroy']),
        ];
    }

    //列表
    public function index()
    {
        $commands = $this->getCustomCommands();
        return view('pages.admin.command.command-index', compact('commands'));
    }

    public function execute(Request $request)
    {
        $command = $request->input('command');
        
        try {
            // 創建輸出緩衝區
            $output = new BufferedOutput();
            
            // 執行命令
            $exitCode = Artisan::call($command, [], $output);
            
            $result = [
                'success' => $exitCode === 0,
                'output' => $output->fetch(),
                'command' => $command,
                'exit_code' => $exitCode
            ];
            
            return response()->json($result);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'output' => $e->getMessage(),
                'command' => $command,
                'exit_code' => 1
            ]);
        }
    }

    private function getCustomCommands()
    {
        $commands = [];
        
        // 取得所有自定義命令
        $commandFiles = File::glob(app_path('Console/Commands/*.php'));
        
        foreach ($commandFiles as $file) {
            $className = 'App\\Console\\Commands\\' . basename($file, '.php');
            
            if (class_exists($className)) {
                try {
                    $instance = new $className();
                    $signature = $instance->signature ?? '';
                    $description = $instance->description ?? '';
                    
                    if ($signature) {
                        // 解析簽名，移除參數部分
                        $commandName = explode(' ', $signature)[0];
                        
                        $commands[] = [
                            'name' => $commandName,
                            'signature' => $signature,
                            'description' => $description,
                            'class' => $className,
                            'category' => $this->getCommandCategory($commandName)
                        ];
                    }
                } catch (\Exception $e) {
                    // 跳過有問題的命令
                }
            }
        }
        
        // 按分類排序
        usort($commands, function($a, $b) {
            return strcmp($a['category'] . $a['name'], $b['category'] . $b['name']);
        });
        
        return $commands;
    }
    
    private function getCommandCategory($commandName)
    {
        if (str_starts_with($commandName, 'permission:')) {
            return '權限管理';
        } elseif (str_starts_with($commandName, 'app:sync')) {
            return '資料同步';
        } elseif (str_starts_with($commandName, 'make:')) {
            return '代碼生成';
        } else {
            return '其他';
        }
    }
}