<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Exception;

class SqlServerBridge
{
    protected string $bridgeUrl;
    protected string $host;
    protected string $database;
    protected string $username;
    protected string $password;

    public function __construct(
        ?string $bridgeUrl = null,
        ?string $host = null,
        ?string $database = null,
        ?string $username = null,
        ?string $password = null,
        ?string $connectionSuffix = null
    ) {
        // If a connection suffix is provided (e.g., '_2'), use those env variables
        if ($connectionSuffix !== null) {
            $this->bridgeUrl = rtrim($bridgeUrl ?? env('SQLBRIDGE_URL', 'http://localhost:5152'), '/');
            $this->host = $host ?? env("DB_HOST{$connectionSuffix}");
            $this->database = $database ?? env("DB_DATABASE{$connectionSuffix}");
            $this->username = $username ?? env("DB_USERNAME{$connectionSuffix}");
            $this->password = $password ?? env("DB_PASSWORD{$connectionSuffix}");
        } else {
            // Default behavior - use config or direct parameters
            $this->bridgeUrl = rtrim($bridgeUrl ?? env('SQLBRIDGE_URL', config('database.connections.sqlsrv_bridge.bridge_url', 'http://localhost:5152')), '/');
            $this->host = $host ?? config('database.connections.sqlsrv_bridge.host');
            $this->database = $database ?? config('database.connections.sqlsrv_bridge.database');
            $this->username = $username ?? config('database.connections.sqlsrv_bridge.username');
            $this->password = $password ?? config('database.connections.sqlsrv_bridge.password');
        }
    }

    /**
     * Execute a SELECT query and return results
     */
    public function query(string $sql): array
    {
        $response = Http::timeout(30)->post("{$this->bridgeUrl}/api/sql/query", [
            'host' => $this->host,
            'database' => $this->database,
            'username' => $this->username,
            'password' => $this->password,
            'sql' => $sql,
        ]);

        if (!$response->successful()) {
            throw new Exception("SQL Bridge Error: " . $response->json('message', 'Unknown error'));
        }

        $data = $response->json();
        
        if ($data['status'] !== 'success') {
            throw new Exception("SQL Bridge Error: " . ($data['message'] ?? 'Unknown error'));
        }

        return $data['data'] ?? [];
    }

    /**
     * Execute an INSERT, UPDATE, or DELETE query
     */
    public function execute(string $sql): int
    {
        $response = Http::timeout(30)->post("{$this->bridgeUrl}/api/sql/execute", [
            'host' => $this->host,
            'database' => $this->database,
            'username' => $this->username,
            'password' => $this->password,
            'sql' => $sql,
        ]);

        if (!$response->successful()) {
            throw new Exception("SQL Bridge Error: " . $response->json('message', 'Unknown error'));
        }

        $data = $response->json();
        
        if ($data['status'] !== 'success') {
            throw new Exception("SQL Bridge Error: " . ($data['message'] ?? 'Unknown error'));
        }

        return $data['rowsAffected'] ?? 0;
    }

    /**
     * Test the connection to the bridge
     */
    public function test(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->bridgeUrl}/api/sql/test");
            return $response->successful();
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Create a new instance with different credentials
     */
    public static function connection(string $host, string $database, string $username, string $password, ?string $bridgeUrl = null): self
    {
        return new self($bridgeUrl ?? env('SQLBRIDGE_URL', 'http://localhost:5152'), $host, $database, $username, $password);
    }

    /**
     * Create a new instance using environment variables with a suffix
     * Example: SqlServerBridge::env('_2') will use DB_HOST_2, DB_DATABASE_2, etc.
     */
    public static function env(string $suffix = ''): self
    {
        return new self(
            bridgeUrl: null,
            host: null,
            database: null,
            username: null,
            password: null,
            connectionSuffix: $suffix
        );
    }
}
