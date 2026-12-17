<?php

use App\Http\Middleware\PreventBackHistory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

test('binary file responses remove buffered whitespace before the download', function () {
    $path = tempnam(sys_get_temp_dir(), 'binary-response-');
    file_put_contents($path, 'PKtest');
    $initialBufferLevel = ob_get_level();
    ob_start();

    try {
        echo "\n";
        $response = app(PreventBackHistory::class)->handle(
            Request::create('/employees/export'),
            fn () => response()->download($path)
        );

        expect($response)->toBeInstanceOf(BinaryFileResponse::class)
            ->and(ob_get_contents())->toBe('');

        $response->sendContent();
        expect(ob_get_contents())->toBe('PKtest');
    } finally {
        while (ob_get_level() > $initialBufferLevel) {
            ob_end_clean();
        }

        if (is_file($path)) {
            unlink($path);
        }
    }
});

test('binary file responses reject non-whitespace output before the download', function () {
    $path = tempnam(sys_get_temp_dir(), 'binary-response-');
    $initialBufferLevel = ob_get_level();
    ob_start();

    try {
        echo 'unexpected output';

        expect(fn () => app(PreventBackHistory::class)->handle(
            Request::create('/employees/export'),
            fn () => response()->download($path)
        ))->toThrow(RuntimeException::class, 'Unexpected output was generated before the file download.');
    } finally {
        while (ob_get_level() > $initialBufferLevel) {
            ob_end_clean();
        }

        if (is_file($path)) {
            unlink($path);
        }
    }
});
