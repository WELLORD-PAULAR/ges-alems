<?php

use Database\Seeders\LookupSeeder;
use Illuminate\Support\Facades\DB;

it('seeds every legacy lookup row under its original id', function () {
    $this->seed(LookupSeeder::class);

    expect(DB::table('mother_tongues')->count())->toBe(199)
        ->and(DB::table('religions')->count())->toBe(11)
        ->and(DB::table('indigenous_groups')->count())->toBe(173)
        ->and(DB::table('religions')->where('id', 5)->value('name'))->toBe('Islam')
        ->and(DB::table('mother_tongues')->where('id', 94)->value('name'))->toBe('Iloko')
        ->and(DB::table('indigenous_groups')->where('id', 157)->value('name'))->toBe("Tao't bato/Taut-Bato/Ken-ey")
        ->and(DB::table('indigenous_groups')->where('id', 157)->value('legacy_key'))->toBe('157');
});

it('can run twice without duplicating rows and puts a changed name back', function () {
    $this->seed(LookupSeeder::class);

    DB::table('religions')->where('id', 5)->update(['name' => 'Changed by hand']);

    $this->seed(LookupSeeder::class);

    expect(DB::table('religions')->count())->toBe(11)
        ->and(DB::table('religions')->where('id', 5)->value('name'))->toBe('Islam');
});

it('keeps the ids the legacy gaps left behind', function () {
    $this->seed(LookupSeeder::class);

    expect(DB::table('mother_tongues')->where('id', 8)->exists())->toBeFalse()
        ->and(DB::table('mother_tongues')->where('id', 7)->value('name'))->toBe('Kankanaey')
        ->and(DB::table('mother_tongues')->where('id', 9)->value('name'))->toBe('Agta, Alabat Island');
});
