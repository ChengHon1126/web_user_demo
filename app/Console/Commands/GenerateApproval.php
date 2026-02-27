<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GenerateApproval extends Command
{
    //app\Http\Controllers\Approval\ExampleFormController.php
    //app\Models\ExampleForm.php
    //app\Models\ExampleFormDetail.php
    //resources\js\approval\example_form.js
    //resources\views\pages\approval\example_form
    //database\migrations\2025_12_12_102715_create_outsourcing_contract.php

    //sail artisan app:generate-approval NewName --no-detail --no-migration
    protected $signature = 'app:generate-approval 
                            {name : 簽核功能名稱 (例如: NewName)}
                            {--source= : 來源範本名稱 (預設: ExampleForm)}
                            {--no-detail : 不產生 Detail Model}
                            {--no-migration : 不產生 Migration}';
    protected $description = '複製現有簽核系統檔案並重新命名產生新功能';
    protected $modelName;
    protected $sourceName;
    protected $snakeName;
    protected $sourceSnakeName;
    protected $hasDetail;
    protected $hasMigration;

    // 檔案映射表
    /* protected array $fileMap = [
        'controller' => 'app/Http/Controllers/Approval/{Name}Controller.php',
        'model' => 'app/Models/{Name}.php',
        'detail_model' => 'app/Models/{Name}Detail.php',
        'js' => 'resources/js/approval/{snake_name}.js',
        'view_dir' => 'resources/views/pages/approval/{snake_name}',
        'migration' => 'database/migrations/{timestamp}_create_{snake_name}_table.php',
    ]; */

    public function handle()
    {
        $this->modelName = $this->argument('name');
        $this->sourceName = $this->option('source') ?? 'ExampleForm';
        $this->hasDetail = !$this->option('no-detail');
        $this->hasMigration = !$this->option('no-migration');
        $this->snakeName = $this->convertToSnakeCase($this->modelName);
        $this->sourceSnakeName = $this->convertToSnakeCase($this->sourceName);
        //$this->snakeName = Str::snake($this->modelName);
        //$this->sourceSnakeName = Str::snake($this->sourceName);

        $this->info("📋 開始從 {$this->sourceName} 複製檔案產生 {$this->modelName}...");
        if (!$this->hasDetail) {
            $this->warn("⚠️  將跳過 Detail Model 產生");
        }
        $this->newLine();

        // 檢查來源檔案是否存在
        if (!$this->checkSourceFiles()) {
            $this->error('❌ 來源檔案不完整,無法繼續');
            return 1;
        }

        // 開始複製並替換
        $this->copyController();
        $this->copyModel();
        
        if ($this->hasDetail) {
            $this->copyDetailModel();
        }
        
        $this->copyJavaScript();
        $this->copyViews();
        if ($this->hasMigration) {
            $this->genMigration();
        }

        $this->newLine();
        $this->info('✅ 所有檔案產生完成!');
        $this->showNextSteps();

        return 0;
    }

    /**
     * 智能轉換為 snake_case (處理連續大寫字母)
     * ITRequest -> it_request
     * NewName -> new_name
     */
    protected function convertToSnakeCase(string $value): string
    {
        // 處理連續大寫字母 (IT, QC, HR 等縮寫)
        // ITRequest -> It_Request -> it_request
        $value = preg_replace('/([A-Z]+)([A-Z][a-z])/', '$1_$2', $value);
        
        // 處理一般駝峰 (NewName -> new_name)
        $value = preg_replace('/([a-z\d])([A-Z])/', '$1_$2', $value);
        
        return strtolower($value);
    }

    //檢查來源檔案是否存在
    protected function checkSourceFiles(): bool
    {
        $sourceFiles = [
            base_path("app/Http/Controllers/Approval/{$this->sourceName}Controller.php"),
            base_path("app/Models/{$this->sourceName}.php"),
            base_path("resources/js/approval/{$this->sourceSnakeName}.js"),
            base_path("resources/views/pages/approval/{$this->sourceSnakeName}"),
        ];
        
        // 只在需要 Detail 時檢查
        if ($this->hasDetail) {
            $sourceFiles[] = base_path("app/Models/{$this->sourceName}Detail.php");
        }

        $allExist = true;
        foreach ($sourceFiles as $file) {
            if (!File::exists($file)) {
                $this->warn("⚠️  來源檔案不存在: {$file}");
                $allExist = false;
            }
        }

        return $allExist;
    }

    /**
     * 複製 Controller
     */
    protected function copyController()
    {
        $sourcePath = base_path("app/Http/Controllers/Approval/{$this->sourceName}Controller.php");
        $targetPath = base_path("app/Http/Controllers/Approval/{$this->modelName}Controller.php");

        if ($this->shouldSkipFile($targetPath)) {
            return;
        }

        $content = File::get($sourcePath);
        
        // 替換內容
        $replacements = [
            $this->sourceName => $this->modelName,
            $this->sourceSnakeName => $this->snakeName,
            "'{$this->sourceSnakeName}'" => "'{$this->snakeName}'",
            "\"{$this->sourceSnakeName}\"" => "\"{$this->snakeName}\"",
            "/{$this->sourceSnakeName}/" => "/{$this->snakeName}/",
        ];

        $content = str_replace(array_keys($replacements), array_values($replacements), $content);

        // 如果不需要 Detail,移除相關代碼
        if (!$this->hasDetail) {
            $content = $this->removeDetailReferences($content);
        }

        File::put($targetPath, $content);
        $this->info("✅ Controller: {$targetPath}");
    }

    /**
     * 複製主 Model
     */
    protected function copyModel()
    {
        $sourcePath = base_path("app/Models/{$this->sourceName}.php");
        $targetPath = base_path("app/Models/{$this->modelName}.php");

        if ($this->shouldSkipFile($targetPath)) {
            return;
        }

        $content = File::get($sourcePath);
        
        // 替換內容
        $replacements = [
            "class {$this->sourceName}" => "class {$this->modelName}",
            $this->sourceSnakeName => $this->snakeName,
            "'{$this->sourceSnakeName}'" => "'{$this->snakeName}'",
            "{$this->sourceName}Detail" => "{$this->modelName}Detail",
        ];

        $content = str_replace(array_keys($replacements), array_values($replacements), $content);

        // 如果不需要 Detail,移除 details() 關聯
        if (!$this->hasDetail) {
            $content = $this->removeDetailRelationship($content);
        }

        File::put($targetPath, $content);
        $this->info("✅ Model: {$targetPath}");
    }

    /**
     * 複製明細 Model
     */
    protected function copyDetailModel()
    {
        $sourcePath = base_path("app/Models/{$this->sourceName}Detail.php");
        
        // 檢查來源是否存在 Detail Model
        if (!File::exists($sourcePath)) {
            $this->warn("⚠️  來源沒有 Detail Model,跳過");
            return;
        }

        $targetPath = base_path("app/Models/{$this->modelName}Detail.php");

        if ($this->shouldSkipFile($targetPath)) {
            return;
        }

        $content = File::get($sourcePath);
        
        // 替換內容
        $replacements = [
            "class {$this->sourceName}Detail" => "class {$this->modelName}Detail",
            $this->sourceName => $this->modelName,
            "{$this->sourceSnakeName}_details" => "{$this->snakeName}_details",
            "{$this->sourceSnakeName}_id" => "{$this->snakeName}_id",
        ];

        $content = str_replace(array_keys($replacements), array_values($replacements), $content);

        File::put($targetPath, $content);
        $this->info("✅ Detail Model: {$targetPath}");
    }

    /**
     * 複製 JavaScript
     */
    protected function copyJavaScript()
    {
        $sourcePath = base_path("resources/js/approval/{$this->sourceSnakeName}.js");
        $targetPath = base_path("resources/js/approval/{$this->snakeName}.js");

        if ($this->shouldSkipFile($targetPath)) {
            return;
        }

        $content = File::get($sourcePath);
        
        // 替換內容
        $replacements = [
            $this->sourceName => $this->modelName,
            $this->sourceSnakeName => $this->snakeName,
            "/{$this->sourceSnakeName}/" => "/{$this->snakeName}/",
            "'{$this->sourceSnakeName}'" => "'{$this->snakeName}'",
            "\"{$this->sourceSnakeName}\"" => "\"{$this->snakeName}\"",
            "`{$this->sourceSnakeName}`" => "`{$this->snakeName}`",
        ];

        $content = str_replace(array_keys($replacements), array_values($replacements), $content);

        File::put($targetPath, $content);
        $this->info("✅ JavaScript: {$targetPath}");
    }

    /**
     * 複製 Views 目錄
     */
    protected function copyViews()
    {
        $sourceDir = base_path("resources/views/pages/approval/{$this->sourceSnakeName}");
        $targetDir = base_path("resources/views/pages/approval/{$this->snakeName}");

        if (File::isDirectory($targetDir)) {
            if (!$this->confirm("View 目錄已存在,是否覆蓋?", false)) {
                $this->warn('⏭️  跳過 Views 複製');
                return;
            }
            File::deleteDirectory($targetDir);
        }

        File::copyDirectory($sourceDir, $targetDir);

        // 替換所有 blade 檔案內容
        $bladeFiles = File::allFiles($targetDir);
        foreach ($bladeFiles as $file) {
            if ($file->getExtension() === 'php') {
                $content = File::get($file->getPathname());
                
                $replacements = [
                    $this->sourceName => $this->modelName,
                    $this->sourceSnakeName => $this->snakeName,
                    "/{$this->sourceSnakeName}/" => "/{$this->snakeName}/",
                    "'{$this->sourceSnakeName}'" => "'{$this->snakeName}'",
                    "\"{$this->sourceSnakeName}\"" => "\"{$this->snakeName}\"",
                ];

                $content = str_replace(array_keys($replacements), array_values($replacements), $content);
                File::put($file->getPathname(), $content);
            }
        }

        $this->info("✅ Views: {$targetDir}");
    }

    protected function genMigration()
    {
        // 1. 使用 Artisan 指令產生空白 migration
        $migrationName = "create_{$this->snakeName}_table";
        
        $this->info("📝 產生 Migration: {$migrationName}");
        Artisan::call('make:migration', ['name' => $migrationName]);
        
        // 2. 找到剛產生的 migration 檔案
        $migrationFiles = File::glob(base_path("database/migrations/*_{$migrationName}.php"));
        
        if (empty($migrationFiles)) {
            $this->error("❌ 無法找到產生的 migration 檔案");
            return;
        }
        
        $targetPath = end($migrationFiles);
        
        // 3. 準備標準範本內容
        $mainTable = $this->snakeName;
        $detailTable = "{$this->snakeName}_details";
        $modelName = $this->modelName;
        
        // 4. 建立帶有標準欄位的 migration 內容
        $migrationContent = $this->hasDetail 
            ? $this->getMigrationTemplateWithDetail($mainTable, $detailTable, $modelName)
            : $this->getMigrationTemplate($mainTable, $modelName);
        
        // 5. 寫入檔案
        File::put($targetPath, $migrationContent);
        
        $this->info("✅ Migration 已產生並套用標準範本: {$targetPath}");
        $this->warn("⚠️  請檢查並調整 Migration 欄位");
    }


    /**
     * 取得標準 Migration 範本 (無 Detail)
     */
    protected function getMigrationTemplate(string $tableName, string $modelName): string
    {
        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {        
        Schema::create('{$tableName}', function (Blueprint \$table) {
            \$table->id();
            \$table->string('contract_no', 20)->comment('合約號')->index();
            
            \$table->char('area_no', 1)->comment('作番分區')->index();
            \$table->foreignId('created_by')->constrained('users')->comment('申請人');
            \$table->timestamp('created_at')->comment('填寫時間');
            \$table->string('dept_id', 10)->comment('申請部門')->nullable();
            \$table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            \$table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            \$table->softDeletes();
            
            \$table->foreign('approval_status')->references('id')->on('approval_status');
            \$table->foreign('approval_requests_id')->references('id')->on('approval_requests');
        });
        
        DB::statement("ALTER TABLE {$tableName} COMMENT = '{$modelName}';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('{$tableName}');
    }
};
PHP;
    }

    /**
     * 取得標準 Migration 範本 (含 Detail)
     */
    protected function getMigrationTemplateWithDetail(string $mainTable, string $detailTable, string $modelName): string
    {
        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {        
        // 主表
        Schema::create('{$mainTable}', function (Blueprint \$table) {
            \$table->id();
            \$table->string('contract_no', 20)->comment('合約號')->index();
            
            \$table->char('area_no', 1)->comment('作番分區')->index();
            \$table->foreignId('created_by')->constrained('users')->comment('申請人');
            \$table->timestamp('created_at')->comment('填寫時間');
            \$table->string('dept_id', 10)->comment('申請部門')->nullable();
            \$table->unsignedTinyInteger('approval_status')->default(0)->comment('流程狀態');
            \$table->unsignedBigInteger('approval_requests_id')->nullable()->comment('申請流程ID');
            \$table->softDeletes();
            
            \$table->foreign('approval_status')->references('id')->on('approval_status');
            \$table->foreign('approval_requests_id')->references('id')->on('approval_requests');
        });
        DB::statement("ALTER TABLE {$mainTable} COMMENT = '{$modelName}';");

        // 明細表
        Schema::create('{$detailTable}', function (Blueprint \$table) {
            \$table->id();
            \$table->foreignId('parent_id')->constrained('{$mainTable}', 'id')->comment('主表ID');
            \$table->unsignedBigInteger('wip_id')->comment('大日程ID')->index();
            \$table->string('facility_no', 15)->comment('作番號');
        });
        DB::statement("ALTER TABLE {$detailTable} COMMENT = '{$modelName}明細';");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('{$detailTable}');
        Schema::dropIfExists('{$mainTable}');
    }
};
PHP;
    }

    /**
     * 複製 Migration
     */
    protected function copyMigration()
    {
        // 找出最新的來源 migration
        $migrationFiles = File::glob(base_path("database\migrations\2025_12_12_102715_create_outsourcing_contract.php"));
        
        if (empty($migrationFiles)) {
            $this->warn("⚠️  找不到來源 migration: *_create_{$this->sourceSnakeName}_table.php");
            return;
        }

        $sourcePath = end($migrationFiles);
        $timestamp = date('Y_m_d_His');
        $targetPath = base_path("database/migrations/{$timestamp}_create_{$this->snakeName}_table.php");

        $content = File::get($sourcePath);
        
        // 替換內容
        $replacements = [
            $this->sourceSnakeName => $this->snakeName,
            "'{$this->sourceSnakeName}'" => "'{$this->snakeName}'",
            "{$this->sourceSnakeName}_details" => "{$this->snakeName}_details",
        ];

        $content = str_replace(array_keys($replacements), array_values($replacements), $content);

        File::put($targetPath, $content);
        $this->info("✅ Migration: {$targetPath}");
    }

    /**
     * 從 Controller 移除 Detail 相關代碼
     */
    protected function removeDetailReferences(string $content): string
    {
        // 移除 Detail Model 的 use 語句
        $content = preg_replace('/use App\\\\Models\\\\.*?Detail;\n/', '', $content);
        
        // 移除 with(['details']) 類的 eager loading
        $content = preg_replace("/->with\(\[.*?'details'.*?\]\)/", '', $content);
        
        return $content;
    }    

    /**
     * 從 Model 移除 details() 關聯方法
     */
    protected function removeDetailRelationship(string $content): string
    {
        // 移除整個 details() 方法
        $content = preg_replace(
            '/\/\*\*[\s\S]*?\*\/\s*public function details\(\)[\s\S]*?\{[\s\S]*?\}\s*\n/',
            '',
            $content
        );
        
        return $content;
    }

    /**
     * 從 Migration 移除 Detail 表建立
     */
    protected function removeDetailTableCreation(string $content): string
    {
        // 移除 details 表的 Schema::create
        $content = preg_replace(
            '/\/\/ 明細表[\s\S]*?Schema::connection[\s\S]*?create\(.*?_details.*?\{[\s\S]*?\}\);/m',
            '',
            $content
        );
        
        // 移除 details 表的 drop
        $content = preg_replace(
            '/Schema::connection[\s\S]*?dropIfExists\(.*?_details.*?\);/m',
            '',
            $content
        );
        
        return $content;
    }

    /**
     * 檢查是否應跳過檔案
     */
    protected function shouldSkipFile(string $path): bool
    {
        if (File::exists($path)) {
            if (!$this->confirm("檔案已存在,是否覆蓋?\n{$path}", false)) {
                $this->warn('⏭️  跳過此檔案');
                return true;
            }
        }
        return false;
    }

    /**
     * 顯示後續步驟
     */
    protected function showNextSteps()
    {
        $this->newLine();
        $this->line('📋 <fg=yellow>後續步驟:</>');
        $this->line('');
        $this->line("1. 檢查並修改 Migration 欄位:");
        $this->line("   <fg=cyan>database/migrations/*_create_{$this->snakeName}_table.php</>");
        $this->line('');
        $this->line("2. 執行 Migration:");
        $this->line("   <fg=cyan>sail artisan migrate</>");
        $this->line('');
        $this->line("3. 在 routes/web.php 新增路由:");
        $this->line("   <fg=cyan>Route::resource('approval/{$this->snakeName}', {$this->name}Controller::class);</>");
        $this->line('');
        $this->line("4. 新增權限:");
        $this->line("   <fg=cyan>{$this->snakeName}.view</>");
        $this->line("   <fg=cyan>{$this->snakeName}.create</>");
        $this->line("   <fg=cyan>{$this->snakeName}.edit</>");
        $this->line("   <fg=cyan>{$this->snakeName}.delete</>");
        $this->line('');
        $this->line("5. 建立對應的 ApprovalFlow");
        $this->line('');
        $this->line("6. 檢查並調整:");
        $this->line("   - Controller 商業邏輯");
        $this->line("   - Model 關聯與驗證");
        $this->line("   - View 顯示欄位");
        $this->line("   - JavaScript 表格欄位");
        
        if (!$this->hasDetail) {
            $this->newLine();
            $this->line("⚠️  <fg=yellow>提醒: 已跳過 Detail Model,請手動移除相關 Detail 代碼</>");
        }
    }
}
