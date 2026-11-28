<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../config/sanitize.php';

final class SanitizationTest extends TestCase
{
    public function testEscapesScriptTags(): void
    {
        $input = '<script>alert("xss")</script>';

        $this->assertSame(
            '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;',
            sanitize_output($input)
        );
    }
}
