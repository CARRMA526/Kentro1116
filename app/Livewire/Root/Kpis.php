<?php

namespace App\Livewire\Root;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use App\Models\Test as TestModel;
use App\Models\TestStatus;
use Livewire\Component;

class Kpis extends Component
{
    public array $topTables = [];           // 1) Top 15 tablas por cantidad de filas (estimada/real)
    public array $storageUsage = [];        // 2) Uso de storage (por disco/carpeta)
    public array $usersPerDay = [];         // 3) Usuarios por día (últimos 60)
    public array $topLogErrors = [];        // 4) Principales errores (logs)
    public array $extras = [];              // 5) Otros KPIs útiles

    public function mount(): void
    {
        $ttl = now()->addMinutes(10);

        $this->topTables   = Cache::remember('kpis:topTables', $ttl, fn () => $this->queryTopTables());
        $this->storageUsage= Cache::remember('kpis:storageUsage', $ttl, fn () => $this->calcStorageUsage());
        $this->usersPerDay = Cache::remember('kpis:usersPerDay', $ttl, fn () => $this->queryUsersPerDay());
        $this->topLogErrors= Cache::remember('kpis:topLogErrors', $ttl, fn () => $this->parseTopErrors());
        $this->extras      = Cache::remember('kpis:extras', $ttl, fn () => $this->extraKpis());
    }

    // 1) Top 15 tablas por cantidad de filas
    protected function queryTopTables(): array
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            $rows = DB::select("
                SELECT relname AS table_name, n_live_tup::bigint AS row_estimate
                FROM pg_stat_user_tables
                ORDER BY n_live_tup DESC
                LIMIT 15
            ");
            return array_map(fn($r) => ['table' => $r->table_name, 'rows' => (int)$r->row_estimate], $rows);
        }

        // MySQL/MariaDB (table_rows puede ser estimado en InnoDB)
        if (in_array($driver, ['mysql','mariadb'])) {
            $db = DB::getDatabaseName();
            $rows = DB::select("
                SELECT table_name, table_rows
                FROM information_schema.tables
                WHERE table_schema = ?
                ORDER BY table_rows DESC
                LIMIT 15
            ", [$db]);
            return array_map(fn($r) => ['table' => $r->table_name, 'rows' => (int)$r->table_rows], $rows);
        }

        // Fallback genérico (cuenta real; OJO: costoso si hay tablas enormes)
        $tables = collect(DB::select("SHOW TABLES"))->flatten();
        return $tables->map(function ($t) {
            try { $c = DB::table($t)->count(); } catch (\Throwable $e) { $c = 0; }
            return ['table' => $t, 'rows' => (int)$c];
        })->sortByDesc('rows')->take(15)->values()->all();
    }

    // 2) Peso de carpeta (disco 'public' y cualquier otra que uses)
    protected function calcStorageUsage(): array
    {
        // Ajusta estos paths/discos a tu proyecto
        $disks = [
            ['disk' => 'public', 'path' => '/'],                // storage/app/public
            // ['disk' => 's3', 'path' => 'uploads/'],          // ejemplo S3
        ];

        $out = [];
        foreach ($disks as $d) {
            $disk = $d['disk']; $path = $d['path'];
            $bytes = 0;

            // S3 → sumar tamaños con listAllFiles; Filesystem s3 soporta size() por objeto
            if ($disk === 's3') {
                foreach (Storage::disk('s3')->allFiles($path) as $file) {
                    $bytes += Storage::disk('s3')->size($file);
                }
            } else {
                foreach (Storage::disk($disk)->allFiles($path) as $file) {
                    // Ignora thumbs/temporal si aplica
                    if (Str::contains($file, ['/tmp/', '/temp/'])) continue;
                    $bytes += Storage::disk($disk)->size($file);
                }
            }

            $out[] = [
                'disk'  => $disk,
                'path'  => $path,
                'bytes' => $bytes,
                'human' => $this->humanBytes($bytes),
            ];
        }

        return $out;
    }

    protected function humanBytes(int $b): string
    {
        $u = ['B','KB','MB','GB','TB']; $i = 0;
        while ($b >= 1024 && $i < count($u)-1) { $b /= 1024; $i++; }
        return number_format($b, 2) . ' ' . $u[$i];
    }

