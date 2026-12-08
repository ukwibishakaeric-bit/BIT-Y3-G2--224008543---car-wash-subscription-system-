<?php
// src/Support/Flash.php
declare(strict_types=1);

class Flash
{
    public static function set(string $type, string$message): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['flash'] = ['type' => $type, 'message' =>$message];
    }

    public static function get(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['flash'])) {
            return null;
        }
        $flash =$_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
}