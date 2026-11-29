<?php

use App\Enums\StatLevel;
use App\Models\Starship;

test('values get a level for their color on the PADD', function (string $stat, int $value, ?StatLevel $level) {
    $starship = new Starship([$stat => $value]);

    expect($starship->statLevel($stat))->toBe($level);
})->with([
    'system 0' => ['engines', 0, StatLevel::Low],
    'system 6' => ['communications', 6, StatLevel::Low],
    'system 7' => ['weapons', 7, StatLevel::Medium],
    'system 9' => ['sensors', 9, StatLevel::Medium],
    'system 10' => ['structure', 10, StatLevel::High],
    'system 20' => ['computers', 20, StatLevel::High],
    'department 0' => ['command', 0, StatLevel::Low],
    'department 2' => ['medicine', 2, StatLevel::Low],
    'department 3' => ['science', 3, StatLevel::Medium],
    'department 4' => ['conn', 4, StatLevel::Medium],
    'department 5' => ['security', 5, StatLevel::High],
    'department 10' => ['engineering', 10, StatLevel::High],
    'scale' => ['scale', 10, null],
    'power' => ['power', 50, null],
    'shields' => ['shields', 0, null],
]);
