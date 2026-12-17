<?php

declare(strict_types=1);

namespace Tests\Feature\Infrastructure;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeploymentLifecycleTest extends TestCase
{
    private string $tempBaseDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempBaseDir = sys_get_temp_dir().'/spinellanka_deploy_test_'.uniqid();
        mkdir($this->tempBaseDir, 0777, true);
        mkdir($this->tempBaseDir.'/shared', 0777, true);
        mkdir($this->tempBaseDir.'/shared/storage/app', 0777, true);
        mkdir($this->tempBaseDir.'/shared/storage/logs', 0777, true);
        mkdir($this->tempBaseDir.'/.incoming', 0777, true);
        file_put_contents($this->tempBaseDir.'/shared/.env', "APP_NAME=LankaRide\nAPP_ENV=testing\nAPP_KEY=base64:".base64_encode(random_bytes(32))."\n");
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempBaseDir);
        parent::tearDown();
    }

    public function test_checksum_failure_aborts_deployment_before_extraction(): void
    {
        $projectRoot = base_path();
        $archive = $this->tempBaseDir.'/.incoming/release.tar.gz';
        $checksum = $this->tempBaseDir.'/.incoming/release.tar.gz.sha256';

        // Create corrupt archive and checksum
        file_put_contents($archive, 'dummy-tarball-content');
        file_put_contents($checksum, "wronghash00000000000000000000000000000000000000000000000000000000  release.tar.gz\n");

        $cmd = sprintf(
            'bash %s/scripts/deploy-release --base-dir %s --release-id 20261123000001 --skip-migrations 2>&1',
            escapeshellarg($projectRoot),
            escapeshellarg($this->tempBaseDir)
        );

        exec($cmd, $output, $exitCode);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Checksum validation failed', implode("\n", $output));

        // Assert target release directory was never extracted
        $this->assertDirectoryDoesNotExist($this->tempBaseDir.'/releases/20261123000001');
    }

    public function test_concurrency_lock_prevents_simultaneous_deployments(): void
    {
        $projectRoot = base_path();
        $lockDir = $this->tempBaseDir.'/deploy.lock.d';
        mkdir($lockDir, 0777, true);
        file_put_contents($lockDir.'/pid', (string) getmypid());

        // Create dummy archive and checksum
        $archive = $this->tempBaseDir.'/.incoming/release.tar.gz';
        $checksum = $this->tempBaseDir.'/.incoming/release.tar.gz.sha256';
        file_put_contents($archive, 'dummy');
        file_put_contents($checksum, hash('sha256', 'dummy')."  release.tar.gz\n");

        $cmd = sprintf(
            'bash %s/scripts/deploy-release --base-dir %s --release-id 20261123000002 --skip-migrations 2>&1',
            escapeshellarg($projectRoot),
            escapeshellarg($this->tempBaseDir)
        );

        exec($cmd, $output, $exitCode);
        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('Another deployment or rollback is actively holding the lock', implode("\n", $output));

        @unlink($lockDir.'/pid');
        @rmdir($lockDir);
    }

    public function test_atomic_activation_and_rollback_rehearsal(): void
    {
        $projectRoot = base_path();

        // 1. Package a real minimal test release
        $distDir = $this->tempBaseDir.'/dist';
        exec(sprintf(
            'bash %s/scripts/package-release --output-dir %s --skip-build 2>&1',
            escapeshellarg($projectRoot),
            escapeshellarg($distDir)
        ), $pkgOutput, $pkgCode);
        $this->assertSame(0, $pkgCode, implode("\n", $pkgOutput));

        $archive = $distDir.'/release.tar.gz';
        $checksum = $distDir.'/release.tar.gz.sha256';

        // 2. Deploy Release 1
        copy($archive, $this->tempBaseDir.'/.incoming/release.tar.gz');
        copy($checksum, $this->tempBaseDir.'/.incoming/release.tar.gz.sha256');

        $deploy1Cmd = sprintf(
            'bash %s/scripts/deploy-release --base-dir %s --release-id 20261123100001 --skip-migrations 2>&1',
            escapeshellarg($projectRoot),
            escapeshellarg($this->tempBaseDir)
        );
        exec($deploy1Cmd, $d1Out, $d1Code);
        $this->assertSame(0, $d1Code, implode("\n", $d1Out));

        $this->assertFileExists($this->tempBaseDir.'/current');
        $this->assertSame(
            realpath($this->tempBaseDir.'/releases/20261123100001'),
            realpath($this->tempBaseDir.'/current')
        );

        // Verify shared links
        $this->assertFileExists($this->tempBaseDir.'/current/.env');
        $this->assertFileExists($this->tempBaseDir.'/current/storage/app');
        $this->assertFileExists($this->tempBaseDir.'/current/storage/logs');
        $this->assertDirectoryExists($this->tempBaseDir.'/current/storage/framework/views');

        // 3. Deploy Release 2
        copy($archive, $this->tempBaseDir.'/.incoming/release.tar.gz');
        copy($checksum, $this->tempBaseDir.'/.incoming/release.tar.gz.sha256');

        $deploy2Cmd = sprintf(
            'bash %s/scripts/deploy-release --base-dir %s --release-id 20261123100002 --skip-migrations 2>&1',
            escapeshellarg($projectRoot),
            escapeshellarg($this->tempBaseDir)
        );
        exec($deploy2Cmd, $d2Out, $d2Code);
        $this->assertSame(0, $d2Code, implode("\n", $d2Out));

        clearstatcache(true);
        $this->assertSame(
            realpath($this->tempBaseDir.'/releases/20261123100002'),
            realpath($this->tempBaseDir.'/current')
        );

        // 4. Rehearse Rollback to Release 1
        $rollbackCmd = sprintf(
            'bash %s/scripts/rollback-release --base-dir %s 2>&1',
            escapeshellarg($projectRoot),
            escapeshellarg($this->tempBaseDir)
        );
        exec($rollbackCmd, $rbOut, $rbCode);
        $this->assertSame(0, $rbCode, implode("\n", $rbOut));

        clearstatcache(true);
        $this->assertSame(
            realpath($this->tempBaseDir.'/releases/20261123100001'),
            realpath($this->tempBaseDir.'/current')
        );
    }

    public function test_cron_activator_verifies_checksum_activates_release_and_writes_result(): void
    {
        $projectRoot = base_path();
        $distDir = $this->tempBaseDir.'/dist';

        exec(sprintf(
            'bash %s/scripts/package-release --output-dir %s --skip-build 2>&1',
            escapeshellarg($projectRoot),
            escapeshellarg($distDir)
        ), $pkgOutput, $pkgCode);
        $this->assertSame(0, $pkgCode, implode("\n", $pkgOutput));

        // 1. No-op cleanly when deploy-request.json does not exist
        exec(sprintf(
            '%s %s/scripts/deploy-activate.php --base-dir=%s --skip-artisan 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($projectRoot),
            escapeshellarg($this->tempBaseDir)
        ), $noopOut, $noopCode);
        $this->assertSame(0, $noopCode);

        // 2. Reject corrupt checksum and write error result
        file_put_contents($this->tempBaseDir.'/.incoming/release.tar.gz', 'corrupted');
        file_put_contents($this->tempBaseDir.'/.incoming/release.tar.gz.sha256', str_repeat('a', 64)."  release.tar.gz\n");
        file_put_contents($this->tempBaseDir.'/.incoming/deploy-request.json', json_encode([
            'release_id' => 'badchecksum001',
            'target_environment' => 'staging',
        ]));

        exec(sprintf(
            '%s %s/scripts/deploy-activate.php --base-dir=%s --skip-artisan 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($projectRoot),
            escapeshellarg($this->tempBaseDir)
        ), $failOut, $failCode);
        $this->assertSame(1, $failCode);
        $failResult = json_decode((string) file_get_contents($this->tempBaseDir.'/.incoming/deploy-result-badchecksum001.json'), true);
        $this->assertSame('error', $failResult['status']);
        $this->assertDirectoryDoesNotExist($this->tempBaseDir.'/releases/badchecksum001');

        // 3. Valid archive + checksum activates release cleanly
        copy($distDir.'/release.tar.gz', $this->tempBaseDir.'/.incoming/release.tar.gz');
        copy($distDir.'/release.tar.gz.sha256', $this->tempBaseDir.'/.incoming/release.tar.gz.sha256');
        file_put_contents($this->tempBaseDir.'/.incoming/deploy-request.json', json_encode([
            'release_id' => 'validrel000001',
            'target_environment' => 'staging',
        ]));

        exec(sprintf(
            '%s %s/scripts/deploy-activate.php --base-dir=%s --skip-artisan 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($projectRoot),
            escapeshellarg($this->tempBaseDir)
        ), $okOut, $okCode);
        $this->assertSame(0, $okCode, implode("\n", $okOut));

        $okResult = json_decode((string) file_get_contents($this->tempBaseDir.'/.incoming/deploy-result-validrel000001.json'), true);
        $this->assertSame('ok', $okResult['status']);
        $this->assertFileDoesNotExist($this->tempBaseDir.'/.incoming/deploy-request.json');
        $this->assertSame(
            realpath($this->tempBaseDir.'/releases/validrel000001'),
            realpath($this->tempBaseDir.'/current')
        );
    }

    public function test_staging_workflow_declares_its_target_environment(): void
    {
        $workflow = (string) file_get_contents(base_path('.github/workflows/deploy.yml'));

        $this->assertStringContainsString('"target_environment":"staging"', $workflow);
    }

    public static function deploymentTargets(): array
    {
        return [['staging'], ['production']];
    }

    #[DataProvider('deploymentTargets')]
    public function test_only_staging_activation_seeds_demo_fixtures(string $target): void
    {
        $projectRoot = base_path();
        $releaseId = 'stagingfixtures001';
        file_put_contents(
            $this->tempBaseDir.'/shared/.env',
            str_replace('APP_ENV=testing', 'APP_ENV=production', (string) file_get_contents($this->tempBaseDir.'/shared/.env')),
        );
        $this->prepareCronRelease($releaseId, $target);

        $commandLog = $this->tempBaseDir.'/artisan-commands.log';
        $fakePhp = $this->tempBaseDir.'/fake-php';
        $fakePhpScript = <<<'SH'
#!/bin/sh
printf '%s\n' "$*" >> __COMMAND_LOG__
if [ "$2" = "env" ] && [ "$3" = "--no-ansi" ]; then
  environment=""
  while IFS='=' read -r key value; do
    if [ "$key" = "APP_ENV" ]; then
      environment="$value"
    fi
  done < "$(dirname "$1")/.env"
  printf 'Current application environment: [%s]\n' "$environment"
fi
exit 0
SH;
        file_put_contents($fakePhp, str_replace('__COMMAND_LOG__', escapeshellarg($commandLog), $fakePhpScript));
        chmod($fakePhp, 0755);

        exec(sprintf(
            '%s %s/scripts/deploy-activate.php --base-dir=%s --php-bin=%s 2>&1',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($projectRoot),
            escapeshellarg($this->tempBaseDir),
            escapeshellarg($fakePhp),
        ), $output, $exitCode);

        $this->assertSame(0, $exitCode, implode("\n", $output));
        $result = json_decode((string) file_get_contents($this->tempBaseDir."/.incoming/deploy-result-$releaseId.json"), true);
        $this->assertSame('ok', $result['status']);
        $this->assertStringContainsString("APP_ENV=$target", (string) file_get_contents($this->tempBaseDir.'/shared/.env'));
        $this->assertFileExists($this->tempBaseDir.'/current');

        $commands = (string) file_get_contents($commandLog);
        $this->assertStringContainsString('env --no-ansi', $commands);
        $this->assertStringContainsString('migrate --force', $commands);
        $this->assertStringContainsString('db:seed --class=RoleAndPermissionSeeder --force', $commands);
        $this->assertSame($target === 'staging', str_contains($commands, 'StagingSyntheticFixturesSeeder'));
    }

    private function prepareCronRelease(string $releaseId, string $targetEnvironment): void
    {
        $sourceDir = $this->tempBaseDir.'/cron-release-source';
        mkdir($sourceDir, 0777, true);
        file_put_contents($sourceDir.'/artisan', "#!/usr/bin/env php\n");

        $archive = $this->tempBaseDir.'/.incoming/release.tar.gz';
        exec(sprintf(
            'tar -czf %s -C %s . 2>&1',
            escapeshellarg($archive),
            escapeshellarg($sourceDir),
        ), $output, $exitCode);
        $this->assertSame(0, $exitCode, implode("\n", $output));

        file_put_contents(
            $this->tempBaseDir.'/.incoming/release.tar.gz.sha256',
            hash_file('sha256', $archive)."  release.tar.gz\n",
        );
        file_put_contents(
            $this->tempBaseDir.'/.incoming/deploy-request.json',
            json_encode([
                'release_id' => $releaseId,
                'target_environment' => $targetEnvironment,
            ]),
        );
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = "$dir/$file";
            is_dir($path) ? $this->removeDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
