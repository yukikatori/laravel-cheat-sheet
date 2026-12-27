# Laravel 12の環境構築手順（Sail・MySQL・Blade・Tailwind CSS）

既存教材の手順を基に、バージョンの確認、Sailの起動順序、既存データの扱いを整理した手順書。
新規作成と、Gitから取得したプロジェクトの再現を分けて記載する。

作成日：2026年12月26日。

## 前提とバージョンの選び方

- Docker DesktopなどでDockerとDocker Composeを利用できること。WSLの場合は対象ディストリビューションとの連携を有効にする。
- 以下はLinux・WSL・macOSのシェル向け。WSLではLinux側の作業ディレクトリを使う。
- 課題・チームの指定がある場合は先に確認する。今回はLaravelの更新が認められたため、12系を採用する。
- Fortifyなど、使うパッケージの依存条件・セキュリティ情報も最初に確認する。

| 項目 | 新規作成例の選択 |
| --- | --- |
| Laravel | 12系を明示指定 |
| PHP | 初期導入用DockerとSailを8.4に統一 |
| MySQL | 8.4系の例。生成されたCompose設定を確認して決める |
| 画面 | Blade・Vite |
| Tailwind CSS | 教材のアセットに合わせて3系を採用 |
| Alpine.js | 提供アセットが使用する場合に追加 |
| 認証 | 後からFortifyを導入 |

この8.4は新規作成例の選択。現在のお問い合わせプロジェクトではLaravel 12.78.0・SailのPHP 8.5でモデルテストを確認済みであり、8.4へ変更する指示ではない。

`laravelsail/php84-composer`は初期導入を行う一時コンテナ。アプリを動かすPHPは別途Sailの`compose.yaml`で指定する。片方を変更しても、もう片方は自動で変わらない。

`latest`や`^12.0`だけで将来も同じ依存関係になるわけではない。導入後は`composer.lock`・`package-lock.json`をGitで管理し、厳密な再現が必要ならDockerイメージのタグ・digestも記録する。

## A. 新しいプロジェクトを作成する

### 1. Laravel 12のプロジェクトを作成

プロジェクトを置く親ディレクトリで実行する。`contact-form-app`は例なので、作りたいディレクトリ名に変更する。

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php84-composer:latest \
    composer create-project laravel/laravel:"^12.0" contact-form-app

cd contact-form-app
```

既存ファイルのあるディレクトリへ無理に作成しない。ガイド類を先に配置済みなら、一時ディレクトリに生成して重複を確認しながら取り込む。

Laravel 10から更新した既存アプリに、この`create-project`を再実行する必要はない。

### 2. Sailの導入状況を確認して設定を生成

Laravelの雛形にSailが含まれているか確認する。

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php84-composer:latest \
    composer show laravel/sail
```

未導入の場合だけ、同じDockerコマンドの最後を次に置き換えて実行する。

```text
composer require laravel/sail --dev
```

Sail導入後、初回の設定生成を行う。メールの再設定リンクもローカルで確認できるよう、この例ではMySQLとMailpitを選ぶ。

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php84-composer:latest \
    php artisan sail:install --with=mysql,mailpit --php=8.4
```

インストール済みのSailで`--php`が使えない場合は、`php artisan sail:install --help`を同じ一時コンテナで確認し、生成後のComposeでPHPを指定する。

すでに`compose.yaml`があるプロジェクトでは、既存設定を保つために`sail:install`を繰り返さない。

### 3. Composeと.envを確認

`compose.yaml`の`laravel.test`について、次の値になっているか確認する。抜粋なので、ほかの設定は残す。

```yaml
build:
    context: ./vendor/laravel/sail/runtimes/8.4
image: sail-8.4/app
```

`mysql`サービスのイメージは、この手順の例では`mysql:8.4`。既存データのあるDBのイメージ変更は、初期構築とは別の移行作業として扱う。

`.env`は生成済みの内容を確認する。存在しない場合だけ、`.env.example`をコピーする。

```bash
if [ ! -f .env ]; then
    cp .env.example .env
