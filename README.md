# 🛠 Laravel Artisan `make:` 指令 Cheat Sheet

## 📁 基本開發

| 指令 | 說明 | 範例 |
|------|------|------|
| `make:model` | 建立 Model | `sail artisan make:model Post` |
| `make:controller` | 建立 Controller | `sail artisan make:controller PostController` |
| `make:migration` | 建立資料表 Migration | `sail artisan make:migration create_posts_table` |
| `make:seeder` | 建立 Seeder 類別 | `sail artisan make:seeder UsersTableSeeder` |
| `make:factory` | 建立測試資料 Factory | `sail artisan make:factory PostFactory` |
| `make:resource` | 建立 API Resource 類別 | `sail artisan make:resource PostResource` |

---

## 🧰 資料庫相關

| 指令 | 說明 | 範例 |
|------|------|------|
| `make:migration` | 建立資料遷移檔 | `sail artisan make:migration add_status_to_posts_table` |
| `make:seeder` | 建立資料填充 Seeder | `sail artisan make:seeder ProductSeeder` |
| `make:factory` | 建立假資料工廠 | `sail artisan make:factory UserFactory` |
| `make:cast` | 自訂欄位型別轉換 | `sail artisan make:cast JsonCast` |
| `make:observer` | 建立 Observer 類別 | `sail artisan make:observer PostObserver --model=Post` |

---

## 📋 請求處理 / 路由控制

| 指令 | 說明 | 範例 |
|------|------|------|
| `make:request` | 表單驗證類別 | `sail artisan make:request StorePostRequest` |
| `make:middleware` | 建立 Middleware | `sail artisan make:middleware CheckRole` |
| `make:policy` | 建立授權策略 | `sail artisan make:policy PostPolicy` |

---

## 🔔 事件系統 / 任務佇列

| 指令 | 說明 | 範例 |
|------|------|------|
| `make:event` | 建立事件 | `sail artisan make:event PostPublished` |
| `make:listener` | 建立事件監聽器 | `sail artisan make:listener SendPostNotification` |
| `make:job` | 建立 Queue 工作 | `sail artisan make:job ProcessPodcast` |
| `make:command` | 建立自訂 Artisan 指令 | `sail artisan make:command CleanupLogs` |

---

## 📬 通知系統 / 郵件

| 指令 | 說明 | 範例 |
|------|------|------|
| `make:notification` | 建立通知類別 | `sail artisan make:notification InvoicePaid` |
| `make:mail` | 建立郵件類別 | `sail artisan make:mail OrderShipped` |
| `make:mail --markdown=emails.order` | 使用 Markdown 模板 | `sail artisan make:mail OrderShipped --markdown=emails.order` |

---

## 🧪 測試

| 指令 | 說明 | 範例 |
|------|------|------|
| `make:test` | 建立測試 | `sail artisan make:test PostTest` |
| `make:test --unit` | 建立單元測試 | `sail artisan make:test PostHelperTest --unit` |

---

## 🧱 架構與擴充

| 指令 | 說明 | 範例 |
|------|------|------|
| `make:provider` | 建立 Service Provider | `sail artisan make:provider CustomServiceProvider` |
| `make:rule` | 自訂驗證規則 | `sail artisan make:rule ValidSlug` |
| `make:channel` | 廣播頻道 | `sail artisan make:channel OrderChannel` |

---

## 🚀 快速產生完整 CRUD 模組

```bash
sail artisan make:model Post -mcr
```



```bash
//建立migration
sail artisan make:migration rename_page_to_menu_structure
sail artisan migrate
sail artisan migrate:rollback

//建立 Controller
sail artisan make:controller UserController

//建立 Model
sail artisan make:model Post -mcr

//建立provider
sail artisan make:provider AuthServiceProvider

//建立command
sail artisan make:command SyncT8Data
```
