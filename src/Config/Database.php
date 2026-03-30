<?php
declare(strict_types=1);

namespace Sjm\Config;

use PDO;
use PDOException;
use Exception;
use DateTimeImmutable;
use DateTimeZone;

class Database {
    private string $host;
    private string $db_name;
    private string $username;
    private string $password;
    private string $timezone;
    private ?PDO $conn = null;

    public function __construct() {
        $host = getenv('DB_HOST');
        $db_name = getenv('DB_NAME');
        $username = getenv('DB_USER');
        $password = getenv('DB_PASS');
        $timezone = getenv('APP_TIMEZONE');

        if ($host === false || $db_name === false || $username === false || $password === false) {
            throw new Exception('Missing required database environment variables: DB_HOST, DB_NAME, DB_USER, DB_PASS');
        }

        try {
            new DateTimeZone($timezone);
        } catch (Exception $e) {
            throw new Exception("Invalid APP_TIMEZONE value: {$timezone}", 0, $e);
        }

        $this->host = $host;
        $this->db_name = $db_name;
        $this->username = $username;
        $this->password = $password;
        $this->timezone = $timezone;
    }

    public function getConnection(): ?PDO {
        $this->conn = null;
        date_default_timezone_set($this->timezone);

        try {
            $this->conn = new PDO("mysql:host={$this->host};dbname={$this->db_name}", $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->conn->exec("set names utf8");

            $timezoneOffset = (new DateTimeImmutable('now', new DateTimeZone($this->timezone)))->format('P');
            $this->conn->exec("SET time_zone = '{$timezoneOffset}'");
        } catch(PDOException $exception) {
            echo "Database Connection Error: " . $exception->getMessage();
        }

        return $this->conn;
    }
}
