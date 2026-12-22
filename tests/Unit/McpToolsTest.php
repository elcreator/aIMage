<?php

/**
 * eMCP and Laravel MCP are not installed here, so the protocol wiring of the
 * tools is pinned by reading the sources.
 */

/** @return array<string, string> tool class => source */
function aimageMcpSources(): array
{
    $out = [];

    foreach (glob(dirname(__DIR__, 2) . '/src/Mcp/Tools/*.php') ?: [] as $file) {
        $out[basename($file, '.php')] = (string) file_get_contents($file);
    }

    return $out;
}

const AIMAGE_MCP_READS = ['EstimateTool', 'FileInfoTool', 'FilesTool', 'JobShowTool', 'JobsTool', 'ModelsTool'];

it('registers every tool class', function () {
    $provider = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Mcp/ToolProvider.php');

    expect(aimageMcpSources())->toHaveCount(11);

    foreach (array_keys(aimageMcpSources()) as $class) {
        expect($provider)->toContain($class . '::class');
    }
});

it('marks a tool either as a write or as read-only', function () {
    foreach (aimageMcpSources() as $class => $code) {
        $read = in_array($class, AIMAGE_MCP_READS, true);

        expect(str_contains($code, "\n#[IsReadOnly]\n") && str_contains($code, 'use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;'))->toBe($read, $class)
            ->and(str_contains($code, ' implements WritesSite'))->toBe(!$read, $class);
    }
});

it('hides the tools from managers without the aimage permission', function () {
    $base = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Mcp/WorkbenchTool.php');

    expect($base)->toContain('use EvolutionCMS\eMCP\Contracts\RequiresPermission;')
        ->toContain('extends Tool implements RequiresPermission')
        ->toContain('return Actor::PERMISSION;');

    foreach (aimageMcpSources() as $class => $code) {
        expect(str_contains($code, 'extends WorkbenchTool'))->toBeTrue($class);
    }
});
