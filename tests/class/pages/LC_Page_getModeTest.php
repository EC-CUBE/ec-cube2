<?php

class LC_Page_getModeTest extends Common_TestCase
{
    /** @var LC_Page_Ex */
    protected $objPage;

    /** @var array */
    private $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->objPage = new LC_Page_Ex();
        $this->request = $_REQUEST;
    }

    protected function tearDown(): void
    {
        $_REQUEST = $this->request;
        parent::tearDown();
    }

    public function testGetMode英数字とアンダーバーの場合は値を返す()
    {
        $_REQUEST['mode'] = 'pre_edit';

        $this->assertSame('pre_edit', $this->objPage->getMode());
    }

    public function testGetMode未設定の場合はnullを返す()
    {
        unset($_REQUEST['mode']);

        $this->assertNull($this->objPage->getMode());
    }

    public function testGetMode許可しない文字を含む場合はnullを返す()
    {
        $_REQUEST['mode'] = 'edit;';

        $this->assertNull($this->objPage->getMode());
    }

    public function testGetMode配列の場合はnullを返す()
    {
        $_REQUEST['mode'] = ['edit'];

        $this->assertNull($this->objPage->getMode());
    }
}
