<?php
declare(strict_types=1);

/**
 * Gerenciador simples da conexao PDO do RuView.
 *
 * Uso:
 * require_once __DIR__ . '/../app/core/Database.php';
 * $pdo = Database::getConnection();
 */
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
            throw new RuntimeException(
                'Arquivo config/config.php nao encontrado. Copie config.example.php para config.php e preencha os dados do banco.'
            );
        }

        $config = require $configPath;

        if (!is_array($config) || !isset($config['database']) || !is_array($config['database'])) {
            throw new RuntimeException('A configuracao do banco de dados esta ausente ou invalida.');
        }

        $db = $config['database'];
        $required = ['host', 'port', 'dbname', 'username', 'password', 'charset'];

        foreach ($required as $key) {
            if (!array_key_exists($key, $db) || $db[$key] === '') {
                throw new RuntimeException("A configuracao database.{$key} precisa ser preenchida em config/config.php.");
            }
        }

        foreach (['host', 'dbname', 'username'] as $key) {
            if (str_starts_with((string) $db[$key], 'PREENCHA_')) {
                throw new RuntimeException("Substitua o valor de database.{$key} em config/config.php pelos dados da InfinityFree.");
            }
        }

        if (str_starts_with((string) $db['password'], 'PREENCHA_')) {
            throw new RuntimeException('Preencha database.password em config/config.php com a senha do MySQL.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db['host'],
            (int) $db['port'],
            $db['dbname'],
            $db['charset']
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            self::$connection = new PDO(
                $dsn,
                $db['username'],
                $db['password'],
                $options
            );
        } catch (PDOException $exception) {
            // Detalhe tecnico fica no log do servidor; nao exponha senha/dados
            // de conexao ao visitante.
            error_log('[RuView] Falha na conexao PDO: ' . $exception->getMessage());

            throw new RuntimeException(
                'Nao foi possivel conectar ao banco de dados. Confira o hostname, nome do banco, usuario e senha no painel da InfinityFree.'
            );
        }

        return self::$connection;
    }
}
