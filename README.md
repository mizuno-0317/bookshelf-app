# BookShelf（書籍レビューアプリ）

## 1. アプリケーション概要

BookShelfは、書籍の登録・検索・レビュー投稿などを行う書籍レビューアプリケーションです。

読んだ本の記録や読書計画の管理、読書状況のレポート確認など、読書をサポートする機能を提供します。

## 2. 使用技術

| 分類 | 技術 |
|---|---|
| バックエンド | PHP 8.5 / Laravel 10.50.3 |
| 認証 | Laravel Fortify / Laravel Sanctum |
| データベース | MySQL 8.4 |
| フロントエンド | JavaScript / Alpine.js 3 |
| CSS | Tailwind CSS 3 |
| ビルドツール | Vite 5 |
| 開発環境 | Docker / Laravel Sail |
| テスト | PHPUnit |
| コード整形 | Laravel Pint |
| 外部API | Google Books API |

## 3. 主な機能

### ユーザー機能
- ユーザー登録・ログイン・ログアウト

### 書籍管理機能
- 書籍の登録・一覧表示・詳細表示・編集・削除
- ISBNによる書籍検索（Google Books API）
- キーワード検索・ジャンル検索
- 書籍のジャンル別管理

### レビュー機能
- 書籍へのレビュー投稿・編集
- 星評価
- レビューへのいいね
- お気に入り登録
- 書籍ランキング

### 読書計画・通知機能
- 読書計画の作成・編集・削除
- 読書完了の管理
- 読書計画に関するリマインダー通知
- 通知一覧・既読管理

### レポート機能
- 読書状況の集計
- 評価分布の表示
- 高評価書籍の表示
- ジャンル別評価の表示

### API機能
- 書籍情報の取得・登録・更新・削除
- APIログイン・ログアウト
- Laravel Sanctumによる認証

## 4. 環境構築手順

### 前提条件
- Git
- Docker Desktop
- Docker Compose

### ① リポジトリをクローン

```bash
git clone https://github.com/mizuno-0317/bookshelf-app.git
cd bookshelf-app
```

### ② 環境設定ファイルを作成

```bash
cp .env.example .env
```

### ③ Composerパッケージをインストール

初回はvendorディレクトリが存在しないため、Dockerを利用してComposerを実行します。

```bash
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -v "$(pwd):/app" \
  -w /app \
  composer:2 \
  install
```

### ④ Dockerコンテナを起動

```bash
./vendor/bin/sail up -d
```

### ⑤ アプリケーションキーを生成

```bash
./vendor/bin/sail artisan key:generate
```

### ⑥ データベースを構築

```bash
./vendor/bin/sail artisan migrate
```

### ⑦ フロントエンドのパッケージをインストール

```bash
./vendor/bin/sail npm install
```

### ⑧ フロントエンドをビルド

```bash
./vendor/bin/sail npm run build
```

### ⑨ アプリケーションにアクセス

ブラウザで以下のURLにアクセスします。

- アプリケーション：http://localhost
- phpMyAdmin：http://localhost:8080

## 5. Google Books APIの設定

ISBN検索機能を利用するには、Google Books APIのAPIキーが必要です。

1. Google Cloud Consoleにアクセスします。
2. プロジェクトを作成します。
3. Google Books APIを有効にします。
4. APIキーを取得します。
5. `.env` の `GOOGLE_BOOKS_API_KEY` に取得したキーを設定します。

```env
GOOGLE_BOOKS_API_KEY=取得したAPIキー
```

APIキーは公開せず、GitHubなどにアップロードしないでください。

## 6. テスト実行方法

以下のコマンドでテスト全体を実行できます。

```bash
./vendor/bin/sail artisan test
```

## 7. アプリケーションの停止

Dockerコンテナを停止する場合は、以下のコマンドを実行します。

```bash
./vendor/bin/sail down
```