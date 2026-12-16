<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Symfony\Component\Finder\SplFileInfo;

class DeployCpanel extends Command
{
    protected $signature = 'deploy:cpanel {--output=cpanel-public_html : Output folder name inside storage/app} {--force : Replace the existing generated deployment folder}';

    protected $description = 'Build a cPanel public_html deployment folder';

    public function handle(Filesystem $files): int
    {
        $outputName = (string) $this->option('output');
        if (! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\z/', $outputName)) {
            $this->error('The output option must be a single folder name without path separators.');

            return self::FAILURE;
        }

        $outputPath = storage_path('app/'.$outputName);
        $applicationPath = $outputPath.DIRECTORY_SEPARATOR.'laravel';

        if (is_link($outputPath)) {
            $this->error('Refusing to replace a symlink at the deployment output path.');

            return self::FAILURE;
        }

        if ($files->exists($outputPath)) {
            if (! $files->isDirectory($outputPath)) {
                $this->error('The deployment output path exists and is not a directory.');

                return self::FAILURE;
            }

            if (! $this->option('force')) {
                $this->error('The deployment folder already exists. Use --force to replace this generated folder.');

                return self::FAILURE;
            }

            $files->deleteDirectory($outputPath);
        }

        $files->ensureDirectoryExists($applicationPath);

        foreach (['app', 'config', 'routes'] as $directory) {
            $this->copyDirectory($files, base_path($directory), $applicationPath.'/'.$directory);
        }

        foreach (['migrations', 'seeders'] as $directory) {
            $this->copyDirectory($files, base_path('database/'.$directory), $applicationPath.'/database/'.$directory);
        }

        $this->copyDirectory($files, resource_path('views'), $applicationPath.'/resources/views');

        foreach (['app.php', 'providers.php'] as $file) {
            $this->copyFile($files, base_path('bootstrap/'.$file), $applicationPath.'/bootstrap/'.$file);
        }

        foreach (['artisan', 'composer.json', 'composer.lock', '.env.example'] as $file) {
            $this->copyFile($files, base_path($file), $applicationPath.'/'.$file);
        }

        $files->delete($applicationPath.'/app/Console/Commands/DeployCpanel.php');
        $this->copyPublicAssets($files, $outputPath);
        $this->writeEntryPoint($files, $outputPath);
        $this->writeHtaccessFiles($files, $outputPath, $applicationPath);
        $this->writeProductionEnvironmentExample($files, $applicationPath);
        $this->createWritableDirectories($files, $applicationPath);
        $this->writeDeploymentInstructions($files, $outputPath);

        $this->components->info('Installing production Composer dependencies...');
        $result = Process::path($applicationPath)
            ->timeout(600)
            ->run([
                'composer',
                'install',
                '--no-dev',
                '--prefer-dist',
                '--optimize-autoloader',
                '--no-interaction',
            ], fn (string $type, string $buffer) => $this->output->write($buffer));

        if ($result->failed()) {
            $this->error('Composer could not finish installing production dependencies.');
            $this->line($result->errorOutput());
            $this->line('Fix the Composer/PHP issue, then rerun this command with --force.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->components->info('cPanel deployment folder is ready.');
        $this->line($outputPath);
        $this->line('Upload the contents of this folder into public_html. See CPANEL-INSTALL.txt first.');

        return self::SUCCESS;
    }

    private function copyDirectory(Filesystem $files, string $source, string $destination): void
    {
        if (! $files->copyDirectory($source, $destination)) {
            throw new RuntimeException("Unable to copy deployment directory: {$source}");
        }
    }

    private function copyFile(Filesystem $files, string $source, string $destination): void
    {
        $files->ensureDirectoryExists(dirname($destination));

        if (! $files->copy($source, $destination)) {
            throw new RuntimeException("Unable to copy deployment file: {$source}");
        }
    }

    private function copyPublicAssets(Filesystem $files, string $destination): void
    {
        foreach ($files->allFiles(public_path()) as $asset) {
            if (! $asset instanceof SplFileInfo) {
                continue;
            }

            $relativePath = substr($asset->getPathname(), strlen(public_path()) + 1);
            if (in_array(strtolower($relativePath), ['index.php', '.htaccess', 'hot'], true)
                || str_starts_with(str_replace('\\', '/', $relativePath), 'storage/')) {
                continue;
            }

            $target = $destination.DIRECTORY_SEPARATOR.$relativePath;
            $files->ensureDirectoryExists(dirname($target));

            if (! $files->copy($asset->getPathname(), $target)) {
                throw new RuntimeException("Unable to copy public asset: {$relativePath}");
            }
        }
    }

    private function writeEntryPoint(Filesystem $files, string $destination): void
    {
        $contents = <<<'PHP'
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/laravel/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/laravel/vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/laravel/bootstrap/app.php';

$app->handleRequest(Request::capture());
PHP;

        $files->put($destination.'/index.php', $contents.PHP_EOL);
    }

    private function writeHtaccessFiles(Filesystem $files, string $destination, string $applicationPath): void
    {
        $rootRules = <<<'HTACCESS'
Options -Indexes

<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^laravel(?:/|$) - [F,L,NC]
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]
    RewriteRule ^ index.php [L]
</IfModule>
HTACCESS;

        $privateRules = <<<'HTACCESS'
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order deny,allow
    Deny from all
</IfModule>
HTACCESS;

        $files->put($destination.'/.htaccess', $rootRules.PHP_EOL);
        $files->put($applicationPath.'/.htaccess', $privateRules.PHP_EOL);
    }

    private function writeProductionEnvironmentExample(Filesystem $files, string $applicationPath): void
    {
        $contents = <<<'ENV'
APP_NAME="FIL Products Year-End Party"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://your-domain.example

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_cpanel_database
DB_USERNAME=your_cpanel_database_user
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_PATH=/
SESSION_DOMAIN=null

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
ENV;

        $files->put($applicationPath.'/.env.example', $contents.PHP_EOL);
    }

    private function createWritableDirectories(Filesystem $files, string $applicationPath): void
    {
        foreach ([
            'bootstrap/cache',
            'storage/app/private',
            'storage/app/public',
            'storage/framework/cache/data',
            'storage/framework/sessions',
            'storage/framework/views',
            'storage/framework/testing',
            'storage/logs',
        ] as $directory) {
            $files->ensureDirectoryExists($applicationPath.'/'.$directory);
        }
    }

    private function writeDeploymentInstructions(Filesystem $files, string $destination): void
    {
        $instructions = <<<'TXT'
CPANEL DEPLOYMENT

1. Select PHP 8.2 or newer for this subdomain in cPanel.
2. Upload the CONTENTS of this folder into the subdomain's public_html folder.
   The generated "laravel" directory must remain beside index.php.
3. In cPanel, create a MySQL database and database user, then grant the user
   all privileges on that database.
4. Open cPanel Terminal and run:

   cd ~/public_html/laravel
   cp .env.example .env

   Edit .env with your real APP_URL and cPanel database credentials. Keep
   APP_ENV=production and APP_DEBUG=false.
5. Generate a unique application key and run database migrations:

   php artisan key:generate
   php artisan migrate --force

6. Create an administrator account. The command prompts for a password:

   php artisan party:user admin@your-domain.example admin

   Do not run db:seed; it creates a development test account.
7. Ensure laravel/storage and laravel/bootstrap/cache are writable by the
   website's PHP process. Then cache the production configuration:

   php artisan optimize

The root .htaccess routes requests to Laravel and denies direct access to
the nested laravel directory. Do not remove either generated .htaccess file.
Never upload your local .env file or database backup.
TXT;

        $files->put($destination.'/CPANEL-INSTALL.txt', $instructions.PHP_EOL);
    }
}
