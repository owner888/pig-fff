<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Pig\Async\AbortController;
use Pig\Async\AbortError;
use Pig\CodingAgent\Extensions\ExtensionApi;
use Pig\CodingAgent\Extensions\ExtensionContext;

final class ExtensionTest extends TestCase
{
    public function testRegistersCommandsAndAcceptsTheHostToolArguments(): void
    {
        $root = dirname(__DIR__);
        $cwd = getcwd();
        self::assertIsString($cwd);
        chdir($root);
        try {
            $path = $root . '/extensions/fff.php';
            $api = new ExtensionApi($root, $path);
            (require $path)($api);

            self::assertArrayHasKey('fff-status', $api->commands());
            $ctx = new ExtensionContext($root);
            $op = new AbortController();
            $cases = [
                'ffgrep' => ['pattern' => 'Fast Smart Grep', 'path' => 'extensions/fff.php'],
                'fffind' => ['pattern' => 'FastFind.php', 'path' => 'extensions'],
            ];
            foreach ($api->tools() as $tool) {
                self::assertArrayHasKey($tool->name, $cases);
                $result = ($tool->execute)('test', $cases[$tool->name], $op->signal, static function (): void {}, $ctx);
                self::assertNotEmpty($result->content);
                unset($cases[$tool->name]);
            }
            self::assertSame([], $cases);

            $op->abort('search cancelled');
            $this->expectException(AbortError::class);
            $this->expectExceptionMessage('search cancelled');
            ($api->tools()[0]->execute)('test', [], $op->signal, null, $ctx);
        } finally {
            chdir($cwd);
        }
    }
}
