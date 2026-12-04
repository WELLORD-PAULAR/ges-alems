<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The mother tongue, religion and indigenous group lists from the old AMS.
 *
 * Rows keep their legacy ids (the enrollment forms and the legacy importer both
 * rely on them), and `legacy_key` holds the same value. Safe to re-run: a row
 * that already exists is updated in place, never duplicated.
 */
class LookupSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<string, list<array{0: int, 1: string}>> $lists */
        $lists = require database_path('seeders/data/lookups.php');
        $now = now();

        foreach ($lists as $table => $rows) {
            $records = array_map(fn (array $row): array => [
                'id' => $row[0],
                'name' => $row[1],
                'legacy_key' => (string) $row[0],
                'created_at' => $now,
                'updated_at' => $now,
            ], $rows);

            foreach (array_chunk($records, 100) as $chunk) {
                DB::table($table)->upsert($chunk, ['id'], ['name', 'legacy_key', 'updated_at']);
            }
        }
    }
}
