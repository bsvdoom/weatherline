<?php

declare(strict_types=1);

namespace Weatherline\Framework;

use PDO;
use PDOException;

/**
 * MySQL database connection.
 */
class MySQL
{
    private readonly PDO $conn;

    public function __construct(
        string $host,
        string $schema,
        string $username,
        string $password,
        int $port = 3306,
    ) {
        $pdo = new PDO("mysql:host={$host};port={$port};dbname={$schema}", $username, $password);
        // Throw a PHP exception if a query fails.
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->conn = $pdo;
    }

    /**
     * Executes a query and returns the result as a list of associative arrays.
     *
     * Parameter substitution is similar to PDO (https://www.php.net/manual/en/pdo.prepare.php),
     * but positional parameters are not supported.
     *
     * @param array<string, scalar|null> $params Named parameters to substitute. Positional parameters are not accepted.
     *
     * @return list<array<string, scalar|null>>
     *
     * @throws PDOException If the query fails.
     */
    public function queryAssoc(string $sql, array $params = []): array
    {
        $sql = $this->substituteParams($sql, $params);
        $stmt = $this->conn->query($sql, PDO::FETCH_ASSOC);
        assert($stmt !== false);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, scalar|null> $params
     */
    private function substituteParams(string $sql, array $params): string
    {
        foreach ($params as $paramName => $paramValue) {
            $paramValue = match (true) {
                is_string($paramValue) => $this->conn->quote(strval($paramValue)),
                is_null($paramValue) => "NULL",
                is_bool($paramValue) => $paramValue ? "TRUE" : "FALSE",
                default => strval($paramValue), // Numbers.
            };

            // This should not happen in practice; it is here for simplicity.
            // String parameters should always use parameterized SQL queries.
            $sql = str_replace($paramName, $paramValue, $sql);
        }
        return $sql;
    }
}
