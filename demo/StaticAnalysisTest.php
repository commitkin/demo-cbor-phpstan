<?php declare(strict_types=1);

use Composer\InstalledVersions;
use PHPUnit\Framework\TestCase;

final class StaticAnalysisTest extends TestCase
{
    public function testCborFloatAnalysis(): void
    {
        $path = realpath(InstalledVersions::getInstallPath('phpstan/phpstan'));
        self::assertSame(getcwd() . '/vendor/phpstan/phpstan', $path);
        self::assertFileDoesNotExist("$path/phpstan.phar");
        $source = require "$path/vendor/composer/installed.php";
        $revision = trim(file_get_contents("$path/demo/upstream"));
        self::assertSame($revision, $source['root']['reference']);
        $deps = hash_file('sha256', "$path/demo/dependencies.tar.gz");
        self::assertSame('2c2a42cbd24fae51bb440949f8a909f70413daf1be94c9f0cf5cad8e6905d074', $deps);
        fwrite(STDERR, "phpstan-src=$revision runtime=$deps\n");
        fwrite(STDERR, "source manifest=" . hash_file('sha256', "$path/SHA256SUMS") . "\n");
        exec("cd " . escapeshellarg($path) . " && sha256sum -c SHA256SUMS >/dev/null && tar --no-same-owner -xzf demo/dependencies.tar.gz", $log, $status);
        self::assertSame(0, $status);

        require "$path/vendor/autoload.php";
        $type = (new ReflectionClass(PHPStan\Type\FloatType::class))->getFileName();
        self::assertSame("$path/src/Type/FloatType.php", $type);
        fwrite(STDERR, "PHPUnit loaded $type " . hash_file('sha256', $type) . "\n");

        $files = ['src/OtherObject/SinglePrecisionFloatObject.php', 'src/OtherObject/DoublePrecisionFloatObject.php'];
        foreach (['.ci-tools/phpstan.neon', '.ci-tools/phpstan-baseline.neon', ...$files] as $file) {
            fwrite(STDERR, $file . ' ' . hash_file('sha256', $file) . "\n");
        }

        $tmp = sys_get_temp_dir() . '/cbor-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($tmp));
        $command = ['php', '-d', 'auto_prepend_file=' . __DIR__ . '/observe.php', "$path/bin/phpstan",
            'analyse', '--error-format=github', '--configuration=.ci-tools/phpstan.neon', '--debug', ...$files];
        fwrite(STDERR, implode(' ', $command) . "\n");
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, null, ['TMPDIR' => $tmp] + getenv());
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $exit = proc_close($process);
        fwrite(STDERR, $output);
        foreach ($files as $file) {
            self::assertStringContainsString(getcwd() . "/$file\n", $output);
        }
        self::assertStringContainsString("CLI loaded $type ", $output);
        self::assertSame(0, $exit, implode("\n", preg_grep('/^::error /', explode("\n", $output))));
    }
}
