<?php

declare(strict_types=1);

$host = '127.0.0.1';
$port = 8000;
$socket = @fsockopen($host, $port, $errorCode, $errorMessage, 0.5);

if (is_resource($socket)) {
    fclose($socket);

    fwrite(
        STDERR,
        "Le site est deja lance sur http://{$host}:{$port}. ".
        "Fermez l'ancien terminal avant de relancer la commande.\n",
    );

    exit(1);
}

exit(0);
