<?php
declare(strict_types=1);
session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "httponly" => true,
    "samesite" => "Lax",
]);
session_start();
const ROOT = __DIR__ . "/..";
const DB_FILE = ROOT . "/storage/app.sqlite";
if (!is_dir(ROOT . "/storage/uploads")) {
    mkdir(ROOT . "/storage/uploads", 0750, true);
}
$db = new PDO("sqlite:" . DB_FILE);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("PRAGMA foreign_keys = ON");
$db->exec(
    'CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ("admin","subcontractor")), created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)',
);
$db->exec(
    "CREATE TABLE IF NOT EXISTS remember_tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, token_hash TEXT NOT NULL UNIQUE, expires_at TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)",
);
$rememberToken = $_COOKIE["app_remember"] ?? "";
if (!user() && preg_match('/\A[a-f0-9]{64}\z/D', $rememberToken)) {
    $remember = $db->prepare(
        "SELECT u.id,u.name,u.role FROM remember_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? AND t.expires_at>datetime('now')",
    );
    $remember->execute([hash("sha256", $rememberToken)]);
    $rememberedUser = $remember->fetch(PDO::FETCH_ASSOC);
    if ($rememberedUser) {
        session_regenerate_id(true);
        $_SESSION["user"] = [
            "id" => $rememberedUser["id"],
            "name" => $rememberedUser["name"],
            "role" => $rememberedUser["role"],
        ];
    }
}
$db->exec(
    'CREATE TABLE IF NOT EXISTS requests (id INTEGER PRIMARY KEY AUTOINCREMENT, subcontractor_id INTEGER NOT NULL REFERENCES users(id), location TEXT NOT NULL, title TEXT NOT NULL, report TEXT NOT NULL, type TEXT NOT NULL CHECK(type IN ("client","inspection")), status TEXT NOT NULL DEFAULT "pending" CHECK(status IN ("pending","done")), completion_note TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, completed_at TEXT)',
);
$requestColumns = $db->query("PRAGMA table_info(requests)")
    ->fetchAll(PDO::FETCH_ASSOC);
$requestColumnNames = array_column($requestColumns, "name");
if (!in_array("review_status", $requestColumnNames, true)) {
    $db->exec(
        "ALTER TABLE requests ADD COLUMN review_status TEXT NOT NULL DEFAULT 'pending'",
    );
}
if (!in_array("review_note", $requestColumnNames, true)) {
    $db->exec("ALTER TABLE requests ADD COLUMN review_note TEXT");
}
if (!in_array("approved_at", $requestColumnNames, true)) {
    $db->exec("ALTER TABLE requests ADD COLUMN approved_at TEXT");
}
if (!in_array("approved_by_name", $requestColumnNames, true)) {
    $db->exec("ALTER TABLE requests ADD COLUMN approved_by_name TEXT");
}
if (!in_array("rejected_by_name", $requestColumnNames, true)) {
    $db->exec("ALTER TABLE requests ADD COLUMN rejected_by_name TEXT");
}
$db->exec(
    "UPDATE requests SET review_status='pending' WHERE status='done' AND review_status='pending'",
);
$db->exec(
    "CREATE TABLE IF NOT EXISTS photos (id INTEGER PRIMARY KEY AUTOINCREMENT, request_id INTEGER NOT NULL REFERENCES requests(id) ON DELETE CASCADE, stored_name TEXT NOT NULL, thumbnail_name TEXT, original_name TEXT NOT NULL, mime TEXT NOT NULL, category TEXT NOT NULL DEFAULT 'legacy', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)",
);
$photoColumns = $db->query("PRAGMA table_info(photos)")
    ->fetchAll(PDO::FETCH_ASSOC);
