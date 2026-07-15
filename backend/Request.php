<?php

class Request
{
    private static ?array $jsonBody = null;

    public static function getMethod(): string
    {
        return $_SERVER['REQUEST_METHOD'] ?? 'GET';
    }

    public static function getPath(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        return rtrim($path, '/');
    }

    public static function body(): array
    {
        if (self::$jsonBody !== null) {
            return self::$jsonBody;
        }

        $input = file_get_contents('php://input');
        $decoded = json_decode($input, true);
        self::$jsonBody = is_array($decoded) ? $decoded : [];
        return self::$jsonBody;
    }

    public static function query(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    public static function header(string $name): ?string
    {
        $name = str_replace('-', '_', strtoupper($name));
        $headerName = "HTTP_$name";

        return $_SERVER[$headerName] ?? null;
    }

    public static function getAuthorizationHeader(): ?string
    {
        $authorization = self::header('Authorization');
        if (!$authorization && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $authorization = $headers['Authorization'] ?? $headers['authorization'] ?? null;
        }
        return $authorization;
    }
}
