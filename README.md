# web_user_demo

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

這個指令會自動執行：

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
