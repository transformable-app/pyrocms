<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$targets = [
    $root . '/vendor/anomaly',
];

$replacements = [
    'dispatch_now(' => 'dispatch_sync(',
    // PHP 8.4: avoid "optional parameter before required parameter" deprecation.
    'public function __construct(UrlGenerator $url = null, Factory $view)' => 'public function __construct(?UrlGenerator $url, Factory $view)',
    'public function __construct(HtmlBuilder $html, UrlGenerator $url, Factory $view, $csrfToken, Request $request = null)' => 'public function __construct(HtmlBuilder $html, UrlGenerator $url, Factory $view, $csrfToken, ?Request $request = null)',
];

foreach ($targets as $target) {
    if (!is_dir($target)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $path = $file->getPathname();

        // Streams compatibility changes are maintained in the local package.
        if (str_starts_with($path, $root . '/vendor/anomaly/streams-platform/')) {
            continue;
        }
        $contents = file_get_contents($path);

        if ($contents === false) {
            fwrite(STDERR, "Failed to read {$path}\n");
            exit(1);
        }

        $updated = str_replace(array_keys($replacements), array_values($replacements), $contents);

        if ($updated === $contents) {
            continue;
        }

        if (file_put_contents($path, $updated) === false) {
            fwrite(STDERR, "Failed to write {$path}\n");
            exit(1);
        }
    }
}

$helperPluginPath = $root . '/vendor/anomaly/helper-plugin/src/HelperPlugin.php';

if (is_file($helperPluginPath)) {
    $contents = file_get_contents($helperPluginPath);

    if ($contents === false) {
        fwrite(STDERR, "Failed to read {$helperPluginPath}\n");
        exit(1);
    }

    // Twig can request functions repeatedly. Keep the configured options intact.
    $methodStart = "public function getFunctions()\n    {";
    if (str_contains($contents, $methodStart)
        && str_contains($contents, 'array_walk(')
        && str_contains($contents, 'return $this->functions;')) {
        $updated = str_replace('$this->functions', '$functions', $contents);
        $updated = str_replace(
            $methodStart,
            "public function getFunctions()\n    {\n        \$functions = \$this->functions;\n",
            $updated
        );

        if (file_put_contents($helperPluginPath, $updated) === false) {
            fwrite(STDERR, "Failed to write {$helperPluginPath}\n");
            exit(1);
        }
    }
}

echo "Applied legacy Anomaly compatibility patches.\n";