fi
```

以下はローカル開発用の例。実際のComposeの環境変数と一致させる。

```dotenv
APP_URL=http://localhost
APP_PORT=80

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS=hello@example.com
MAIL_FROM_NAME="${APP_NAME}"
```

`DB_HOST=mysql`はComposeのサービス名。アプリとMySQLが別コンテナなので、ここを`localhost`にしない。ホストPCからDBへ接続する場合のホスト・ポートとは区別する。

ポートが他のプロジェクトと競合する場合は、このプロジェクトの公開ポートを変更する。例：`APP_PORT=8000`なら`APP_URL=http://localhost:8000`へ合わせる。DBのホスト公開ポートを変えても、コンテナ間の`DB_PORT`は通常3306のまま。

Apple Siliconで`no matching manifest`が出た場合は、対象のイメージ・タグがARM64対応か確認する。対応イメージを選ぶ方法と、必要なサービスだけ`platform: linux/amd64`でエミュレーションする方法を検討する。全Macに無条件で指定する設定ではない。

### 4. phpMyAdminを必要に応じて追加

`compose.yaml`の`services:`配下へ、`mysql`と同じ階層で追加する。

```yaml
phpmyadmin:
    image: phpmyadmin:5
    ports:
        - '127.0.0.1:${FORWARD_PHPMYADMIN_PORT:-8080}:80'
    environment:
        PMA_HOST: mysql
        PMA_USER: '${DB_USERNAME}'
        PMA_PASSWORD: '${DB_PASSWORD}'
    networks:
        - sail
    depends_on:
        - mysql
```

ローカルの`http://localhost:8080`から確認する。ポート競合時は`FORWARD_PHPMYADMIN_PORT`を変更する。認証情報は`.env`で管理し、Gitへ追加しない。

### 5. Sailを起動

```bash
./vendor/bin/sail up -d
./vendor/bin/sail ps
```

ここからPHP・Composer・Artisan・npmはSail経由で実行する。初回ビルドやMySQLの準備が終わってから進める。

`sail`の省略形を使いたい場合は、使用中のシェル設定へ次を一度だけ追加する。bashなら`~/.bashrc`、zshなら`~/.zshrc`。

```bash
alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'
```

設定を読み込み直すか、新しいターミナルを開く。この文書ではエイリアスに依存しない`./vendor/bin/sail`で記載する。

### 6. PHP・Laravel・APP_KEYを確認

```bash
./vendor/bin/sail php -v
./vendor/bin/sail artisan --version
./vendor/bin/sail composer validate
./vendor/bin/sail composer check-platform-reqs
./vendor/bin/sail composer audit
```

`.env`の`APP_KEY`が未設定の場合だけ、次を実行する。`create-project`の処理で生成済みの場合もある。

```bash
./vendor/bin/sail artisan key:generate
```

既存APP_KEYは再生成しない。既存キーの変更は、暗号化済みデータやCookieなどへ影響する。

日本向けにする場合は、タイムゾーン`Asia/Tokyo`、アプリ言語`ja`、Faker言語`ja_JP`を設定する。設定場所は実際の`config/app.php`と、そこから参照される環境変数を確認する。`locale`を変更するだけで翻訳ファイルが自動追加されるわけではない。

### 7. DBのマイグレーション

DB接続先が今回のローカル開発用DBであることを確認して実行する。

```bash
./vendor/bin/sail artisan config:clear
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan migrate:status
```

Laravel 12の新規雛形では、セッション・キャッシュ・キューがDBを使用する場合もある。`.env`と、対応するテーブルのマイグレーションを確認する。

Seeder実装後、初期データが必要なときに実行する。

```bash
./vendor/bin/sail artisan db:seed
```

初回にまとめるなら`migrate --seed`でもよい。Seederの再実行でデータが増えるかは実装次第。お問い合わせのContactSeederは、実行ごとに20件追加する。

`migrate:fresh --seed`は全テーブルを削除するため、通常の構築・再起動・更新手順には含めない。破棄してよい専用DBを意図的に初期化するときだけ扱う。

### 8. Tailwind 3系とViteを設定

