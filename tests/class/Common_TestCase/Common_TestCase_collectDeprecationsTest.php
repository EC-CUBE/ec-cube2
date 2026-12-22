<?php

class Common_TestCase_collectDeprecationsTest extends Common_TestCase
{
    public function testCollectDeprecationsDeprecated以外は元のエラーハンドラに渡す()
    {
        $errors = [];
        set_error_handler(function ($errno, $errstr) use (&$errors) {
            $errors[] = [$errno, $errstr];

            return true;
        });
        try {
            $deprecations = $this->collectDeprecations(function () {
                trigger_error('warning message', E_USER_WARNING);
            });
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $deprecations);
        $this->assertSame([[E_USER_WARNING, 'warning message']], $errors);
    }
}