$photoColumnNames = array_column($photoColumns, "name");
if (!in_array("thumbnail_name", $photoColumnNames, true)) {
    $db->exec("ALTER TABLE photos ADD COLUMN thumbnail_name TEXT");
}
if (!in_array("category", $photoColumnNames, true)) {
    $db->exec(
        "ALTER TABLE photos ADD COLUMN category TEXT NOT NULL DEFAULT 'legacy'",
    );
}
$db->exec(
    "CREATE TABLE IF NOT EXISTS request_messages (id INTEGER PRIMARY KEY AUTOINCREMENT, request_id INTEGER NOT NULL REFERENCES requests(id) ON DELETE CASCADE, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, sender_name TEXT NOT NULL, body TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)",
);
function user(): ?array
{
    return $_SESSION["user"] ?? null;
}
function must_login(): void
{
    if (!user()) {
        header("Location: index.php");
        exit();
    }
}
function must_admin(): void
{
    must_login();
    if (user()["role"] !== "admin") {
        http_response_code(403);
        exit("Acesso negado");
    }
}
function h(?string $v): string
{
    return htmlspecialchars($v ?? "", ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}
function format_message_text(?string $text): string
{
    $lines = preg_split('/\r\n|\r|\n/', $text ?? "") ?: [];
    $html = [];
    $listType = null;
    foreach ($lines as $line) {
        $type = null;
        if (preg_match('/^\s*[-•]\s+(.+)$/u', $line, $matches)) {
            $type = "ul";
            $line = $matches[1];
        } elseif (preg_match('/^\s*\d+[.)]\s+(.+)$/u', $line, $matches)) {
            $type = "ol";
            $line = $matches[1];
        }

        if ($type !== $listType) {
            if ($listType !== null) {
                $html[] = "</" . $listType . ">";
            }
            if ($type !== null) {
                $html[] = "<" . $type . " class=\"formatted-list\">";
            }
            $listType = $type;
        }

        if ($type !== null) {
            $html[] = "<li>" . format_message_inline($line) . "</li>";
        } elseif ($line === "") {
            $html[] = "<br>";
        } elseif (preg_match('/^\s*>\s?(.*)$/u', $line, $quote)) {
            $html[] = "<blockquote>" . format_message_inline($quote[1]) . "</blockquote><br>";
        } else {
            $leadingSpaces = strspn($line, " ");
            $indent = str_repeat("&nbsp;", $leadingSpaces);
            $html[] = $indent . format_message_inline(ltrim($line)) . "<br>";
        }
    }
    if ($listType !== null) {
        $html[] = "</" . $listType . ">";
    }
    return implode("", $html);
}
function format_message_inline(string $text): string
{
    $escaped = h($text);
    $patterns = [
        '/\*([^*\n]+)\*/u' => '<strong>$1</strong>',
        '/_([^_\n]+)_/u' => '<em>$1</em>',
        '/~([^~\n]+)~/u' => '<del>$1</del>',
        '/```([^`\n]+)```/u' => '<code>$1</code>',
    ];
    return preg_replace(
        array_keys($patterns),
        array_values($patterns),
        $escaped,
    ) ?? $escaped;
}
function csrf(): string
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}
function verify_csrf(): void
{
    if (!hash_equals(csrf(), (string) ($_POST["csrf"] ?? ""))) {
        http_response_code(419);
        exit("Sessão inválida. Atualize a página.");
    }
}
function redirect(string $url): never
{
    header("Location: " . $url);
    exit();
}
function flash(string $message): void
{
    $_SESSION["flash"] = $message;
}
function can_access(array $r): bool
{
    return user()["role"] === "admin" ||
        (int) $r["subcontractor_id"] === (int) user()["id"];
}
function remember_cookie_options(int $expires): array
{
    return [
        "expires" => $expires,
        "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax",
    ];
}
function set_remember_cookie(string $token, int $expires): void
{
    setcookie("app_remember", $token, remember_cookie_options($expires));
}
function clear_remember_cookie(): void
{
    setcookie("app_remember", "", remember_cookie_options(time() - 3600));
}
function user_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (!$parts) {
        return "?";
    }
    $letters = [mb_substr($parts[0], 0, 1)];
    if (count($parts) > 1) {
        $letters[] = mb_substr($parts[count($parts) - 1], 0, 1);
    }
    return mb_strtoupper(implode("", $letters));
}
function render_photo_groups(array $groups): string
{
    $html = "";
    foreach ($groups as $group) {
        if (!$group["photos"]) {
            continue;
        }
        $html .= '<section class="photo-group"><h3>' .
            h($group["title"]) .
            ' <span>(' .
            count($group["photos"]) .
            ')</span></h3><div class="photos">';
        foreach ($group["photos"] as $photo) {
            $id = (int) $photo["id"];
            $fullUrl = "photo.php?id=" . $id;
            $thumbUrl = $fullUrl . "&amp;thumbnail=1";
            $html .= '<a href="' .
                $fullUrl .
                '" aria-label="Abrir foto: ' .
                h($photo["original_name"]) .
                '"><img loading="lazy" decoding="async" src="' .
                $thumbUrl .
                '" alt="' .
                h($photo["original_name"]) .
                '"></a>';
        }
        $html .= "</div></section>";
    }
    return $html;
}
function get_request(PDO $db, int $id): array
{
    $s = $db->prepare(
        "SELECT r.*,u.name AS subcontractor,u.email AS subcontractor_email FROM requests r JOIN users u ON u.id=r.subcontractor_id WHERE r.id=?",
    );
    $s->execute([$id]);
    $r = $s->fetch(PDO::FETCH_ASSOC);
    if (!$r || !can_access($r)) {
        http_response_code(404);
        exit("Solicitação não encontrada");
    }
    return $r;
}
function smtp_read_response($socket): string
{
    $response = "";
    do {
        $line = fgets($socket, 515);
        if ($line === false) {
            throw new RuntimeException("Conexão SMTP encerrada inesperadamente.");
        }
        $response .= $line;
    } while (strlen($line) >= 4 && $line[3] === "-");
    return $response;
}
function smtp_write_all($socket, string $data): void
{
    while ($data !== "") {
        $written = fwrite($socket, $data);
        if ($written === false || $written === 0) {
            throw new RuntimeException("Falha ao transmitir dados para o SMTP.");
        }
        $data = substr($data, $written);
    }
}
function smtp_expect($socket, array $expected): string
{
    $response = smtp_read_response($socket);
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expected, true)) {
        throw new RuntimeException(
            "Servidor SMTP respondeu " . $code . ".",
        );
    }
    return $response;
}
function smtp_command($socket, string $command, array $expected): string
{
    smtp_write_all($socket, $command . "\r\n");
    return smtp_expect($socket, $expected);
}
function send_application_email(string $to, string $subject, string $body): bool
{
    $host = trim(getenv("SMTP_HOST") ?: "");
    $port = (int) (getenv("SMTP_PORT") ?: 587);
    $encryption = strtolower(trim(getenv("SMTP_ENCRYPTION") ?: "tls"));
    $username = getenv("SMTP_USERNAME") ?: "";
    $password = getenv("SMTP_PASSWORD") ?: "";
    $from = trim(getenv("NOTIFY_EMAIL_FROM") ?: "");

    if (
        !filter_var($to, FILTER_VALIDATE_EMAIL) ||
        !filter_var($from, FILTER_VALIDATE_EMAIL) ||
        !$host ||
        $port < 1 ||
        $port > 65535 ||
        !in_array($encryption, ["tls", "ssl"], true) ||
        !$username ||
        !$password
    ) {
        error_log("AppCheck email not sent: SMTP configuration is incomplete or invalid.");
        return false;
    }

    $socket = false;
    try {
        $target = ($encryption === "ssl" ? "ssl://" : "") . $host . ":" . $port;
        $socket = stream_socket_client(
            $target,
            $errorCode,
            $errorMessage,
            15,
            STREAM_CLIENT_CONNECT,
            stream_context_create([
                "ssl" => [
                    "verify_peer" => true,
                    "verify_peer_name" => true,
                    "peer_name" => $host,
                ],
            ]),
        );
        if (!$socket) {
            throw new RuntimeException(
                "Não foi possível conectar ao servidor SMTP (" .
                    $errorCode .
                    ").",
            );
        }
        stream_set_timeout($socket, 15);
        smtp_expect($socket, [220]);
        $domain = substr(strrchr($from, "@"), 1) ?: "localhost";
        smtp_command($socket, "EHLO " . $domain, [250]);
        if ($encryption === "tls") {
            smtp_command($socket, "STARTTLS", [220]);
            if (
                stream_socket_enable_crypto(
                    $socket,
                    true,
                    STREAM_CRYPTO_METHOD_TLS_CLIENT,
                ) !== true
            ) {
                throw new RuntimeException("Não foi possível ativar TLS no SMTP.");
            }
            smtp_command($socket, "EHLO " . $domain, [250]);
        }
        smtp_command($socket, "AUTH LOGIN", [334]);
        smtp_command($socket, base64_encode($username), [334]);
        smtp_command($socket, base64_encode($password), [235]);
        smtp_command($socket, "MAIL FROM:<" . $from . ">", [250]);
        smtp_command($socket, "RCPT TO:<" . $to . ">", [250, 251]);
        smtp_command($socket, "DATA", [354]);

        $messageId = bin2hex(random_bytes(16)) . "@" . $domain;
        $encodedSubject = "=?UTF-8?B?" . base64_encode($subject) . "?=";
        $message =
            "Date: " . date(DATE_RFC2822) . "\r\n" .
            "From: <" . $from . ">\r\n" .
            "To: <" . $to . ">\r\n" .
            "Subject: " . $encodedSubject . "\r\n" .
            "Message-ID: <" . $messageId . ">\r\n" .
            "MIME-Version: 1.0\r\n" .
            "Content-Type: text/plain; charset=UTF-8\r\n" .
            "Content-Transfer-Encoding: base64\r\n\r\n" .
            rtrim(chunk_split(base64_encode($body), 76, "\r\n"));
        $message = preg_replace('/(?m)^\./', '..', $message) ?? $message;
        $message = str_replace("\n", "\r\n", $message);
        smtp_write_all($socket, $message . "\r\n.\r\n");
        smtp_expect($socket, [250]);
        smtp_command($socket, "QUIT", [221]);
        fclose($socket);
        return true;
    } catch (Throwable $e) {
        if (is_resource($socket)) {
            fclose($socket);
        }
        error_log("AppCheck email delivery failed: " . $e->getMessage());
        return false;
    }
}
function application_base_url(): string
{
    $configured = rtrim(trim(getenv("APP_BASE_URL") ?: ""), "/");
    if ($configured !== "") {
        return $configured;
    }
    $host = $_SERVER["HTTP_HOST"] ?? "";
    $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
        ? "https"
        : "http";
    return $host ? $scheme . "://" . $host : "";
}
function send_request_notification(string $to, string $name, string $location, string $title, int $requestId): bool
{
    $requestUrl = application_base_url() . "/request.php?id=" . $requestId;
    $subject = "Nova solicitação: " . $location;
    $body =
        "Olá, " . $name . ".\n\n" .
        "Uma nova solicitação foi cadastrada para você:\n" .
        "Local: " . $location . "\n" .
        "Assunto: " . $title . "\n\n" .
        "Acesse o sistema para visualizar: " . $requestUrl . "\n";
    return send_application_email($to, $subject, $body);
}
function send_review_notification(
    string $to,
    string $recipientName,
    string $location,
    string $title,
    int $requestId,
    string $reviewStatus,
    ?string $message = null,
): bool {
    $baseUrl = application_base_url();
    $requestUrl = $baseUrl
        ? $baseUrl . "/request.php?id=" . $requestId
        : "";
    $labels = [
        "completed" => "Solicitação concluída aguardando aprovação",
        "approved" => "Solicitação aprovada",
        "rejected" => "Solicitação reprovada",
    ];
    $subject = ($labels[$reviewStatus] ?? "Atualização da solicitação") . ": " . $location;
    $body =
        "Olá, " . $recipientName . ".\n\n" .
        ($labels[$reviewStatus] ?? "Atualização da solicitação") . "\n" .
        "Local: " . $location . "\n" .
        "Assunto: " . $title . "\n";
    if ($message) {
        $body .= "Observação: " . $message . "\n";
    }
    if ($requestUrl) {
        $body .= "\nAcesse o sistema: " . $requestUrl . "\n";
    }
    return send_application_email($to, $subject, $body);
}
function get_admins(PDO $db): array
{
    return $db
        ->query(
            'SELECT id,name,email FROM users WHERE role="admin" AND email IS NOT NULL AND email<>""',
        )
        ->fetchAll(PDO::FETCH_ASSOC);
}
function compress_uploaded_photo(
    string $source,
    string $sourceMime,
    int $maxSize = 1600,
    int $quality = 75,
): ?array
{
    if (!function_exists("imagecreatefromjpeg") || !function_exists("imagewebp")) {
        return null;
    }
    $image = match ($sourceMime) {
        "image/jpeg" => @imagecreatefromjpeg($source),
        "image/png" => @imagecreatefrompng($source),
        "image/webp" => @imagecreatefromwebp($source),
        default => false,
    };
    if (!$image) {
        return null;
    }
    $width = imagesx($image);
    $height = imagesy($image);
    $scale = min(1, $maxSize / max($width, $height));
    $newWidth = max(1, (int) round($width * $scale));
    $newHeight = max(1, (int) round($height * $scale));
    $resized = imagecreatetruecolor($newWidth, $newHeight);
    imagealphablending($resized, false);
    imagesavealpha($resized, true);
    $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
    imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
    imagecopyresampled(
        $resized,
        $image,
        0,
        0,
        0,
        0,
        $newWidth,
        $newHeight,
        $width,
        $height,
    );
    $output = tempnam(sys_get_temp_dir(), "appcheck-photo-");
    if (!$output || !imagewebp($resized, $output, $quality)) {
        if ($output) @unlink($output);
        return null;
    }
    return [$output, "image/webp"];
}
function save_photos(PDO $db, int $id, string $category): void
{
    if (!in_array($category, ["request", "execution"], true)) {
        throw new RuntimeException("Categoria de foto inválida.");
    }
    if (empty($_FILES["photos"]["name"][0])) {
        return;
    }
    $names = $_FILES["photos"]["name"];
    if (count($names) > 20) {
        throw new RuntimeException("Máximo de 20 fotos por envio.");
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $types = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp",
    ];
    foreach ($names as $i => $name) {
        $err = $_FILES["photos"]["error"][$i];
        if ($err !== UPLOAD_ERR_OK) {
            throw new RuntimeException("Falha ao enviar foto.");
        }
        $tmp = $_FILES["photos"]["tmp_name"][$i];
        if ($_FILES["photos"]["size"][$i] > 8 * 1024 * 1024) {
            throw new RuntimeException("Cada foto deve ter até 8 MB.");
        }
        $mime = $finfo->file($tmp);
        if (!isset($types[$mime]) || !getimagesize($tmp)) {
            throw new RuntimeException("Use fotos JPG, PNG ou WebP.");
        }
        $compressed = compress_uploaded_photo($tmp, $mime);
        $thumbnail = compress_uploaded_photo($tmp, $mime, 480, 65);
        $source = $compressed ? $compressed[0] : $tmp;
        $finalMime = $compressed ? $compressed[1] : $mime;
        $extension = $finalMime === "image/webp" ? "webp" : $types[$mime];
        $stored = bin2hex(random_bytes(16)) . "." . $extension;
        $storedPath = ROOT . "/storage/uploads/" . $stored;
        $moved = $compressed
            ? copy($source, $storedPath)
            : move_uploaded_file($source, $storedPath);
        if ($compressed) {
            @unlink($source);
        }
        if (!$moved) {
            if ($thumbnail) {
                @unlink($thumbnail[0]);
            }
            throw new RuntimeException(
                "Não foi possível armazenar a foto. Verifique as permissões da pasta de uploads.",
            );
        }
        $thumbnailName = null;
        if ($thumbnail) {
            $thumbnailName = bin2hex(random_bytes(16)) . ".webp";
            if (
                !copy(
                    $thumbnail[0],
                    ROOT . "/storage/uploads/" . $thumbnailName,
                )
            ) {
                @unlink($thumbnail[0]);
                @unlink($storedPath);
                throw new RuntimeException(
                    "Não foi possível gerar a miniatura da foto.",
                );
            }
            @unlink($thumbnail[0]);
        }
        $s = $db->prepare(
            "INSERT INTO photos(request_id,stored_name,thumbnail_name,original_name,mime,category) VALUES(?,?,?,?,?,?)",
        );
        $s->execute([
            $id,
            $stored,
            $thumbnailName,
            substr(basename($name), 0, 180),
            $finalMime,
            $category,
        ]);
    }
}
function cleanup(PDO $db): int
{
    $removed = 0;

    $approved = $db->query(
        "SELECT r.id FROM requests r WHERE r.review_status='approved' AND r.approved_at <= datetime('now','-7 days')",
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($approved as $request) {
        $photos = $db->prepare(
            "SELECT stored_name,thumbnail_name FROM photos WHERE request_id=?",
        );
        $photos->execute([$request["id"]]);
        foreach ($photos->fetchAll(PDO::FETCH_ASSOC) as $photo) {
            @unlink(ROOT . "/storage/uploads/" . $photo["stored_name"]);
            if ($photo["thumbnail_name"]) {
                @unlink(ROOT . "/storage/uploads/" . $photo["thumbnail_name"]);
            }
        }
        $delete = $db->prepare("DELETE FROM requests WHERE id=?");
        $delete->execute([$request["id"]]);
        $removed++;
    }

    return $removed;
}

cleanup($db);
