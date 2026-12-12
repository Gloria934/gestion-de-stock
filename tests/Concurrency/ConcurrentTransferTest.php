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

class ConcurrentTransferTest extends TestCase
{
    public function test_two_concurrent_transfers_cannot_oversell_source_stock(): void
    {
        $projectRoot = dirname(__DIR__, 2);

        $dbPath = tempnam(sys_get_temp_dir(), 'stock-transfer-');

        $readyA = $dbPath . '-ready-a';
        $readyB = $dbPath . '-ready-b';
        $release = $dbPath . '-release';

        $processes = [];

        $originalDatabase = config('database.connections.sqlite');

        try {
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => $dbPath,
                'database.connections.sqlite.busy_timeout' => 5000,
                'database.connections.sqlite.journal_mode' => 'WAL',
                'database.connections.sqlite.synchronous' => 'FULL',
                'database.connections.sqlite.transaction_mode' => 'IMMEDIATE',
            ]);

            DB::purge('sqlite');

            Artisan::call('migrate:fresh', ['--force' => true]);

            $sourceStore = Store::factory()->create();
            $destinationStore = Store::factory()->create();
            $article = Article::factory()->create();

            // Stock initial : 10 unités dans le magasin source.
            Stock::factory()->create([
                'store_id' => $sourceStore->id,
                'article_id' => $article->id,
                'quantity' => 10,
            ]);

            // Aucun stock initial dans le magasin destinataire.
            $this->assertSame(
                0,
                Stock::query()
                    ->where('store_id', $destinationStore->id)
                    ->where('article_id', $article->id)
                    ->count()
            );

            DB::disconnect('sqlite');

            $worker = $projectRoot
                . '/tests/Concurrency/stock_operation_worker.php';

            // Transfert A : 7 unités.
            $commandA = [
                PHP_BINARY,
                $worker,
                'transfer',
                $dbPath,
                (string) $sourceStore->id,
                (string) $article->id,
                '0',
                '7',
                $readyA,
                $release,
                (string) $destinationStore->id,
            ];

            // Transfert B : 6 unités.
            $commandB = [
                PHP_BINARY,
                $worker,
                'transfer',
                $dbPath,
                (string) $sourceStore->id,
                (string) $article->id,
                '0',
                '6',
                $readyB,
                $release,
                (string) $destinationStore->id,
            ];

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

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

            // Attendre que les deux workers soient prêts.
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

            // Déclencher les deux transferts.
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

            // Une seule opération doit réussir.
            $successfulTransfers = array_filter(
                $results,
                fn (array $item) => $item['result']['success'] === true
            );

            $failedTransfers = array_filter(
                $results,
                fn (array $item) => $item['result']['success'] === false
            );

            $this->assertCount(
                1,
                $successfulTransfers,
                'Résultats des deux processus : ' . json_encode(
                    $results,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                )
            );

            $this->assertCount(1, $failedTransfers);

            $failure = array_values($failedTransfers)[0]['result'];

            $this->assertSame(
                \InvalidArgumentException::class,
                $failure['exception']
            );

            $this->assertSame(
                'Stock insuffisant dans le magasin source pour effectuer ce transfert.',
                $failure['message']
            );

            // Reconnecter le processus principal.
            DB::purge('sqlite');

            // Identifier la quantité réellement transférée.
            $successfulTransfer = array_values($successfulTransfers)[0]['result'];

            $transferredQuantity = $successfulTransfer['quantity'];

            // Vérifier le stock source.
            $sourceStock = Stock::query()
                ->where('store_id', $sourceStore->id)
                ->where('article_id', $article->id)
                ->firstOrFail();

            $this->assertSame(
                10 - $transferredQuantity,
                $sourceStock->quantity
            );

            // Vérifier le stock destinataire.
            $destinationStock = Stock::query()
                ->where('store_id', $destinationStore->id)
                ->where('article_id', $article->id)
                ->firstOrFail();

            $this->assertSame(
                $transferredQuantity,
                $destinationStock->quantity
            );

            // Une seule opération de transfert doit exister.
            $this->assertSame(
                1,
                StockOperation::query()
                    ->where('type', 'transfer')
                    ->count()
            );

            // Le transfert doit produire deux mouvements :
            // une sortie et une entrée.
            $this->assertSame(
                2,
                StockMovement::query()
                    ->where('article_id', $article->id)
                    ->count()
            );

            $this->assertSame(
                1,
                StockMovement::query()
                    ->where('store_id', $sourceStore->id)
                    ->where('article_id', $article->id)
                    ->where('type', 'out')
                    ->count()
            );

            $this->assertSame(
                1,
                StockMovement::query()
                    ->where('store_id', $destinationStore->id)
                    ->where('article_id', $article->id)
                    ->where('type', 'in')
                    ->count()
            );

        } finally {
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

            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite' => $originalDatabase,
            ]);

            DB::purge('sqlite');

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

