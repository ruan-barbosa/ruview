<?php
declare(strict_types=1);

/** Gerencia uma única conexão PDO durante cada requisição. */
final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $configPath = dirname(__DIR__, 2) . '/config/config.php';
        if (!is_file($configPath)) {
            throw new RuntimeException('Arquivo config/config.php não encontrado.');
        }

        $config = require $configPath;
        $db = $config['database'] ?? null;
        if (!is_array($db)) {
            throw new RuntimeException('Configuração do banco de dados inválida.');
        }

        foreach (['host', 'dbname', 'username', 'password', 'charset'] as $key) {
            if (!array_key_exists($key, $db) || $db[$key] === '') {
                throw new RuntimeException("Preencha database.{$key} em config/config.php.");
            }
        }

        $port = isset($db['port']) ? (int) $db['port'] : 3306;
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db['host'],
            $port,
            $db['dbname'],
            $db['charset']
        );

        try {
            self::$connection = new PDO($dsn, $db['username'], $db['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            // Diagnóstico temporário: mantém a mensagem PDO original somente com Display Errors ativo.
            if (filter_var(ini_get('display_errors'), FILTER_VALIDATE_BOOLEAN)) {
                throw $exception;
            }

            error_log('[RuView] Falha na conexão PDO: ' . $exception->getMessage());
            throw new RuntimeException(
                'Não foi possível conectar ao banco de dados. Confira as configurações da hospedagem.'
            );
        }

        return self::$connection;
    }
}
