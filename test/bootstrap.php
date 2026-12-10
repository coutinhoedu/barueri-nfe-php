<?php

// Usa o autoloader do Composer quando existir; senão, um PSR-4 mínimo para BarueriNfe\ => src/.
$composer = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composer)) {
    require $composer;
    return;
}

spl_autoload_register(function (string $classe): void {
    $prefixo = 'BarueriNfe\\';
    if (strncmp($classe, $prefixo, strlen($prefixo)) !== 0) {
        return;
    }

    $arquivo = __DIR__ . '/../src/' . str_replace('\\', '/', substr($classe, strlen($prefixo))) . '.php';
    if (file_exists($arquivo)) {
        require $arquivo;
    }
});
