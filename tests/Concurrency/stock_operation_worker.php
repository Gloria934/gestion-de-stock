
<?php

use App\Services\StockOperationService;
use Illuminate\Contracts\Console\Kernel;

$projectRoot = dirname(__DIR__, 2);

// Récupérer les arguments.
$operationType = $argv[1];
$dbPath = $argv[2];
$storeId = (int) $argv[3];
$articleId = (int) $argv[4];
$sellerId = (int) $argv[5];
$quantity = (int) $argv[6];
$readyFile = $argv[7];
$releaseFile = $argv[8];
$destinationStoreId = isset($argv[9])
    ? (int) $argv[9]
    : null;

// Configurer la base SQLite partagée.
putenv('DB_CONNECTION=sqlite');
putenv("DB_DATABASE={$dbPath}");
putenv('APP_ENV=testing');

$_ENV['DB_CONNECTION'] = 'sqlite';
$_ENV['DB_DATABASE'] = $dbPath;

$_SERVER['DB_CONNECTION'] = 'sqlite';
$_SERVER['DB_DATABASE'] = $dbPath;

// Initialiser Laravel.
require $projectRoot . '/vendor/autoload.php';

$app = require $projectRoot . '/bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

// Signaler que le processus est prêt.
touch($readyFile);

// Attendre le signal commun de départ.
$deadline = microtime(true) + 20;

while (!file_exists($releaseFile)) {
    if (microtime(true) >= $deadline) {
        fwrite(STDERR, "Délai d'attente du signal de départ dépassé.\n");
        exit(2);
    }

    usleep(10000);
}

// Exécuter l'opération demandée.
try {
    $service = $app->make(StockOperationService::class);

    $operation = match ($operationType) {
        'supply' => $service->supply(
            $storeId,
            $articleId,
            $quantity,
            'Test de concurrence'
        ),

        'sale' => $service->sale(
            $storeId,
            $articleId,
            $sellerId,
            $quantity,
            'Test de concurrence'
        ),

        'transfer' => $service->transfer(
            $storeId,
            $destinationStoreId,
            $articleId,
            $quantity,
            'Test de concurrence'
        ),

        default => throw new InvalidArgumentException(
            "Type d'opération inconnu : {$operationType}"
        ),
    };

    echo json_encode([
        'success' => true,
        'operation_id' => $operation->id,
        'quantity' => $quantity,
    ]);

    exit(0);

} catch (Throwable $exception) {
    echo json_encode([
        'success' => false,
        'exception' => get_class($exception),
        'message' => $exception->getMessage(),
    ]);

    exit(1);
}
