<?php declare(strict_types=1);

register_shutdown_function(static function (): void {
    foreach (get_included_files() as $file) {
        if (in_array(basename($file), ['phpstan', 'FloatType.php', 'FloatClassFunctionTypeSpecifyingExtension.php'], true)) {
            fwrite(STDERR, "CLI loaded $file " . hash_file('sha256', $file) . "\n");
        }
    }
});
