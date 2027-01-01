<?php

use Illuminate\Support\Facades\File;

test('every icon the page and the installed app ask for is there', function () {
    $this->withoutVite();

    preg_match_all('/<link rel="(?:manifest|icon|apple-touch-icon)" href="([^"]+)"/', $this->get('/')->getContent(), $links);
    $manifest = $this->get(route('manifest'))->assertOk()->json();
    $files = [...$links[1], ...array_column($manifest['icons'], 'src')];

    expect($files)->toHaveCount(8);

    foreach ($files as $file) {
        if (str_starts_with($file, '/site.webmanifest')) {
            continue;
        }

        expect(public_path(strtok($file, '?')))->toBeFile();
    }
});

test('the iPhone icon leaves its background to the phone, so it follows light and dark', function () {
    $icon = imagecreatefrompng(public_path('apple-touch-icon.png'));
    $seeThrough = fn (int $x, int $y): bool => imagecolorsforindex($icon, imagecolorat($icon, $x, $y))['alpha'] === 127;

    expect([imagesx($icon), imagesy($icon)])->toBe([180, 180])
        ->and($seeThrough(0, 0))->toBeTrue()
        ->and($seeThrough(90, 100))->toBeTrue()
        ->and($seeThrough(179, 179))->toBeTrue();
});

test('an iPhone does not zoom in on a field, and two fingers still zoom elsewhere', function () {
    $page = $this->withoutVite()->get('/login')->getContent();

    expect($page)
        ->toContain('content="width=device-width, initial-scale=1, viewport-fit=cover"')
        ->toContain("content += ', maximum-scale=1'")
        ->not->toContain('user-scalable');
});

test('every field in the app has text large enough for a phone', function () {
    $small = '/<(?:input|Input|textarea|ListboxFilter|PinInputSlot)\b(?:"[^"]*"|\'[^\']*\'|[^>"\'])*?\bclass="[^"]*(?<![\w:-])text-(?:xs|sm)\b/s';

    $files = collect(File::allFiles(resource_path('js')))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'vue')
        ->filter(fn (SplFileInfo $file): bool => preg_match($small, file_get_contents($file->getPathname())) === 1)
        ->map(fn (SplFileInfo $file): string => $file->getFilename());

    expect($files->values()->all())->toBe([]);
});
