<?php

$HOME = realpath(__DIR__).'/../../../..';
require_once $HOME.'/tests/class/Common_TestCase.php';

class LC_Page_ForgotTest extends Common_TestCase
{
    /** @var LC_Page_ForgotTest_Page */
    protected $objPage;

    /** @var string */
    protected $remote_addr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->objPage = new LC_Page_ForgotTest_Page();
        $this->remote_addr = $_SERVER['REMOTE_ADDR'] ?? null;
        $_SERVER['REMOTE_ADDR'] = '192.0.2.1';
    }

    protected function tearDown(): void
    {
        if ($this->remote_addr === null) {
            unset($_SERVER['REMOTE_ADDR']);
        } else {
            $_SERVER['REMOTE_ADDR'] = $this->remote_addr;
        }
        parent::tearDown();
    }

    public function testLfProcessPasswordResetRequest存在しないメールアドレスは成功と同じ結果になる()
    {
        $result = $this->objPage->lfProcessPasswordResetRequest(['email' => microtime(true).'.nobody@example.com']);

        $this->assertSame('', $result);
        $this->assertSame(0, $this->objPage->sent_count);
    }

    public function testLfProcessPasswordResetRequest仮会員は成功と同じ結果になりトークンを作らない()
    {
        $email = microtime(true).'.provisional@example.com';
        $customer_id = $this->objGenerator->createCustomer($email, ['status' => 1]);

        $result = $this->objPage->lfProcessPasswordResetRequest(['email' => $email]);

        $this->assertSame('', $result);
        $this->assertSame(0, $this->countTokens($customer_id));
        $this->assertSame(0, $this->objPage->sent_count);
    }

    public function testLfProcessPasswordResetRequestレート制限超過は成功と同じ結果になる()
    {
        $email = microtime(true).'.ratelimit@example.com';
        $customer_id = $this->objGenerator->createCustomer($email);

        for ($i = 1; $i <= 4; $i++) {
            // IP アドレスの制限ではなく、メールアドレスの制限で止まることを確認するため、IP は毎回変える
            $_SERVER['REMOTE_ADDR'] = '198.51.100.'.$i;
            $this->assertSame('', $this->objPage->lfProcessPasswordResetRequest(['email' => $email]));
        }

        $this->assertSame(3, $this->countTokens($customer_id));
        $this->assertSame(3, $this->objPage->sent_count);
    }

    public function testLfProcessPasswordResetRequest携帯メールアドレスで申請してもレート制限がかかる()
    {
        $email = microtime(true).'.pc@example.com';
        $email_mobile = microtime(true).'.mobile@example.com';
        $customer_id = $this->objGenerator->createCustomer($email, ['email_mobile' => $email_mobile]);

        foreach ([$email_mobile, $email, $email_mobile, $email_mobile] as $i => $input) {
            $_SERVER['REMOTE_ADDR'] = '198.51.100.'.($i + 1);
            $this->objPage->lfProcessPasswordResetRequest(['email' => $input]);
        }

        $this->assertSame(3, $this->countTokens($customer_id));
        $this->assertSame(3, $this->objPage->sent_count);
    }

    public function testLfProcessPasswordReset同じトークンでは1回だけパスワードを変更できる()
    {
        $email = microtime(true).'.reset@example.com';
        $customer_id = $this->objGenerator->createCustomer($email);
        $token = SC_Helper_PasswordReset_Ex::createResetToken($email, $customer_id, '192.0.2.1', 'Test');
        $before = $this->getPasswordHash($customer_id);

        $result = $this->objPage->lfProcessPasswordReset(['token' => $token, 'password' => 'newpass123', 'password02' => 'newpass123']);
        $after = $this->getPasswordHash($customer_id);

        $this->assertSame('', $result);
        $this->assertNotSame($before, $after);

        $result = $this->objPage->lfProcessPasswordReset(['token' => $token, 'password' => 'other456', 'password02' => 'other456']);

        $this->assertNotSame('', $result);
        $this->assertSame($after, $this->getPasswordHash($customer_id));
    }

    /**
     * @param int $customer_id
     *
     * @return int
     */
    protected function countTokens($customer_id)
    {
        return (int) $this->objQuery->count('dtb_password_reset', 'customer_id = ?', [$customer_id]);
    }

    /**
     * @param int $customer_id
     *
     * @return string
     */
    protected function getPasswordHash($customer_id)
    {
        return $this->objQuery->get('password', 'dtb_customer', 'customer_id = ?', [$customer_id]);
    }
}

/**
 * メールを送らずに、送信した回数だけを数える
 */
class LC_Page_ForgotTest_Page extends LC_Page_Forgot_Ex
{
    /** @var int */
    public $sent_count = 0;

    public function lfSendResetMail($customer, $token)
    {
        $this->sent_count++;

        return true;
    }

    public function lfSendCompleteMail($customer)
    {
        return true;
    }
}
