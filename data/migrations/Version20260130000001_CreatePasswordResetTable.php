<?php

declare(strict_types=1);

use Eccube2\Migration\Migration;
use Eccube2\Migration\Schema\Table;

/**
 * Issue #368: パスワード再発行トークン管理テーブル
 */
class Version20260130000001_CreatePasswordResetTable extends Migration
{
    public function up(): void
    {
        $this->create('dtb_password_reset', function (Table $table) {
            $table->serial();
            $table->text('email')->notNull();
            $table->text('token_hash')->notNull();
            $table->integer('customer_id')->nullable();
            $table->smallint('status')->notNull()->default(0);
            $table->timestamp('expire_date')->notNull();
            $table->text('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('used_date')->nullable();
            $table->timestamp('create_date')->notNull()->default('CURRENT_TIMESTAMP');
            $table->timestamp('update_date')->notNull()->default('CURRENT_TIMESTAMP');

            $table->index(['token_hash']);
            $table->index(['email', 'create_date']);
            $table->index(['expire_date', 'status']);
        });

        // FROM 句のない SELECT ... WHERE は MariaDB 10.3 で構文エラーになるため、1 行だけの派生テーブルを FROM に置く
        $this->sql("INSERT INTO mtb_constants (id, name, rank, remarks) SELECT 'PASSWORD_RESET_TOKEN_EXPIRE_HOURS', '24', 1422, 'パスワードリセットトークンの有効期限(時間)' FROM (SELECT 1 AS dummy) t WHERE NOT EXISTS (SELECT 1 FROM mtb_constants WHERE id = 'PASSWORD_RESET_TOKEN_EXPIRE_HOURS')");
    }

    public function down(): void
    {
        $this->drop('dtb_password_reset');
        $this->sql("DELETE FROM mtb_constants WHERE id = 'PASSWORD_RESET_TOKEN_EXPIRE_HOURS'");
    }
}
