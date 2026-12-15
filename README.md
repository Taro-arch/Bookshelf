# BookShelf 書籍レビューアプリ

## 1. プロジェクト概要

BookShelfは、書籍の登録・検索・レビュー投稿などができる書籍レビューアプリです。

ユーザーは書籍情報を登録・閲覧できるほか、書籍に対するレビューや評価、お気に入り登録を行うことができます。

また、ジャンル別の書籍表示やランキング機能により、目的の書籍を探すことができます。

### 主な機能

- ユーザー登録・ログイン・ログアウト
- 書籍の登録・一覧表示・詳細表示・編集・削除
- ジャンルの登録・一覧表示・編集・削除
- ジャンル別の書籍表示
- 書籍のお気に入り登録・解除
- 書籍レビューの投稿・編集・削除
- レビューへのいいね機能
- お気に入り書籍一覧
- 書籍ランキング
- パスワード再設定

## 2. ER図

本アプリケーションのデータベース設計を以下に示します。

![ER図](ER図.png)

## 3. 環境構築手順

### 1. リポジトリのクローン

```bash
git clone https://github.com/Taro-arch/Bookshelf.git
cd Bookshelf
```

### 2. Composerパッケージのインストール

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php82-composer:latest composer install
```

### 3. .envファイルの作成・設定

```bash
cp .env.example .env
```

.envファイルを開き、以下の内容に設定します。

```env
APP_NAME=BookShelf
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

※ DB_HOSTにはlocalhostや127.0.0.1ではなく、Dockerコンテナ名のmysqlを指定してください。

### 4. Laravel Sailの起動

```bash
./vendor/bin/sail up -d
```

※ M1/M2/M3 Mac（Apple Silicon）でMySQLコンテナの起動時にプラットフォーム関連のエラーが発生する場合は、compose.yamlのmysqlサービスに以下を追加してください。

```yaml
platform: "linux/amd64"
```

### 5. アプリケーションキーの生成

```bash
./vendor/bin/sail artisan key:generate
```

### 6. データベースのマイグレーション・初期データ投入

```bash
./vendor/bin/sail artisan migrate --seed
```

### 7. NPMパッケージのインストール

```bash
./vendor/bin/sail npm ci
```

### 8. Vite開発サーバーの起動

```bash
./vendor/bin/sail npm run dev
```

※ 開発中はVite開発サーバーを起動した状態にしてください。

### 9. phpMyAdmin

phpMyAdminはDocker Composeで設定済みです。

以下のURLからアクセスできます。

http://localhost:8080

## 4. 使用技術

| 分類              | 技術                  |
| ----------------- | --------------------- |
| 言語              | PHP 8.2               |
| フレームワーク    | Laravel 10.x          |
| 認証              | Laravel Fortify       |
| API認証           | Laravel Sanctum       |
| データベース      | MySQL 8.4             |
| 開発環境          | Docker / Laravel Sail |
| フロントエンド    | Blade                 |
| CSSフレームワーク | Tailwind CSS 3.4      |
| JavaScript        | Alpine.js 3.x         |
| ビルドツール      | Vite 5.x              |
| テスト            | PHPUnit 10.x          |

## 5. 作成者

高松太郎

## 6. Webルート一覧

### 書籍関連

| メソッド | URI                       | 処理                 |
| -------- | ------------------------- | -------------------- |
| GET      | `/`                       | 書籍一覧             |
| GET      | `/books/create`           | 書籍登録画面         |
| POST     | `/books`                  | 書籍登録             |
| GET      | `/books/{book}`           | 書籍詳細             |
| GET      | `/books/{book}/edit`      | 書籍編集画面         |
| PUT      | `/books/{book}`           | 書籍更新             |
| DELETE   | `/books/{book}`           | 書籍削除             |
| POST     | `/books/{book}/favorites` | お気に入り登録・解除 |
| GET      | `/favorites`              | お気に入り一覧       |
| GET      | `/ranking`                | 書籍ランキング       |

### ジャンル関連

| メソッド | URI                    | 処理               |
| -------- | ---------------------- | ------------------ |
| GET      | `/genres`              | ジャンル一覧       |
| GET      | `/genres/create`       | ジャンル登録画面   |
| POST     | `/genres`              | ジャンル登録       |
| GET      | `/genres/{genre}`      | ジャンル別書籍一覧 |
| GET      | `/genres/{genre}/edit` | ジャンル編集画面   |
| PUT      | `/genres/{genre}`      | ジャンル更新       |
| DELETE   | `/genres/{genre}`      | ジャンル削除       |

### レビュー関連

| メソッド | URI                      | 処理               |
| -------- | ------------------------ | ------------------ |
| POST     | `/books/{book}/reviews`  | レビュー投稿       |
| GET      | `/reviews/{review}/edit` | レビュー編集画面   |
| PUT      | `/reviews/{review}`      | レビュー更新       |
| DELETE   | `/reviews/{review}`      | レビュー削除       |
| POST     | `/reviews/{review}/like` | レビューへのいいね |

### 認証関連

| メソッド | URI                                         | 処理                           |
| -------- | ------------------------------------------- | ------------------------------ |
| GET      | `/register`                                 | ユーザー登録画面               |
| POST     | `/register`                                 | ユーザー登録                   |
| GET      | `/login`                                    | ログイン画面                   |
| POST     | `/login`                                    | ログイン処理                   |
| POST     | `/logout`                                   | ログアウト                     |
| GET      | `/forgot-password`                          | パスワード再設定申請画面       |
| POST     | `/forgot-password`                          | 再設定メール送信               |
| GET      | `/reset-password/{token}`                   | パスワード再設定画面           |
| POST     | `/reset-password`                           | パスワード更新                 |
| GET      | `/two-factor-challenge`                     | 二段階認証画面                 |
| POST     | `/two-factor-challenge`                     | 二段階認証処理                 |
| GET      | `/user/confirm-password`                    | パスワード確認画面             |
| POST     | `/user/confirm-password`                    | パスワード確認処理             |
| GET      | `/user/confirmed-password-status`           | パスワード確認状態             |
| POST     | `/user/confirmed-two-factor-authentication` | 二段階認証の確認               |
| PUT      | `/user/password`                            | パスワード変更                 |
| PUT      | `/user/profile-information`                 | プロフィール情報更新           |
| POST     | `/user/two-factor-authentication`           | 二段階認証有効化               |
| DELETE   | `/user/two-factor-authentication`           | 二段階認証無効化               |
| GET      | `/user/two-factor-qr-code`                  | 二段階認証QRコード取得         |
| GET      | `/user/two-factor-recovery-codes`           | リカバリーコード取得           |
| POST     | `/user/two-factor-recovery-codes`           | リカバリーコード再生成         |
| GET      | `/user/two-factor-secret-key`               | 二段階認証シークレットキー取得 |

## 7. APIエンドポイント一覧

### 書籍関連

| メソッド | URI                    | 処理               |
| -------- | ---------------------- | ------------------ |
| GET      | `/api/v1/books`        | 書籍一覧取得・検索 |
| GET      | `/api/v1/books/{book}` | 書籍詳細取得       |

## 8. 開発環境URL

| 項目       | URL                   |
| ---------- | --------------------- |
| BookShelf  | http://localhost      |
| phpMyAdmin | http://localhost:8080 |
