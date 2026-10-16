<?php

declare(strict_types=1);

use Anil\DataTable\Mcp\SubprocessRunner;

it('runs a command and parses JSON', function (): void {
    $runner = new SubprocessRunner([PHP_BINARY, '-r', 'echo json_encode(["ok" => $argv]);']);

    expect($runner->run('list', ['class' => 'X', 'directories' => ['/a']])['ok'])->toContain('list', '--json', '--class=X', '--dir=/a');
});

it('surfaces failures, bad JSON and timeouts', function (): void {
    expect(fn () => (new SubprocessRunner([PHP_BINARY, '-r', 'fwrite(STDERR, "boom"); exit(2);']))->run('list'))
        ->toThrow(RuntimeException::class, 'boom');
    expect(fn () => (new SubprocessRunner([PHP_BINARY, '-r', 'echo "nope";']))->run('list'))
        ->toThrow(RuntimeException::class, 'valid JSON');
    expect(fn () => (new SubprocessRunner([PHP_BINARY, '-r', 'sleep(10);'], null, 1))->run('list'))
        ->toThrow(RuntimeException::class, 'exceeded');
});
