<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$files = [];
foreach (['_build', 'core', 'assets', 'tests'] as $directory) {
    $path = $root . '/' . $directory;
    if (!is_dir($path)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}
sort($files, SORT_STRING);
foreach ($files as $file) {
    exec(PHP_BINARY . ' -l ' . escapeshellarg($file), $output, $exit);
    if ($exit !== 0) {
        echo "Lint failed: {$file}\n";
        exit(1);
    }
}

$manager = (string) file_get_contents($root . '/assets/components/vedismm/js/mgr/vedismm.js');
$connectorPath = $root . '/assets/components/vedismm/connector.php';
$connector = is_file($connectorPath) ? (string) file_get_contents($connectorPath) : '';
$processor = (string) file_get_contents($root . '/core/components/vedismm/processors/submit.class.php');
$plugin = (string) file_get_contents($root . '/core/components/vedismm/elements/plugins/vedismm.plugin.php');
$draftInput = (string) file_get_contents($root . '/core/components/vedismm/src/Domain/DraftInput.php');
$mapper = (string) file_get_contents($root . '/core/components/vedismm/src/Service/ContentMapper.php');
$englishLexicon = (string) file_get_contents($root . '/core/components/vedismm/lexicon/en/default.inc.php');
$russianLexicon = (string) file_get_contents($root . '/core/components/vedismm/lexicon/ru/default.inc.php');
$englishGuide = (string) file_get_contents($root . '/docs/en/guide.md');
$russianGuide = (string) file_get_contents($root . '/docs/ru/guide.md');

$contractChecks = [
    'native MODX manager shortening checkbox' => str_contains($manager, "xtype: 'xcheckbox'") && str_contains($manager, "name: 'tracking[shorten_links]'"),
    'native MODX manager source checkbox' => str_contains($manager, "name: 'tracking[add_source]'") && str_contains($manager, "inputValue: '1'"),
    'accessible descriptions' => str_contains($manager, 'aria-describedby') && str_contains($manager, 'vedismm-add-source-help'),
    'client-side dependency' => str_contains($manager, 'setDisabled(!checked)') && str_contains($manager, 'setValue(false)'),
    'native manager request injects MODAUTH' => str_contains($manager, 'MODx.Ajax.request') && !str_contains($manager, 'fetch('),
    'native connector validates MODAUTH' => str_contains($connector, 'MODX_CONNECTORS_PATH') && !str_contains($connector, "MODX_REQP', false"),
    'manager config uses packaged root assets connector URL' => str_contains($plugin, "getOption('assets_url') . 'components/vedismm/connector.php'") && !str_contains($plugin, "getOption('manager_url') . 'assets/components/vedismm/connector.php'"),
    'processor relies on connector CSRF and maps tracking' => !str_contains($processor, 'csrf_token') && str_contains($processor, "getProperty('tracking'"),
    'manager submits the routed and editorial actions separately' => str_contains($manager, "action: 'submit'") && str_contains($manager, 'publish_action'),
    'manager controls mount on the resource form' => str_contains($manager, "Ext.ComponentMgr.onAvailable('modx-resource-main-right'") && str_contains($manager, 'column.add('),
    'nested tracking request shape' => str_contains($draftInput, "'tracking'"),
    'strict MODX value normalization' => str_contains($mapper, "=== '1'"),
    'English tracking lexicon' => str_contains($englishLexicon, 'vedismm.shorten_links') && str_contains($englishLexicon, 'vedismm.add_source'),
    'Russian tracking lexicon' => str_contains($russianLexicon, 'Сокращать ссылки') && str_contains($russianLexicon, 'Добавлять источник площадки'),
    'English exact UTM docs' => str_contains($englishGuide, 'utm_source') && str_contains($englishGuide, 'utm_term'),
    'Russian exact UTM docs' => str_contains($russianGuide, 'utm_source') && str_contains($russianGuide, 'utm_term'),
    'no plugin URL rewriting' => !str_contains($mapper, 'go.vedismm.ru'),
    'no generated-link state' => !str_contains($manager . $processor . $draftInput . $mapper, 'generated_link'),
];

foreach ($contractChecks as $name => $passed) {
    if (!$passed) {
        echo "Static contract check failed: {$name}\n";
        exit(1);
    }
}
echo 'Static analysis checked ' . count($files) . " PHP files.\n";
