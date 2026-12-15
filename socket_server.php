<?php
declare(strict_types=1);

/**
 * Минимальный TCP-сервер на 127.0.0.1:8080.
 * Принимает HTTP-запрос и отвечает текстом OK.
 */

$address = 'tcp://127.0.0.1:8080';
$server = stream_socket_server($address, $errno, $errstr);

if ($server === false) {
    fwrite(STDERR, "Не удалось запустить сервер: {$errstr} ({$errno})\n");
    exit(1);
}

echo "Сервер запущен: http://127.0.0.1:8080\n";
echo "Для остановки нажмите Ctrl+C.\n";

while (true) {
    $connection = @stream_socket_accept($server, -1);

    if ($connection === false) {
        continue;
    }

    stream_set_timeout($connection, 3);

    // Читаем заголовки HTTP до пустой строки.
    $requestLine = fgets($connection);
    while (($line = fgets($connection)) !== false && trim($line) !== '') {
        // Заголовки для этого задания не требуют дополнительной обработки.
    }

    $body = "OK";
    $response = "HTTP/1.1 200 OK\r\n";
    $response .= "Content-Type: text/plain; charset=utf-8\r\n";
    $response .= "Content-Length: " . strlen($body) . "\r\n";
    $response .= "Connection: close\r\n\r\n";
    $response .= $body;

    fwrite($connection, $response);
    fclose($connection);

    echo "Обработан запрос: " . trim((string) $requestLine) . "\n";
}
