<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

test('every icon used in blade is registered in app.js', function () {
    $script = File::get(resource_path('js/app.js'));
    $registered = Str::between($script, 'icons: {', '},');

    $used = collect(File::allFiles(resource_path('views')))
        ->flatMap(fn ($file) => Str::matchAll('/(?:data-lucide|\bicon)="([a-z0-9-]+)"/', $file->getContents()))
        ->unique()
        ->values();

    expect($used->count())->toBeGreaterThan(20);

    foreach ($used as $icon) {
        // trash-2 menjadi Trash2
        expect($registered)->toMatch('/\b'.Str::studly($icon).',/');
    }
});
