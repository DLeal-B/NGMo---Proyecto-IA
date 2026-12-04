<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PDO;
use RuntimeException;

class ImportLegacySqlite extends Command
{
    protected $signature = 'ngmo:import-sqlite {path? : Path to the previous SQLite database}';

    protected $description = 'Import NGMo users, incidents, people and sessions from the legacy SQLite database';

    public function handle(): int
    {
        $path = $this->argument('path') ?? env(
            'LEGACY_SQLITE_PATH',
            database_path('legacy-ngmo.sqlite'),
        );
        if (! str_starts_with($path, DIRECTORY_SEPARATOR)
            && ! preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
            $path = base_path($path);
        }

        if (! is_file($path)) {
            $this->error("No existe la base SQLite: {$path}");

            return self::FAILURE;
        }

        $source = new PDO('sqlite:'.$path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $tables = [
            ['source' => 'Users', 'target' => 'Users', 'key' => 'IdUser'],
            ['source' => 'Delincuentes', 'target' => 'Delincuentes', 'key' => 'IdDelincuent'],
            ['source' => 'Avisos', 'target' => 'Avisos', 'key' => 'IdAvisos'],
            ['source' => 'Sessions', 'target' => 'NgmoSessions', 'key' => 'Id'],
        ];
        $counts = [];

        DB::transaction(function () use ($source, $tables, &$counts): void {
            foreach ($tables as $table) {
                $rows = $source->query('SELECT * FROM "'.$table['source'].'" ORDER BY "'.$table['key'].'"')
                    ->fetchAll();
                $counts[$table['source']] = ['imported' => 0, 'unchanged' => 0];

                foreach ($rows as $row) {
                    $legacyPassword = $table['source'] === 'Users' ? $row['Contrasenya'] : null;
                    if ($table['source'] === 'Users') {
                        $row['Contrasenya'] = Hash::make($row['Contrasenya']);
                    }
                    foreach (['FechaCreacion', 'CreatedAt'] as $dateColumn) {
                        if (isset($row[$dateColumn])) {
                            $row[$dateColumn] = Carbon::parse($row[$dateColumn])
                                ->utc()
                                ->format('Y-m-d H:i:s');
                        }
                    }
                    $existing = DB::table($table['target'])
                        ->where($table['key'], $row[$table['key']])
                        ->first();

                    if ($existing) {
                        if (! $this->sameRow($table['source'], $row, (array) $existing, $legacyPassword)) {
                            throw new RuntimeException(
                                "Conflicto en {$table['target']} con ID {$row[$table['key']]}; no se han sobrescrito datos.",
                            );
                        }
                        $counts[$table['source']]['unchanged']++;

                        continue;
                    }

                    DB::table($table['target'])->insert($row);
                    $counts[$table['source']]['imported']++;
                }
            }
        });

        foreach ($counts as $table => $count) {
            $this->info(sprintf(
                '%s: %d importados, %d ya existentes',
                $table,
                $count['imported'],
                $count['unchanged'],
            ));
        }

        return self::SUCCESS;
    }

    private function sameRow(string $sourceTable, array $legacy, array $current, ?string $legacyPassword): bool
    {
        foreach ($legacy as $column => $value) {
            if ($sourceTable === 'Users' && $column === 'Contrasenya') {
                if (! Hash::check((string) $legacyPassword, (string) $current[$column])
                    && ! hash_equals((string) $legacyPassword, (string) $current[$column])) {
                    return false;
                }

                continue;
            }

            if (in_array($column, ['Verificado', 'IdUser', 'IdDelincuent', 'IdAvisos', 'Id'], true)) {
                if ((int) $value !== (int) $current[$column]) {
                    return false;
                }

                continue;
            }

            if (in_array($column, ['Latitude', 'Longitude'], true)) {
                if ((float) $value !== (float) $current[$column]) {
                    return false;
                }

                continue;
            }

            if ((string) $value !== (string) $current[$column]) {
                return false;
            }
        }

        return true;
    }
}
