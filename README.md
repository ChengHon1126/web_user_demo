# web_user_demo

## 專案介紹

此為 Demo 展示系統，包含帳號管理、角色權限、選單管理等功能。

- 使用 `admin` 登入後可至 **行政管理 → 帳號管理** 建立用戶
- **超級管理員** 為系統最高權限，預設帳號為 `admin`
- 只有超級管理員可新增與編輯帳號
- 只有超級管理員可模擬其他員工帳號
- 新增員工後需先設定角色，否則權限為 0（看不到任何選單），預設密碼為 信箱前綴( '@' 之前 )
- 設定角色後，回到帳號管理頁面點擊該角色，即可設定該角色可看到的選單與可執行的動作

---

## 環境需求

- Docker
- Laravel Sail

---

## 首次安裝步驟

### 1. Clone 專案

```bash
git clone git@github.com:ChengHon1126/web_user_demo.git
cd web_user_demo
```

### 2. 安裝 Composer 套件

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php84-composer:latest \
    composer install --ignore-platform-reqs
```

### 3. 複製環境設定檔

```bash
cp .env.example .env
```

### 4. 啟動容器

```bash
sail up -d
```

### 5. 產生 APP KEY

```bash
sail artisan key:generate
```

### 6. 初始化 Demo 環境（建表 + 寫入基本資料）

```bash
sail artisan app:demo-setup
```

此指令會自動執行：

- 資料庫 migration
- 同步選單、部門、職位、角色、權限
- 建立預設管理員帳號

---

## 預設帳號

| 帳號  | 密碼 |
| ----- | ---- |
| admin | 123  |

---

## 常用指令

```bash
# 啟動
sail up -d

# 停止
sail down

# 重新初始化資料庫
sail artisan app:demo-setup
```

---

## Web Route

```text
GET  admin/users                    -> 帳號管理列表
GET  admin/users/create/0           -> 新增帳號頁面
POST admin/users/create/0           -> 新增帳號

GET  admin/users/{id}/edit          -> 編輯帳號頁面
POST admin/users/{id}/edit          -> 更新帳號

GET  admin/roles/{id}/permissions   -> 角色權限設定頁面
POST admin/roles/{id}/permissions   -> 更新角色權限
```
