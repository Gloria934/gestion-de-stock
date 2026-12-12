<?php

namespace Tests\Concurrency;

use App\Models\Article;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\Store;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConcurrentSupplyTest extends TestCase
{
    public function test_two_concurrent_supplies_create_only_one_stock_row(): void
    {
        $projectRoot = dirname(__DIR__, 2);

        // Créer une base SQLite temporaire.
        $dbPath = tempnam(sys_get_temp_dir(), 'stock-supply-');

        $readyA = $dbPath . '-ready-a';
        $readyB = $dbPath . '-ready-b';
        $release = $dbPath . '-release';

        $processes = [];

        // Conserver la configuration initiale.
        $originalDatabase = config('database.connections.sqlite');

        try {
            // Configurer SQLite pour le test.
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => $dbPath,
                'database.connections.sqlite.busy_timeout' => 5000,
                'database.connections.sqlite.journal_mode' => 'WAL',
                'database.connections.sqlite.synchronous' => 'FULL',
                'database.connections.sqlite.transaction_mode' => 'IMMEDIATE',
            ]);

            DB::purge('sqlite');

            // Créer les tables.
            Artisan::call('migrate:fresh', ['--force' => true]);

            // Créer le magasin et l'article.
            $store = Store::factory()->create();
            $article = Article::factory()->create();

            // Aucune ligne de stock ne doit exister.
            $this->assertSame(
                0,
                Stock::query()
                    ->where('store_id', $store->id)
                    ->where('article_id', $article->id)
                    ->count()
            );

            // Fermer la connexion avant de lancer les workers.
            DB::disconnect('sqlite');

            $worker = $projectRoot
                . '/tests/Concurrency/stock_operation_worker.php';

            // Deux approvisionnements de 10 unités.
            $commandA = [
                PHP_BINARY,
                $worker,
                'supply',
                $dbPath,
                (string) $store->id,
                (string) $article->id,
                '0',
                '10',
                $readyA,
                $release,
            ];

            $commandB = [
                PHP_BINARY,
                $worker,
                'supply',
                $dbPath,
                (string) $store->id,
                (string) $article->id,
                '0',
                '10',
                $readyB,
                $release,
            ];

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            // Lancer les deux processus.
            foreach ([$commandA, $commandB] as $command) {
                $pipes = [];

                $process = proc_open(
                    $command,
                    $descriptors,
                    $pipes,
                    $projectRoot
                );

                $this->assertIsResource(
                    $process,
                    'Impossible de lancer un processus PHP.'
                );

                fclose($pipes[0]);

                $processes[] = [
                    'process' => $process,
                    'stdout' => $pipes[1],
                    'stderr' => $pipes[2],
                ];
            }

            // Attendre que les deux processus soient prêts.
            $deadline = microtime(true) + 15;

            while (
                !file_exists($readyA)
                || !file_exists($readyB)
            ) {
                if (microtime(true) >= $deadline) {
                    $this->fail(
                        'Les deux processus ne sont pas devenus prêts à temps.'
                    );
                }

                usleep(10000);
            }

            // Déclencher les deux approvisionnements.
            touch($release);

            $results = [];

            foreach ($processes as $item) {
                $stdout = stream_get_contents($item['stdout']);
                $stderr = stream_get_contents($item['stderr']);

                fclose($item['stdout']);
                fclose($item['stderr']);

                $exitCode = proc_close($item['process']);

                $this->assertSame(
                    '',
                    $stderr,
                    'Erreur du processus PHP : ' . $stderr
                );

                $result = json_decode($stdout, true);

                $this->assertIsArray(
                    $result,
                    'Le processus n’a pas retourné un JSON valide : ' . $stdout
                );

                $results[] = [
                    'exit_code' => $exitCode,
                    'result' => $result,
                ];
            }

            // Les deux approvisionnements doivent réussir.
            $successfulSupplies = array_filter(
                $results,
                fn (array $item) => $item['result']['success'] === true
            );

            $this->assertCount(
                2,
                $successfulSupplies,
                'Résultats des deux processus : ' . json_encode(
                    $results,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                )
            );

            // Reconnecter le processus principal.
            DB::purge('sqlite');

            // Une seule ligne de stock doit exister.
            $this->assertSame(
                1,
                Stock::query()
                    ->where('store_id', $store->id)
                    ->where('article_id', $article->id)
                    ->count()
            );

            $stock = Stock::query()
                ->where('store_id', $store->id)
                ->where('article_id', $article->id)
                ->firstOrFail();

            // Les deux approvisionnements doivent être cumulés.
            $this->assertSame(20, $stock->quantity);

            // Deux opérations doivent avoir été enregistrées.
            $this->assertSame(
                2,
                StockOperation::query()
                    ->where('type', 'supply')
                    ->count()
            );

            // Deux mouvements entrants doivent exister.
            $this->assertSame(
                2,
                StockMovement::query()
                    ->where('store_id', $store->id)
                    ->where('article_id', $article->id)
                    ->where('type', 'in')
                    ->count()
            );

            // La somme des quantités entrantes doit être de 20.
            $this->assertSame(
                20,
                (int) StockMovement::query()
                    ->where('store_id', $store->id)
                    ->where('article_id', $article->id)
                    ->where('type', 'in')
                    ->sum('quantity')
            );
        } finally {
            // Nettoyer les éventuels processus encore actifs.
            foreach ($processes as $item) {
                if (is_resource($item['process'])) {
                    proc_terminate($item['process']);
                }

                if (is_resource($item['stdout'])) {
                    fclose($item['stdout']);
                }

                if (is_resource($item['stderr'])) {
                    fclose($item['stderr']);
                }
            }

            // Fermer les connexions SQLite.
            DB::purge('sqlite');

            // Restaurer la configuration initiale.
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite' => $originalDatabase,
            ]);

            DB::purge('sqlite');

            // Supprimer les fichiers temporaires.
            foreach ([
                $dbPath,
                $dbPath . '-wal',
                $dbPath . '-shm',
                $readyA,
                $readyB,
                $release,
            ] as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }
        }
    }
}

