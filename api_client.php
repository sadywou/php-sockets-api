<?php
declare(strict_types=1);

/**
 * Практическая работа: клиент внешнего API.
 * Получает профиль организации php с GitHub API, проверяет ошибки,
 * выводит поля и сохраняет ответ в data/github-user.json.
 */

const API_URL = 'https://api.github.com/users/php';
const MAX_ATTEMPTS = 2;

function requestGitHub(string $url): array
{
    if (!extension_loaded('curl')) {
        throw new RuntimeException('Расширение PHP cURL не установлено.');
    }

    $lastError = 'Неизвестная ошибка';

    for ($attempt = 1; $attempt <= MAX_ATTEMPTS; $attempt++) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'User-Agent: PHP-Sockets-API-Practice/1.0',
                'Accept: application/vnd.github+json',
            ],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
        ]);

        $body = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($body === false) {
            $lastError = "Сетевая ошибка cURL: {$curlError}";
            if ($attempt < MAX_ATTEMPTS) {
                usleep(300000);
                continue;
            }
            throw new RuntimeException($lastError);
        }

        if ($httpCode !== 200) {
            $lastError = "GitHub API вернул HTTP {$httpCode}.";
            // Повторяем только временные ошибки сервера и ограничение запросов.
            if ($attempt < MAX_ATTEMPTS && ($httpCode >= 500 || $httpCode === 429)) {
                usleep(500000);
                continue;
            }
            throw new RuntimeException($lastError . ' Ответ: ' . substr($body, 0, 300));
        }

        $data = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            throw new RuntimeException('Ошибка JSON: ' . json_last_error_msg());
        }

        return [$data, $body];
    }

    throw new RuntimeException($lastError);
}

try {
    [$user, $rawJson] = requestGitHub(API_URL);

    $outputFile = __DIR__ . '/data/github-user.json';
    if (file_put_contents($outputFile, json_encode(
        $user,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    )) === false) {
        throw new RuntimeException('Не удалось сохранить JSON в файл.');
    }

    echo "Данные профиля GitHub\n";
    echo "---------------------\n";
    printf("Логин: %s\n", $user['login'] ?? 'нет данных');
    printf("Имя: %s\n", $user['name'] ?? 'не указано');
    printf("Тип аккаунта: %s\n", $user['type'] ?? 'нет данных');
    printf("Публичных репозиториев: %s\n", $user['public_repos'] ?? 'нет данных');
    printf("Подписчиков: %s\n", $user['followers'] ?? 'нет данных');
    echo "\nПолный JSON сохранён: data/github-user.json\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Ошибка: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
