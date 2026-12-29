<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/core/Database.php';

function prompt(string $label): string
{
    fwrite(STDOUT, $label);
    return trim((string) fgets(STDIN));
}

function promptSecret(string $label): string
{
    fwrite(STDOUT, $label);

    if (PHP_OS_FAMILY === 'Windows') {
        $command = '$secure = Read-Host -AsSecureString; '
            . '$pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure); '
            . 'try { $plain = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer); '
            . '$encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($plain)); '
            . '[Console]::Out.Write("RB_BAR_SECRET:" + $encoded) } '
            . 'finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer) }';
        $pipes = [];
        $process = proc_open(
            ['powershell.exe', '-NoProfile', '-Command', $command],
            [0 => STDIN, 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        if (!is_resource($process)) {
            throw new RuntimeException('No se pudo abrir la entrada segura de contraseña de Windows.');
        }
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        $prefix = 'RB_BAR_SECRET:';
        $position = strrpos((string) $output, $prefix);
        if ($exitCode !== 0 || $position === false) {
            throw new RuntimeException('No se pudo leer la contraseña de forma segura.');
        }

        $encoded = substr((string) $output, $position + strlen($prefix));
        $secret = base64_decode(trim($encoded), true);
        if ($secret === false) {
            throw new RuntimeException('No se pudo decodificar la entrada segura de contraseña.');
        }

        return $secret;
    }

    $mode = trim((string) shell_exec('stty -g 2>/dev/null'));
    if ($mode !== '') {
        shell_exec('stty -echo');
    }
    try {
        $secret = (string) fgets(STDIN);
    } finally {
        if ($mode !== '') {
            shell_exec('stty ' . escapeshellarg($mode));
            fwrite(STDOUT, PHP_EOL);
        }
    }

    return rtrim($secret, "\r\n");
}

try {
    $db = Database::connect();
    $lock = $db->query("SELECT GET_LOCK('rb_bar_initial_admin', 10)")->fetchColumn();
    if ((string) $lock !== '1') {
        throw new RuntimeException('No se pudo reservar el registro inicial. Inténtalo de nuevo.');
    }

    try {
        $adminCount = (int) $db->query('SELECT COUNT(*) FROM administradores')->fetchColumn();
        if ($adminCount !== 0) {
            throw new RuntimeException('Ya existe un administrador. El registro inicial está cerrado.');
        }

        $nombre = prompt('Nombre del propietario/administrador: ');
        $usuario = prompt('Usuario de acceso: ');
        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 120) {
            throw new RuntimeException('El nombre es obligatorio y admite hasta 120 caracteres.');
        }
        if ($usuario === '' || mb_strlen($usuario, 'UTF-8') > 60) {
            throw new RuntimeException('El usuario es obligatorio y admite hasta 60 caracteres.');
        }

        $password = promptSecret('Contraseña (mínimo 12 caracteres, entrada oculta): ');
        $confirmation = promptSecret('Confirmar contraseña: ');
        if (strlen($password) < 12) {
            throw new RuntimeException('La contraseña debe tener al menos 12 caracteres.');
        }
        if (!hash_equals($password, $confirmation)) {
            throw new RuntimeException('Las contraseñas no coinciden. No se creó ningún administrador.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        if ($hash === false) {
            throw new RuntimeException('No se pudo procesar la contraseña.');
        }

        $db->beginTransaction();
        $insert = $db->prepare(
            'INSERT INTO administradores (nombre, usuario, password) VALUES (:nombre, :usuario, :password)'
        );
        $insert->execute(['nombre' => $nombre, 'usuario' => $usuario, 'password' => $hash]);
        $adminId = (int) $db->lastInsertId();
        $db->commit();
        unset($password, $confirmation, $hash);

        fwrite(STDOUT, "Administrador inicial creado correctamente (ID {$adminId}).\n");
    } finally {
        $db->query("SELECT RELEASE_LOCK('rb_bar_initial_admin')");
    }
} catch (Throwable $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
