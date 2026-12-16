<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->deploymentPath = null;
});

afterEach(function () {
    if ($this->deploymentPath !== null) {
        app(Filesystem::class)->deleteDirectory($this->deploymentPath);
    }
});

test('cpanel deployment command builds a protected public_html package without local environment files', function () {
    Process::fake();
    $outputName = 'cpanel-test-'.Str::uuid();
    $this->deploymentPath = storage_path('app/'.$outputName);

    $this->artisan('deploy:cpanel', ['--output' => $outputName])
        ->expectsOutputToContain('cPanel deployment folder is ready.')
        ->assertSuccessful();

    $output = $this->deploymentPath;

    expect(file_exists($output.'/index.php'))->toBeTrue()
        ->and(file_exists($output.'/.htaccess'))->toBeTrue()
        ->and(file_exists($output.'/laravel/.htaccess'))->toBeTrue()
        ->and(file_exists($output.'/laravel/config/dompdf.php'))->toBeTrue()
        ->and(file_exists($output.'/laravel/routes/web.php'))->toBeTrue()
        ->and(file_exists($output.'/laravel/composer.lock'))->toBeTrue()
        ->and(file_exists($output.'/laravel/.env'))->toBeFalse()
        ->and(file_exists($output.'/laravel/database/database.sqlite'))->toBeFalse()
        ->and(file_exists($output.'/CPANEL-INSTALL.txt'))->toBeTrue()
        ->and(file_get_contents($output.'/.htaccess'))->toContain('RewriteRule ^laravel(?:/|$) - [F,L,NC]');

    Process::assertRan(function ($process) {
        $command = is_array($process->command) ? implode(' ', $process->command) : $process->command;

        return str_contains($command, 'composer install') && str_contains($command, '--no-dev');
    });
});

test('cpanel deployment command will not overwrite an existing package without force', function () {
    $outputName = 'cpanel-test-'.Str::uuid();
    $output = storage_path('app/'.$outputName);
    $this->deploymentPath = $output;
    app(Filesystem::class)->ensureDirectoryExists($output);
    file_put_contents($output.'/keep.txt', 'existing deployment');

    $this->artisan('deploy:cpanel', ['--output' => $outputName])
        ->expectsOutputToContain('Use --force to replace this generated folder.')
        ->assertFailed();

    expect(file_get_contents($output.'/keep.txt'))->toBe('existing deployment');
});

test('cpanel deployment output cannot escape storage app', function () {
    $this->artisan('deploy:cpanel', ['--output' => '..'])
        ->expectsOutputToContain('single folder name without path separators.')
        ->assertFailed();
});
