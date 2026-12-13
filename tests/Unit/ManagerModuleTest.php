<?php

use Elcreator\aIMage\aIMageServiceProvider;

test('the module registers an image icon from the available Evo icon set', function (bool $tabler, bool $photoAi, string $icon) {
    $stylesheet = EVO_BASE_PATH . 'manager/media/style/common/icons/manager-icons.css';
    if ($tabler) {
        aimageEnsureDir(dirname($stylesheet));
        file_put_contents($stylesheet, '.evo-icon-file-type-jpg {}');
    }
    $svgDir = EVO_BASE_PATH . 'tabler-svg';
    aimageEnsureDir($svgDir);
    if ($photoAi) {
        file_put_contents($svgDir . '/photo-ai.svg', '<svg/>');
    }

    try {
        $app = new class {
            public array $module = [];

            public function registerRoutingModule(string $name, string $file, string $icon): void
            {
                $this->module = [$name, realpath($file), $icon];
            }
        };
        $provider = new class($app, $svgDir) extends aIMageServiceProvider {
            public function __construct($app, private string $svgDir)
            {
                parent::__construct($app);
            }

            public function registerManagerModule(): void
            {
                parent::registerManagerModule();
            }

            protected function tablerSvgDir(): ?string
            {
                return $this->svgDir;
            }
        };

        $provider->registerManagerModule();

        expect($app->module)->toBe([
            aIMageServiceProvider::MODULE_NAME,
            realpath(dirname(__DIR__, 2) . '/src/Http/routes.php'),
            $icon,
        ]);
    } finally {
        if ($tabler) {
            unlink($stylesheet);
        }
        if ($photoAi) {
            unlink($svgDir . '/photo-ai.svg');
        }
    }
})->with([
    'Evo 3.5' => [false, false, 'fa fa-file-image-o'],
    'Evo with Tabler' => [true, false, 'evo-icon evo-icon-file-type-jpg'],
    'Tabler set with photo-ai' => [true, true, 'tabler-photo-ai'],
]);
