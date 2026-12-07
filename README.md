# EC-CUBE 2.25系

[![CI/CD for EC-CUBE](https://github.com/EC-CUBE/ec-cube2/actions/workflows/main.yml/badge.svg)](https://github.com/EC-CUBE/ec-cube2/actions/workflows/main.yml)
[![codecov](https://codecov.io/gh/EC-CUBE/ec-cube2/branch/master/graph/badge.svg?token=4oNLGhIQwy)](https://codecov.io/gh/EC-CUBE/ec-cube2)
[![PHP Versions Supported](https://img.shields.io/badge/php-%3E%3D%207.4-8892BF.svg)](#php-version-support)
[![GitHub All Releases](https://img.shields.io/github/downloads/EC-CUBE/ec-cube2/total)](https://github.com/EC-CUBE/ec-cube2/releases)

---

## EC-CUBE Trac について

EC-CUBE 2.13系については、2014年10月以前に利用されていた、[EC-CUBE Trac](http://svn.ec-cube.net/open_trac/) と[SVN](http://svn.ec-cube.net/open/)がございますので、合わせてご参照ください。
新規のご投稿やコミットはいただけませんが、GitHubに移されていない不具合の情報や過去の経緯などをご確認いただけます。

EC-CUBE Trac にある議論の再開や不具合の修正についても、GitHubにIssueを再作成していただいたり、Pull requestをいただけますと幸いです。

## 開発協力

コードの提供・追加、修正・変更その他「EC-CUBE」への開発の御協力（以下「コミット」といいます）を行っていただく場合には、
[EC-CUBEのコピーライトポリシー](https://github.com/EC-CUBE/ec-cube/wiki/EC-CUBE%E3%81%AE%E3%82%B3%E3%83%94%E3%83%BC%E3%83%A9%E3%82%A4%E3%83%88%E3%83%9D%E3%83%AA%E3%82%B7%E3%83%BC)をご理解いただき、ご了承いただく必要がございます。
Pull requestを送信する際は、EC-CUBEのコピーライトポリシーに同意したものとみなします。

Pull request を送信する前に [CONTRIBUTING.md](CONTRIBUTING.md) をご確認ください。

## 開発方針

本リポジトリでは、以下方針で開発を行っています。

### 2.25系

* EC-CUBE 2.13 系の PHP7 及び PHP8 対応バージョンです。
* `master` ブランチで開発を行っています。
* PHP5.4互換ブランチは [compatible/php5.4](https://github.com/EC-CUBE/ec-cube2/tree/compatible/php5.4) にて保守しています。(2024年6月末日まで)

#### システム要件

| 分類      | ソフトウェア | Version                                                 |
|-----------|--------------|---------------------------------------------------------|
| WebServer | Apache       | 2.4.x or higher<br> (mod_rewrite / mod_ssl 必須)        |
| PHP       | PHP          | 7.4.33 or higher                                        |
| Database  | PostgreSQL   | 9.x or higher                                           |
| Database  | MySQL        | 5.x / 8.0.x / 8.4.x or higher<br> (InnoDBエンジン 必須) |
| Database  | SQLite       | 3.x or higher                                           |


##### 必要な PHP Extensions

| 分類           | Extensions                                                                                                                                                                                                                                                                               |
|----------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| 必須      | pgsql / mysqli / sqlite3 (利用するデータベースに合わせること) <br> pdo_pgsql / pdo_mysql / pdo_sqlite (利用するデータベースに合わせること) <br> pdo <br> mbstring <br> zlib <br> ctype <br> session <br> JSON <br> xml <br> libxml <br> OpenSSL <br> zip <br> cURL <br> gd                                      |
| 推奨      | hash <br> APCu <br> Zend OPcache

#### パスワードハッシュアルゴリズム

会員・管理者のパスワードは `data/config/config.php` の `PASSWORD_HASH_ALGOS` に指定したアルゴリズムでハッシュ化されます。

```php
// PHP のデフォルト (現在は bcrypt。将来の PHP で自動的に強化される) ← 既定値
define('PASSWORD_HASH_ALGOS', PASSWORD_DEFAULT);

// Argon2id を明示指定する
define('PASSWORD_HASH_ALGOS', PASSWORD_ARGON2ID);

// 従来の HMAC-SHA256 を維持する
define('PASSWORD_HASH_ALGOS', 'sha256');
```

旧形式 (2.11 未満の SHA1 / 2.11 以降の HMAC-SHA256) のハッシュは、ログイン成功時に現在の設定へ自動的に再ハッシュされます。

##### Argon2id を利用する場合

`PASSWORD_ARGON2ID` は、PHP が `--with-password-argon2` 付きでビルドされている場合のみ利用できます。利用できるアルゴリズムは以下で確認してください。

```shell
php -r 'var_dump(password_algos());'
## Argon2 対応ビルドの例: array(3) { [0]=> "2y" [1]=> "argon2i" [2]=> "argon2id" }
```

Argon2 に対応していないビルドでは `PASSWORD_ARGON2ID` が未定義となるため、`config.php` の読み込み時に `Undefined constant` エラーが発生し EC-CUBE が起動しません。

##### 強度が下がる方向への変更は非推奨

ログイン時の自動再ハッシュは PHP の `password_needs_rehash()` に基づいており、**アルゴリズム強度の高低は判定されません**。現在の設定と異なるハッシュはすべて再ハッシュの対象となるため、設定や実行環境を強度が下がる方向へ変更すると、パスワードハッシュが自動的に弱い形式へ置き換わります。以下の操作は行わないでください。

- **bcrypt / Argon2id から `'sha256'` (HMAC-SHA256) への切り戻し**

  移行済みのハッシュがその場で HMAC-SHA256 へ書き換えられることはありません。ただし移行時に `dtb_customer.salt` へ設定されるダミー値 `salt_is_included_in_hash` が残り続け、**以降パスワードを変更しても salt は更新されません**。その会員のパスワードを変更すると、全員共通の固定値を salt とした HMAC-SHA256 ハッシュが保存され、会員ごとに異なる salt を用いる利点が失われます。通常の操作では元の状態に戻せません。

- **Argon2id から bcrypt への変更**

  次回ログイン時に、Argon2id のハッシュが bcrypt へ置き換わります。

- **PHP のバージョンダウン**

  bcrypt の既定 cost は PHP のバージョンによって異なります (PHP 8.3 以下は 10、PHP 8.4 以降は 12)。PHP 8.4 以降で運用したあとに 8.3 以下へ戻すと、次回ログイン時に cost 12 のハッシュが cost 10 へ置き換わります。

## インストール方法

EC-CUBEのインストールは、以下の方法があります。

1. パッケージを使用してインストールする
1. コマンドラインからインストールする
1. docker composeを使用してインストールする

### パッケージを使用してインストールする

[EC-CUBE のパッケージ](https://github.com/EC-CUBE/ec-cube2/releases/latest)をダウンロードし、解凍してください。

FTP/SSHを使用し、ファイルをサーバへアップロードしてください。
※ファイル数が多いためエラーが発生することがございます。エラー発生時は分割してアップロードをお願いします。

データベースを作成し、Webサーバを起動してください。
*DocumentRoot を `{EC-CUBEをアップロードしたディレクトリ}/html` に設定しておく必要があります。*

ブラウザからEC-CUBEにアクセスするとWebインストーラが表示されますので、指示にしたがってインストールしてください。

### コマンドラインからインストールする

- *不具合修正やバージョンアップに追従しやすくしたい場合におすすめです。*

以下をコマンドラインで実行します。

```shell
git clone https://github.com/EC-CUBE/ec-cube2.git
cd ec-cube2
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php
php -r "unlink('composer-setup.php');"
php composer.phar install --no-dev --no-interaction -o
```

データベースを作成し、Webサーバを起動してください。
*DocumentRoot を `{EC-CUBEをアップロードしたディレクトリ}/html` に設定しておく必要があります。*

ブラウザからEC-CUBEにアクセスするとWebインストーラが表示されますので、指示にしたがってインストールしてください。

### docker compose を使用してインストールする

- *開発環境におすすめです。*

それぞれのコマンドの実行完了してから https://localhost:4430/ へアクセスすると、EC-CUBEのフロント画面が表示されます。
管理画面は https://localhost:4430/admin/ へアクセスしてください。

#### PostgreSQL を使用する場合

docker-compose.pgsql.yml を指定します。 data/config/config.php が存在しない場合は、 EC-CUBE のインストールまで実行します。

```shell
git clone https://github.com/EC-CUBE/ec-cube2.git
cd ec-cube2
docker compose -f docker-compose.yml -f docker-compose.pgsql.yml up
```

#### MySQL を使用する場合

docker-compose.mysql.yml を指定します。 data/config/config.php が存在しない場合は、 EC-CUBE のインストールまで実行します。

```shell
git clone https://github.com/EC-CUBE/ec-cube2.git
cd ec-cube2
docker compose -f docker-compose.yml -f docker-compose.mysql.yml up
```

#### SQLite3 を使用する場合

docker-compose.sqlite3.yml を指定します。 data/config/config.php が存在しない場合は、 EC-CUBE のインストールまで実行します。

```shell
git clone https://github.com/EC-CUBE/ec-cube2.git
cd ec-cube2
docker compose -f docker-compose.yml -f docker-compose.sqlite3.yml up
```

#### DB を別途用意する場合

php:7.4-apache のみ起動します

```shell
git clone https://github.com/EC-CUBE/ec-cube2.git
cd ec-cube2
docker compose up
```

#### ローカル環境をマウントする場合

docker-compose.dev.yml を指定します。

```shell
git clone https://github.com/EC-CUBE/ec-cube2.git
cd ec-cube2

## MySQL を使用する例
docker compose -f docker-compose.yml -f docker-compose.mysql.yml -f docker-compose.dev.yml up
```

## 2系拡張子ファイル制限の方法について

クレジット取引セキュリティ対策協議会のセキュリティチェックリストに対応するための一環として、セキュリティ向上のために以下の対策を推奨します。
* 公開ディレクトリには、重要なファイルを配置しない。(特定のディレクトリを非公開にする。公開ディレクトリ以外に重要なファイルを配置する。)
* WebサーバやWebアプリケーションでアップロード可能なファイルの拡張子を制限する

### 対象ファイル

対象ファイルは以下の通りです。
```
data/class/pages/admin/contents/LC_Page_Admin_Contents_FileManager.php
```
このファイル内の `lfInitFile` メソッドを編集することで、アップロード可能なファイルの種類を制限できます。

### 注意事項

- 互換性を維持するため、EC-CUBE本体では拡張子の制限を設けていません。必要に応じて、拡張子の制限を設定してください。

### 設定方法

以下のコードを編集し、アップロード可能な拡張子を指定します。
```php
public function lfInitFile(&$objUpFile)
{
$objUpFile->addFile('ファイル', 'upload_file', [], FILE_SIZE, true, 0, 0, false);
}
```
上記コードの [] に、許可する拡張子を以下のようにカンマ区切りで指定してください。
例： 
```
['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'html', 'htm', 'js', 'css', 'txt', 'pdf']
```
この変更により、指定した形式（例：JPEG画像、PNG画像、PDFファイルなど）のみアップロード可能になります。
この設定により、不要なファイルのアップロードを防ぎ、セキュリティを向上させることができます。

### 許可する拡張子の推奨リスト

| 種別 | 許可拡張子 |
|--------------------|--------------------------------|
| 画像ファイル | jpg, jpeg, png, gif, webp, svg, ico |
| Web関連ファイル | html, htm, js, css |
| ドキュメント | txt, pdf |

## E2Eテストの実行方法

E2Eテストは [Playwright](https://playwright.dev/) によって作成されています。以下の手順で実行します。

### PostgreSQL の場合

```
## 必要な環境変数を設定
export COMPOSE_FILE=docker-compose.yml:docker-compose.pgsql.yml:docker-compose.dev.yml

## docker compose up を実行
docker compose up -d --wait

## ダミーデータ生成
docker compose exec -T ec-cube composer install
docker compose exec -T ec-cube composer require ec-cube2/cli "dev-master@dev" -W
docker compose exec -T ec-cube composer update 'symfony/*' -W
docker compose exec -T -u www-data ec-cube php data/vendor/bin/eccube eccube:fixtures:generate --products=5 --customers=30 --orders=5
## 会員のメールアドレスを zap_user@example.com へ変更
docker compose exec -T postgres psql --user=eccube_db_user eccube_db -c "UPDATE dtb_customer SET email = 'zap_user@example.com' WHERE customer_id = (SELECT MAX(customer_id) FROM dtb_customer WHERE status = 2 AND del_flg = 0);"

## playwright をインストール
npm install
npx playwright install --with-deps chromium
npx playwright install-deps chromium

## 管理画面の E2E テストを実行
npm run test:e2e -- e2e-tests/test/admin
## フロント(ゲスト)のE2Eテストを実行
npm run test:e2e -- --workers=1 e2e-tests/test/front_guest
## フロント(ログイン)のE2Eテストを実行
npm run test:e2e -- --workers=1 e2e-tests/test/front_login
```

### MySQL の場合

```
## 環境変数を設定
export COMPOSE_FILE=docker-compose.yml:docker-compose.mysql.yml:docker-compose.dev.yml

## docker compose up を実行
docker compose up -d --wait

## ダミーデータ生成
docker compose exec -T ec-cube composer install
docker compose exec -T ec-cube composer require ec-cube2/cli "dev-master@dev" -W
docker compose exec -T ec-cube composer update 'symfony/*' -W
docker compose exec -T -u www-data ec-cube php data/vendor/bin/eccube eccube:fixtures:generate --products=5 --customers=30 --orders=5
## 会員のメールアドレスを zap_user@example.com へ変更
docker compose exec mysql mysql --user=eccube_db_user --password=password eccube_db -e "UPDATE dtb_customer SET email = 'zap_user@example.com' WHERE customer_id = (SELECT customer_id FROM (SELECT MAX(customer_id) FROM dtb_customer WHERE status = 2 AND del_flg = 0) AS A);"

## playwright をインストール
npm install
npx playwright install --with-deps chromium
npx playwright install-deps chromium

## 管理画面の E2E テストを実行
npm run test:e2e -- e2e-tests/test/admin
## フロント(ゲスト)のE2Eテストを実行
npm run test:e2e -- --workers=1 e2e-tests/test/front_guest
## フロント(ログイン)のE2Eテストを実行
npm run test:e2e -- --workers=1 e2e-tests/test/front_login
```

---

- EC-CUBE4系については、 [EC-CUBE/ec-cube](https://github.com/EC-CUBE/ec-cube) にて開発を行っております。
- EC-CUBE3系については、 [EC-CUBE/ec-cube3](https://github.com/EC-CUBE/ec-cube3) にて開発を行っております。