この章は、教材のTailwind 3系向けアセットを利用する場合の選択。Laravel 12の新規雛形はTailwind 4系を含むため、3系へ合わせる。4系を採用するなら、この章の`init -p`などを混ぜず4系の手順を使う。

まず`package.json`・`vite.config.js`・`resources/css/app.css`を確認する。
3系へ変更する場合は、Vite設定の`@tailwindcss/vite`のimportと`tailwindcss()`のプラグイン呼び出しを外し、Laravel用プラグインなどは残す。

```bash
./vendor/bin/sail npm remove @tailwindcss/vite
./vendor/bin/sail npm install -D 'tailwindcss@^3.4.0' postcss autoprefixer
./vendor/bin/sail npx tailwindcss init -p
```

これらの`npm install`で依存関係も導入される。既存設定ファイルがある場合は生成を繰り返さず、差分を確認して編集する。

`tailwind.config.js`の例：

```javascript
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
        './resources/**/*.vue',
    ],
    theme: {
        extend: {},
    },
    plugins: [],
};
```

`resources/css/app.css`は3系のディレクティブへ合わせる。4系の`@import "tailwindcss"`・`@source`・`@theme`などは、内容を確認して3系の設定・CSSへ移す。

```css
@tailwind base;
@tailwind components;
@tailwind utilities;
```

`postcss.config.js`に`tailwindcss`・`autoprefixer`が登録されていること、Viteのエントリーポイントが実際のCSS・JSと一致することを確認する。

提供アセットがAlpine.jsを使う場合：

```bash
./vendor/bin/sail npm install alpinejs
```

`resources/js/app.js`には次の初期化も必要。提供ファイルにある場合は重複追加しない。

```javascript
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();
```

### 9. 提供アセットを配置

教材の提供リポジトリはアプリの外の一時ディレクトリなどに取得し、`resources`の内容を確認する。取得元・コミットを記録すると再確認しやすい。

教材指定のリポジトリ：`https://github.com/coachtech-prepared-file/Preparedblade-ConfirmationTest-ContactForm.git`

初回配置でも、既存`resources`を別の場所へバックアップしてから必要なファイルを取り込む。実装済みのプロジェクトでは丸ごと削除・置換せず、差分を確認する。提供リポジトリの`.git`はアプリへコピーしない。

配置後は、CSS・JSの設定、Bladeの`@vite`、参照ルート名、コンポーネントが実際のアプリと一致しているか確認する。

```bash
./vendor/bin/sail npm run build
./vendor/bin/sail npm run dev
```

`npm run dev`は起動したままにする。ブラウザはViteのポートではなく、`APP_URL`で指定したLaravelのURLを開く。

### 10. Fortify導入と認証の準備

```bash
./vendor/bin/sail composer require laravel/fortify --dry-run
```

依存関係の確認が成功したら導入する。

```bash
./vendor/bin/sail composer require laravel/fortify
./vendor/bin/sail artisan vendor:publish --provider='Laravel\Fortify\FortifyServiceProvider'
./vendor/bin/sail composer audit
```

新規Laravel 12の構成では、生成された`App\Providers\FortifyServiceProvider`を`bootstrap/providers.php`に登録する。Laravel 10から更新して従来の構成を維持するアプリでは、既存の`config/app.php`の登録方法に合わせる。両方に重複登録しない。

ビュー・登録アクション・認証後の遷移先をアプリに合わせて設定する。パスワード再設定は`Features::resetPasswords()`を有効にし、送信依頼画面と再設定画面を用意する。

MailpitのWeb画面は通常`http://localhost:8025`。公開ポートはComposeを確認する。ローカル捕捉先で再設定メールを確認する。導入しただけでは認証画面や認証の動作確認は完了しない。

### 11. 最後の確認と記録

- PHP・Laravel・DB・npm関連のバージョン、URL、起動コマンドをREADMEへ記録する。
- テストDBを開発用DBと分離して、実装済みのテストを実行する。
- Pintで整形し、差分と画面を確認する。
- `composer.json`・`composer.lock`・`package.json`・`package-lock.json`と必要な設定をGitで管理する。
- `.env`・`vendor`・`node_modules`・テストのトレース・実データはコミットしない。

