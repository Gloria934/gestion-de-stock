<?php

namespace Tests\Concurrency;

use App\Models\Article;
use App\Models\StockMovement;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConcurrentSaleTest extends TestCase
{
    public function test_two_concurrent_sales_cannot_oversell_stock(): void
    {
        $projectRoot = dirname(__DIR__, 2);

        // Créer un fichier SQLite temporaire.
        $dbPath = tempnam(sys_get_temp_dir(), 'stock-concurrency-');

        $readyA = $dbPath . '-ready-a';
        $readyB = $dbPath . '-ready-b';
        $release = $dbPath . '-release';

        $processes = [];

        // Conserver la configuration initiale.
        $originalDatabase = config('database.connections.sqlite');

        try {
            // Configurer Laravel pour utiliser la base temporaire.
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => $dbPath,
                'database.connections.sqlite.busy_timeout' => 5000,
                'database.connections.sqlite.journal_mode' => 'WAL',
                'database.connections.sqlite.synchronous' => 'FULL',
                'database.connections.sqlite.transaction_mode' => 'IMMEDIATE',
            ]);

            DB::purge('sqlite');

            // Créer toutes les tables dans la base temporaire.
            Artisan::call('migrate:fresh', ['--force' => true]);

            // Préparer les données.
            $store = Store::factory()->create();
            $article = Article::factory()->create();

            $sellerA = Seller::factory()->create([
                'store_id' => $store->id,
                'is_active' => true,
            ]);

            $sellerB = Seller::factory()->create([
                'store_id' => $store->id,
                'is_active' => true,
            ]);

            Stock::factory()->create([
                'store_id' => $store->id,
                'article_id' => $article->id,
                'quantity' => 10,
            ]);

            // Fermer la connexion du processus principal avant les ventes.
            DB::disconnect('sqlite');

            $worker = $projectRoot . '/tests/Concurrency/stock_operation_worker.php';

            $commandA = [
                PHP_BINARY,
                $worker,
                'sale',
                $dbPath,
                (string) $store->id,
                (string) $article->id,
                (string) $sellerA->id,
                '7',
                $readyA,
                $release,
            ];

            $commandB = [
                PHP_BINARY,
                $worker,
                'sale',
                $dbPath,
                (string) $store->id,
                (string) $article->id,
                (string) $sellerB->id,
                '6',
                $readyB,
                $release,
            ];

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            // Lancer les deux processus indépendants.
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

            // Libérer les deux processus avec le même signal.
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

            // Une seule vente doit réussir.
            $successfulSales = array_filter(
                $results,
                fn (array $item) => $item['result']['success'] === true
            );

            $failedSales = array_filter(
                $results,
                fn (array $item) => $item['result']['success'] === false
            );

            $this->assertCount(
                1,
                $successfulSales,
                'Résultats des deux processus : ' . json_encode(
                    $results,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                )
            );
            $this->assertCount(1, $failedSales);

            $failure = array_values($failedSales)[0]['result'];

            $this->assertSame(
                \InvalidArgumentException::class,
                $failure['exception']
            );

            $this->assertSame(
                'Stock insuffisant pour effectuer cette vente.',
                $failure['message']
            );

            // Reconnecter le processus principal à la base temporaire.
            DB::purge('sqlite');

            // Le stock doit être de 3 unités.
            $stock = Stock::query()
                ->where('store_id', $store->id)
                ->where('article_id', $article->id)
                ->firstOrFail();

            $successfulSale = array_values($successfulSales)[0]['result'];

            $expectedStock = 10 - $successfulSale['quantity'];

            $this->assertSame($expectedStock, $stock->quantity);

            // Un seul mouvement de sortie doit exister.
            $this->assertSame(
                1,
                StockMovement::query()
                    ->where('store_id', $store->id)
                    ->where('article_id', $article->id)
                    ->where('type', 'out')
                    ->count()
            );

            // Une seule opération de vente doit avoir été enregistrée.
            $this->assertSame(
                1,
                \App\Models\StockOperation::query()
                    ->where('type', 'sale')
                    ->count()
            );
        } finally {
            // Fermer les processus encore actifs en cas d'échec.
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

            DB::purge('sqlite');

            // Restaurer la configuration initiale.
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite' => $originalDatabase,
            ]);

            DB::purge('sqlite');

            // Supprimer la base temporaire et ses fichiers associés.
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

