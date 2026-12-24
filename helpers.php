<?php

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function require_staff(): array {
    if (empty($_SESSION['staff_id'])) {
        redirect('login.php');
    }
    return $_SESSION['staff'] ?? [];
}

function require_role(string $role): array {
    $staff = require_staff();
    if (($staff['Role'] ?? '') !== $role) {
        http_response_code(403);
        echo '<!DOCTYPE html><html><body>';
        echo '<p style="color:red;font-size:1.4em;padding:2rem">Access denied — ' . e($role) . ' role required.</p>';
        echo '<a href="index.php">Back to menu</a></body></html>';
        exit;
    }
    return $staff;
}

function flash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : ''))) {
    http_response_code(403);
    exit('Invalid or expired form token. Go back, reload the page and try again.');
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

// A button that changes data: a small POST form instead of a plain link
function post_button(string $url, string $name, int $value, string $label, string $class, string $confirm = ''): string {
    $onclick = $confirm !== '' ? ' onclick="return confirm(\'' . e($confirm) . '\')"' : '';
    return '<form method="post" action="' . e($url) . '" class="d-inline">' . csrf_field()
        . '<input type="hidden" name="' . e($name) . '" value="' . $value . '">'
        . '<button type="submit" class="' . e($class) . '"' . $onclick . '>' . e($label) . '</button></form>';
}