## B. Gitから既存プロジェクトを取得して再現する

こちらでは`create-project`、`sail:install`、提供アセットの一括配置をやり直さない。まず対象プロジェクトのREADMEを読む。

1. リポジトリをcloneし、Laravelのアプリルートへ移動する。子ディレクトリへ別の`.git`を作らない。
2. `.env`がない場合だけ`.env.example`から用意し、DB・ポート・メールを設定する。既存ファイル・キーは保持する。
3. `vendor`がない場合、Sailを起動する前に、ロックされた依存関係を導入する。

   次はPHP 8.4で依存関係を導入できるプロジェクトの例。実際の`composer.lock`・SailのPHPに合わせて導入用コンテナを選ぶ。PHP 8.5以上を要求するロックファイルでは、8.5対応のPHP・Composer環境を用意する。プラットフォーム要件のエラーを無視して進めない。

   ```bash
   docker run --rm \
       -u "$(id -u):$(id -g)" \
       -v "$(pwd):/var/www/html" \
       -w /var/www/html \
       -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
       laravelsail/php84-composer:latest \
       composer install
   ```

4. `./vendor/bin/sail up -d`で起動する。
5. APP_KEYが未設定の場合だけ生成し、設定とDB接続先を確認する。
6. `package-lock.json`があれば`./vendor/bin/sail npm ci`。ない場合はプロジェクトの手順に従い`npm install`を使う。
7. `./vendor/bin/sail artisan migrate`を実行する。Seederは内容と再実行時の扱いを確認して必要な場合だけ実行する。
8. `./vendor/bin/sail npm run build`で確認し、開発時は`npm run dev`を起動する。
9. バージョン・プラットフォーム要件・脆弱性・テスト・画面を確認する。

`composer install`はロックファイルの構成を再現する。`composer update`は依存関係を更新するので、通常のclone後の導入では使わない。

## 今回の教材から変更した点

| 元の手順 | 今回の整理 |
| --- | --- |
| Laravel 10を固定 | 今回の方針では12系。課題の指定と必要パッケージの対応を先に確認 |
| 初期導入PHPのみ指定 | 初期導入用Dockerと、Sailの実行PHPをそれぞれ確認 |
| npmを実行してからSail起動 | Sail起動を先に実施 |
| Tailwind 3系を追加するだけ | Laravel 12雛形の4系設定を確認し、3系へ合わせる作業を明記 |
| resourcesを削除して置換 | バックアップ・差分確認後に必要なアセットを配置 |
| 常にAPP_KEY生成 | 未設定の場合のみ生成 |
| DB初期化を通常手順に併記 | `migrate:fresh`を通常手順から除外 |
| 新規作成のみ | clone後の再現手順を別記 |

## 検証範囲

この文書の作成では、Dockerの新規構築、パッケージ導入、DB操作は実行していない。公式資料と既存教材の内容・コマンドの順序・設定の関係を確認した手順書であり、新規環境で全手順を実行検証済みという意味ではない。

## 参考

- [Laravel 12：Sail](https://laravel.com/docs/12.x/sail)
- [Laravel 12：Fortify](https://laravel.com/php/docs/12.x/fortify)
- [Laravel 11アップグレード：アプリケーション構成](https://laravel.com/php/docs/11.x/upgrade#application-structure)
- [Tailwind CSS 3：Laravelへの導入](https://v3.tailwindcss.com/docs/guides/laravel)
- [Laravel 12雛形のpackage.json](https://github.com/laravel/laravel/blob/12.x/package.json)
- [Composer：ロックファイルからの導入](https://getcomposer.org/doc/01-basic-usage.md#installing-from-composer-lock)
- [Fortifyの依存条件・公開バージョン](https://packagist.org/packages/laravel/fortify)
- [既存メモ：Laravel Fortify](Laravel%20Fortify.md)
- [既存メモ：SanctumのSPA認証](Laravel%20Sanctumのセットアップ%20%28SPA認証%29.md)