    // 3) Usuarios por día (últimos 60 días)
    protected function queryUsersPerDay(): array
    {
        $rows = DB::table('users')
            ->selectRaw(DB::getDriverName()==='pgsql'
                ? "DATE(created_at) as d, COUNT(*) as c"
                : "DATE(created_at) as d, COUNT(*) as c")
            ->where('created_at', '>=', now()->subDays(60))
            ->groupBy('d')
            ->orderBy('d')
            ->get();

        $labels = [];
        $data   = [];
        foreach ($rows as $r) {
            $labels[] = (string)$r->d;
            $data[]   = (int)$r->c;
        }

        return compact('labels','data');
    }

    // 4) Top errores desde logs (últimos 5 archivos)
    protected function parseTopErrors(): array
    {
        $dir = storage_path('logs');
        $files = collect(glob($dir . '/laravel*.log'))
            ->sortDesc()
            ->take(5)
            ->values()
            ->all();

        $counts = [];
        foreach ($files as $f) {
            try {
                $handle = fopen($f, 'r');
                if (!$handle) continue;

                while (($line = fgets($handle)) !== false) {
                    // Formato típico: [2025-01-01 12:00:00] local.ERROR: Mensaje...
                    if (preg_match('/\.(ERROR|CRITICAL|ALERT|EMERGENCY):\s(.+)/', $line, $m)) {
                        $msg = trim($m[2]);
                        // Normaliza mensaje (quita "in /path.php:123" y context JSON)
                        $msg = preg_replace('/\s+in\s+[^:]+:\d+$/', '', $msg);
                        $msg = preg_replace('/\s+\{.*$/', '', $msg);
                        $key = Str::limit($msg, 160, '…');
                        $counts[$key] = ($counts[$key] ?? 0) + 1;
                    }
                }
                fclose($handle);
            } catch (\Throwable $e) {}
        }

        arsort($counts);
        $top = array_slice($counts, 0, 10, true);

        $out = [];
        foreach ($top as $msg => $n) {
            $out[] = ['message' => $msg, 'count' => $n];
        }
        return $out;
    }

    // 5) Extras útiles
    protected function extraKpis(): array
{
    // nombres de tablas reales a partir de los modelos
    $testsTable       = (new TestModel)->getTable();        // evita 'tests' hardcodeado
    $statusesTable    = (new TestStatus)->getTable();

    // defaults seguros
    $out = [
        'open_tests'      => 0,
        'closed_last_7'   => 0,
        'avg_close_hours' => 0,
        'failed_jobs'     => 0,
        'queued_jobs'     => 0,
    ];

    // si faltan tablas, salimos con defaults
    if (!Schema::hasTable($testsTable) || !Schema::hasTable($statusesTable)) {
        // aún así intentamos jobs si existen
        $out['failed_jobs'] = Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : 0;
        $out['queued_jobs'] = Schema::hasTable('jobs')        ? (int) DB::table('jobs')->count()        : 0;
        return $out;
    }

    // id del estado "creado" (ajusta si tu clave es otra)
    $openStatusId = DB::table($statusesTable)
        ->whereRaw('LOWER(name) = ?', ['creado'])
        ->value('id');

    // 1) pruebas abiertas
    $out['open_tests'] = $openStatusId
        ? (int) DB::table($testsTable)->where('test_status_id', $openStatusId)->count()
        : 0;

    // 2) cerradas en últimos 7 días
    $out['closed_last_7'] = (int) DB::table($testsTable)
        ->whereNotNull('closed_at')
        ->where('closed_at', '>=', now()->subDays(7))
        ->count();

    // 3) tiempo medio de cierre (horas) cross-DB
    $driver = DB::getDriverName();
    if ($driver === 'pgsql') {
        $avg = DB::table($testsTable)
            ->whereNotNull('closed_at')
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (closed_at - opened_at))/3600) AS h')
            ->value('h');
    } else { // mysql/mariadb
        $avg = DB::table($testsTable)
            ->whereNotNull('closed_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, opened_at, closed_at))/3600 AS h')
            ->value('h');
    }
    $out['avg_close_hours'] = (int) max(0, round((float) $avg));

    // 4) jobs (si existen las tablas)
    $out['failed_jobs'] = Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : 0;
    $out['queued_jobs'] = Schema::hasTable('jobs')        ? (int) DB::table('jobs')->count()        : 0;

    return $out;
}

    public function render()
    {
        return view('livewire.root.kpis');
    }
}
