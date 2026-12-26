<?php
/**
 * Material Typecho Theme
 * QQ 评论头像同源代理模块
 * inc/qq-avatar.php
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

use Typecho\Common;
use Typecho\Request;
use Utils\Helper;

if (!defined('MATERIAL_QQ_AVATAR_ROUTE_PREFIX')) {
    define('MATERIAL_QQ_AVATAR_ROUTE_PREFIX', '/avatar/qq/');
}
if (!defined('MATERIAL_QQ_AVATAR_CACHE_TTL')) {
    // 服务端本地缓存保留 14 天。
    define('MATERIAL_QQ_AVATAR_CACHE_TTL', 14 * 86400);
}
if (!defined('MATERIAL_QQ_AVATAR_BROWSER_TTL')) {
    // 浏览器强缓存 1 天，配合 7 天 stale-while-revalidate。
    define('MATERIAL_QQ_AVATAR_BROWSER_TTL', 86400);
}
if (!defined('MATERIAL_QQ_AVATAR_BROWSER_SWR')) {
    define('MATERIAL_QQ_AVATAR_BROWSER_SWR', 7 * 86400);
}
if (!defined('MATERIAL_QQ_AVATAR_STALE_TTL')) {
    // 回源失败但存在旧缓存时的短缓存（10 分钟）。
    define('MATERIAL_QQ_AVATAR_STALE_TTL', 600);
}
if (!defined('MATERIAL_QQ_AVATAR_FALLBACK_TTL')) {
    // 回源失败 302 回退系统默认头像的短缓存（5 分钟）。
    define('MATERIAL_QQ_AVATAR_FALLBACK_TTL', 300);
}
if (!defined('MATERIAL_QQ_AVATAR_MAX_BYTES')) {
    // 单张头像最大允许 512 KB，防止异常响应耗尽内存。
    define('MATERIAL_QQ_AVATAR_MAX_BYTES', 524288);
}
if (!defined('MATERIAL_QQ_AVATAR_TMP_TTL')) {
    // 残留临时文件超过 10 分钟后由 GC 清理。
    define('MATERIAL_QQ_AVATAR_TMP_TTL', 600);
}
if (!defined('MATERIAL_QQ_AVATAR_GC_LIMIT')) {
    // 单次轻量 GC 最多清理的文件数。
    define('MATERIAL_QQ_AVATAR_GC_LIMIT', 100);
}

/**
 * 输出脱敏日志到 PHP 错误日志流（Docker PHP-FPM 环境下输出到容器 stderr）。
 */
function materialQqAvatarLog($level, $message) {
    error_log('[Material QQ Avatar][' . $level . '] ' . $message);
}

/**
 * 返回允许的头像 MIME 与扩展名映射。
 */
function materialQqAvatarAllowedMimes() {
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];
}

/**
 * 返回允许的扩展名与 MIME 映射。
 */
function materialQqAvatarAllowedExts() {
    return [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif'
    ];
}

/**
 * 判断后台是否启用了 QQ 头像代理（单请求内缓存）。
 */
function materialQqAvatarEnabled() {
    static $cachedRaw = null;
    static $cachedEnabled = false;

    $options = Helper::options();
    if (!is_object($options)) {
        return false;
    }

    $raw = (string) $options->qqAvatar;
    if ($cachedRaw === $raw) {
        return $cachedEnabled;
    }

    $cachedRaw = $raw;
    $cachedEnabled = $raw === '1';

    return $cachedEnabled;
}

/**
 * 返回 QQ 头像本地缓存目录。
 */
function materialQqAvatarCacheDir() {
    return rtrim(__TYPECHO_ROOT_DIR__, '/\\') . '/usr/uploads/material-qq-avatar';
}

/**
 * 检查必需的 PHP 扩展是否均已加载。
 */
function materialQqAvatarExtensionsReady() {
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }

    if (!extension_loaded('openssl') || !extension_loaded('curl') || !extension_loaded('fileinfo')) {
        $ready = false;
        return false;
    }

    $ciphers = openssl_get_cipher_methods();
    if (!is_array($ciphers) || !in_array('aes-128-gcm', $ciphers, true)) {
        $ready = false;
        return false;
    }

    $ready = true;
    return true;
}

/**
 * 基于 Typecho 站点 secret 派生独立的加密密钥和盐值密钥。
 */
function materialQqAvatarKeys() {
    static $cachedSecret = null;
    static $cachedKeys = null;

    $options = Helper::options();
    if (!is_object($options)) {
        return null;
    }

    $secret = (string) $options->secret;
    if ($secret === '') {
        return null;
    }

    if ($cachedSecret === $secret && $cachedKeys !== null) {
        return $cachedKeys;
    }

    $cachedSecret = $secret;
    $cachedKeys = [
        'enc' => substr(hash_hmac('sha256', 'material-qq-avatar-enc-v1', $secret, true), 0, 16),
        'salt' => hash_hmac('sha256', 'material-qq-avatar-salt-v1', $secret, true)
    ];

    return $cachedKeys;
}

/**
 * URL-safe Base64 编码。
 */
function materialQqAvatarBase64UrlEncode($binary) {
    return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
}

/**
 * 严格 URL-safe Base64 解码。
 */
function materialQqAvatarBase64UrlDecode($encoded) {
    if (!is_string($encoded) || $encoded === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $encoded)) {
        return false;
    }

    $remainder = strlen($encoded) % 4;
    if ($remainder === 1) {
        return false;
    }
    if ($remainder > 0) {
        $encoded .= str_repeat('=', 4 - $remainder);
    }

    return base64_decode(strtr($encoded, '-_', '+/'), true);
}

/**
 * 对纯 QQ 号进行确定性 AES-128-GCM 加密，保证同一 QQ 生成稳定 URL 以命中浏览器缓存。
 */
function materialQqAvatarEncrypt($qq) {
    if (!is_string($qq) || !preg_match('/^[1-9]\d{4,12}$/', $qq)) {
        return '';
    }

    if (!materialQqAvatarExtensionsReady()) {
        return '';
    }

    $keys = materialQqAvatarKeys();
    if ($keys === null) {
        return '';
    }

    $iv = substr(hash_hmac('sha256', $qq, $keys['salt'], true), 0, 12);
    $tag = '';
    $ciphertext = openssl_encrypt(
        $qq,
        'aes-128-gcm',
        $keys['enc'],
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        '',
        16
    );

    if ($ciphertext === false || strlen($tag) !== 16) {
        return '';
    }

    return materialQqAvatarBase64UrlEncode($iv . $tag . $ciphertext);
}

/**
 * 验签并解密 QQ 头像 Token，失败返回空字符串。
 */
function materialQqAvatarDecrypt($token) {
    if (!is_string($token) || $token === '' || strlen($token) > 128) {
        return '';
    }

    if (!materialQqAvatarExtensionsReady()) {
        return '';
    }

    $keys = materialQqAvatarKeys();
    if ($keys === null) {
        return '';
    }

    $raw = materialQqAvatarBase64UrlDecode($token);
    // 12 字节 IV + 16 字节 GCM Tag + 至少 5 位 QQ 号。
    if ($raw === false || strlen($raw) < 33) {
        return '';
    }

    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $ciphertext = substr($raw, 28);

    $qq = openssl_decrypt(
        $ciphertext,
        'aes-128-gcm',
        $keys['enc'],
        OPENSSL_RAW_DATA,
        $iv,
        $tag
    );

    if (!is_string($qq) || !preg_match('/^[1-9]\d{4,12}$/', $qq)) {
        return '';
    }

    // 二次校验确定性 IV 一致性，拒绝非本逻辑签发的密文。
    $expectedIv = substr(hash_hmac('sha256', $qq, $keys['salt'], true), 0, 12);
    if (!hash_equals($expectedIv, $iv)) {
        return '';
    }

    return $qq;
}

/**
 * 准备缓存目录并写入基础防护文件；可选执行真实读写探针校验。
 */
function materialQqAvatarPrepareCacheDir($verifyReadWrite = false) {
    $dir = materialQqAvatarCacheDir();

    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }
    }

    if (!is_readable($dir) || !is_writable($dir)) {
        return false;
    }

    $indexFile = $dir . '/index.html';
    if (!is_file($indexFile)) {
        if (@file_put_contents($indexFile, '', LOCK_EX) === false) {
            return false;
        }
    }

    $htaccessFile = $dir . '/.htaccess';
    if (!is_file($htaccessFile)) {
        $htaccessContent = "Options -Indexes\n"
            . "<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar)$\">\n"
            . "    <IfModule mod_authz_core.c>\n"
            . "        Require all denied\n"
            . "    </IfModule>\n"
            . "    <IfModule !mod_authz_core.c>\n"
            . "        Deny from all\n"
            . "    </IfModule>\n"
            . "</FilesMatch>\n";
        if (@file_put_contents($htaccessFile, $htaccessContent, LOCK_EX) === false) {
            return false;
        }
    }

    if ($verifyReadWrite) {
        try {
            $suffix = bin2hex(random_bytes(6));
        } catch (Exception $e) {
            $suffix = str_replace('.', '', uniqid('', true));
        }

        $probeFile = $dir . '/.probe-' . $suffix;
        $probePayload = 'material-qq-avatar-probe-' . $suffix;

        if (@file_put_contents($probeFile, $probePayload, LOCK_EX) === false) {
            return false;
        }

        $readBack = @file_get_contents($probeFile);
        $deleted = @unlink($probeFile);

        if ($readBack !== $probePayload || !$deleted) {
            return false;
        }
    }

    return true;
}

/**
 * 后台保存校验规则 1：检查必需 PHP 扩展。
 */
function materialValidateQqAvatarExtensions($value) {
    if ((string) $value !== '1') {
        return true;
    }

    return materialQqAvatarExtensionsReady();
}

/**
 * 后台保存校验规则 2：检查 Typecho 站点密钥并做加解密闭环自检。
 */
function materialValidateQqAvatarSecret($value) {
    if ((string) $value !== '1') {
        return true;
    }

    if (materialQqAvatarKeys() === null) {
        return false;
    }

    $sampleQq = '10001';
    $token = materialQqAvatarEncrypt($sampleQq);
    if ($token === '') {
        return false;
    }

    return materialQqAvatarDecrypt($token) === $sampleQq;
}

/**
 * 后台保存校验规则 3：检查缓存目录可创建与真实可读写权限。
 */
function materialValidateQqAvatarCacheDir($value) {
    if ((string) $value !== '1') {
        return true;
    }

    return materialQqAvatarPrepareCacheDir(true);
}

/**
 * 根据评论邮箱生成同源 QQ 头像代理 URL；不满足条件返回空字符串。
 */
function materialQqAvatarUrl($email) {
    $options = Helper::options();
    if (!is_object($options) || !$options->commentsAvatar || !materialQqAvatarEnabled()) {
        return '';
    }

    $mail = trim((string) $email);
    if (!preg_match('/^([1-9]\d{4,12})@qq\.com$/i', $mail, $matches)) {
        return '';
    }

    $token = materialQqAvatarEncrypt($matches[1]);
    if ($token === '') {
        return '';
    }

    $indexUrl = rtrim((string) $options->index, '/');
    if ($indexUrl === '') {
        return '';
    }

    return $indexUrl . MATERIAL_QQ_AVATAR_ROUTE_PREFIX . $token;
}

/**
 * 查找指定哈希对应的本地缓存文件（按常见后缀顺序命中即返回）。
 */
function materialQqAvatarFindCache($dir, $hash) {
    foreach (materialQqAvatarAllowedExts() as $ext => $mime) {
        $path = $dir . '/' . $hash . '.' . $ext;
        if (!is_file($path) || !is_readable($path)) {
            continue;
        }

        $mtime = @filemtime($path);
        if ($mtime === false) {
            continue;
        }

        return [
            'path' => $path,
            'ext' => $ext,
            'mime' => $mime,
            'mtime' => $mtime
        ];
    }

    return null;
}

/**
 * 通过 cURL 回源拉取腾讯 QQ 头像并校验真实图片 MIME。
 */
function materialQqAvatarFetchUpstream($qq, $hashPrefix) {
    $url = 'https://q2.qlogo.cn/g?b=qq&nk=' . $qq . '&s=100';
    $ch = curl_init($url);
    if ($ch === false) {
        materialQqAvatarLog('ERROR', 'hash=' . $hashPrefix . ' curl_init failed');
        return null;
    }

    $body = '';
    $tooLarge = false;

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_HEADER => false,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_MAXREDIRS => 0,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 4,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'Material-Typecho-QQAvatar-Proxy/1.0',
        CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, &$tooLarge) {
            $length = strlen($chunk);
            if (strlen($body) + $length > MATERIAL_QQ_AVATAR_MAX_BYTES) {
                $tooLarge = true;
                return 0;
            }
            $body .= $chunk;
            return $length;
        }
    ]);

    $ok = curl_exec($ch);
    $curlErrNo = curl_errno($ch);
    $curlError = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (PHP_VERSION_ID < 80000) {
        curl_close($ch);
    }

    if ($tooLarge) {
        materialQqAvatarLog('ERROR', 'hash=' . $hashPrefix . ' upstream response exceeded ' . MATERIAL_QQ_AVATAR_MAX_BYTES . ' bytes');
        return null;
    }

    if (!$ok || $curlErrNo !== 0) {
        materialQqAvatarLog('ERROR', 'hash=' . $hashPrefix . ' upstream curl error (' . $curlErrNo . '): ' . $curlError);
        return null;
    }

    if ($httpCode !== 200 || $body === '') {
        materialQqAvatarLog('ERROR', 'hash=' . $hashPrefix . ' upstream invalid http status=' . $httpCode . ' size=' . strlen($body));
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->buffer($body);
    $allowedMimes = materialQqAvatarAllowedMimes();

    if (!is_string($mime) || !isset($allowedMimes[$mime])) {
        materialQqAvatarLog('ERROR', 'hash=' . $hashPrefix . ' upstream disallowed mime=' . (is_string($mime) ? $mime : 'unknown'));
        return null;
    }

    return [
        'body' => $body,
        'mime' => $mime,
        'ext' => $allowedMimes[$mime]
    ];
}

/**
 * 原子写入缓存文件并清理同哈希的旧后缀文件。
 */
function materialQqAvatarWriteCache($dir, $hash, $ext, $body, $hashPrefix) {
    if (!materialQqAvatarPrepareCacheDir(false)) {
        materialQqAvatarLog('ERROR', 'hash=' . $hashPrefix . ' cache dir unavailable: ' . $dir);
        return '';
    }

    try {
        $suffix = bin2hex(random_bytes(6));
    } catch (Exception $e) {
        $suffix = str_replace('.', '', uniqid('', true));
    }

    $targetPath = $dir . '/' . $hash . '.' . $ext;
    $tmpPath = $targetPath . '.tmp.' . $suffix;

    if (@file_put_contents($tmpPath, $body, LOCK_EX) === false) {
        @unlink($tmpPath);
        materialQqAvatarLog('ERROR', 'hash=' . $hashPrefix . ' failed to write temp cache file');
        return '';
    }

    if (!@rename($tmpPath, $targetPath)) {
        @unlink($tmpPath);
        materialQqAvatarLog('ERROR', 'hash=' . $hashPrefix . ' failed to rename temp cache file');
        return '';
    }

    // 清理同哈希的其他旧后缀文件，避免用户换头像格式变更后留下双份缓存。
    foreach (array_keys(materialQqAvatarAllowedExts()) as $otherExt) {
        if ($otherExt === $ext) {
            continue;
        }
        $otherPath = $dir . '/' . $hash . '.' . $otherExt;
        if (is_file($otherPath)) {
            @unlink($otherPath);
        }
    }

    return $targetPath;
}

/**
 * 1% 概率触发轻量 GC，清理超过 14 天的陈旧缓存文件与残留临时文件。
 */
function materialQqAvatarMaybeGc($dir) {
    try {
        $hit = random_int(1, 100) === 1;
    } catch (Exception $e) {
        $hit = mt_rand(1, 100) === 1;
    }

    if (!$hit || !is_dir($dir)) {
        return;
    }

    $handle = @opendir($dir);
    if ($handle === false) {
        return;
    }

    $now = time();
    $removed = 0;

    while (($entry = readdir($handle)) !== false) {
        if ($removed >= MATERIAL_QQ_AVATAR_GC_LIMIT) {
            break;
        }
        if ($entry === '.' || $entry === '..' || $entry === 'index.html' || $entry === '.htaccess') {
            continue;
        }

        $path = $dir . '/' . $entry;
        if (!is_file($path)) {
            continue;
        }

        $mtime = @filemtime($path);
        if ($mtime === false) {
            continue;
        }

        $isTemp = strpos($entry, '.tmp.') !== false || strpos($entry, '.probe-') === 0;
        $ttl = $isTemp ? MATERIAL_QQ_AVATAR_TMP_TTL : MATERIAL_QQ_AVATAR_CACHE_TTL;

        if (($now - $mtime) > $ttl) {
            if (@unlink($path)) {
                $removed++;
            }
        }
    }

    closedir($handle);
}

/**
 * 清空当前所有输出缓冲，避免空白字符破坏图片二进制流。
 */
function materialQqAvatarClearOutputBuffers() {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
}

/**
 * 清理 Typecho session_start() 自动注入的禁缓存与会话响应头，并按需设置未来的 Expires。
 */
function materialQqAvatarResetCacheHeaders($maxAgeSeconds = 0) {
    header_remove('Pragma');
    header_remove('Expires');
    header_remove('Set-Cookie');

    if ($maxAgeSeconds > 0) {
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $maxAgeSeconds) . ' GMT', true);
    }
}

/**
 * 统一初始化代理响应：清空输出缓冲、清理会话头、设置状态行与基础安全头。
 */
function materialQqAvatarBeginResponse($statusCode, $statusText, $maxAgeSeconds = 0) {
    materialQqAvatarClearOutputBuffers();
    materialQqAvatarResetCacheHeaders($maxAgeSeconds);
    header('HTTP/1.1 ' . $statusCode . ' ' . $statusText, true, $statusCode);
    header('X-Content-Type-Options: nosniff', true);
}

/**
 * 发送纯状态错误响应并终止请求。
 */
function materialQqAvatarSendStatus($statusCode, $statusText, $extraHeaders = []) {
    materialQqAvatarBeginResponse($statusCode, $statusText, 0);
    header('Cache-Control: no-store', true);
    foreach ($extraHeaders as $headerLine) {
        header($headerLine, true);
    }
    exit;
}

/**
 * 校验条件请求头（If-None-Match / If-Modified-Since）。
 */
function materialQqAvatarIsNotModified($etag, $mtime) {
    if (isset($_SERVER['HTTP_IF_NONE_MATCH'])) {
        $rawHeader = trim((string) $_SERVER['HTTP_IF_NONE_MATCH']);
        if ($rawHeader === '*') {
            return true;
        }
        $candidates = explode(',', $rawHeader);
        foreach ($candidates as $candidate) {
            $normalized = trim($candidate);
            if (strpos($normalized, 'W/') === 0) {
                $normalized = substr($normalized, 2);
            }
            if ($normalized === $etag) {
                return true;
            }
        }
        return false;
    }

    if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE'])) {
        $since = strtotime((string) $_SERVER['HTTP_IF_MODIFIED_SINCE']);
        if ($since !== false && $since >= $mtime) {
            return true;
        }
    }

    return false;
}

/**
 * 输出本地缓存图片文件（支持 ETag / Last-Modified / 304 / HEAD）。
 */
function materialQqAvatarOutputFile($filePath, $mime, $cacheControl, $maxAgeSeconds, $isHead, $knownMtime = null) {
    if ($knownMtime !== null) {
        $mtime = $knownMtime;
    } else {
        clearstatcache(true, $filePath);
        $mtime = @filemtime($filePath);
    }
    $size = @filesize($filePath);
    if ($mtime === false || $size === false) {
        return false;
    }

    $etag = '"' . $mtime . '-' . $size . '"';
    $lastModified = gmdate('D, d M Y H:i:s', $mtime) . ' GMT';

    if (materialQqAvatarIsNotModified($etag, $mtime)) {
        materialQqAvatarBeginResponse(304, 'Not Modified', $maxAgeSeconds);
        header('Cache-Control: ' . $cacheControl, true);
        header('ETag: ' . $etag, true);
        header('Last-Modified: ' . $lastModified, true);
        exit;
    }

    materialQqAvatarBeginResponse(200, 'OK', $maxAgeSeconds);
    header('Content-Type: ' . $mime, true);
    header('Content-Length: ' . $size, true);
    header('Cache-Control: ' . $cacheControl, true);
    header('ETag: ' . $etag, true);
    header('Last-Modified: ' . $lastModified, true);

    if (!$isHead) {
        readfile($filePath);
    }
    exit;
}

/**
 * 直接输出内存中的图片字节流（缓存目录异常时的降级输出）。
 */
function materialQqAvatarOutputMemory($body, $mime, $cacheControl, $maxAgeSeconds, $isHead) {
    materialQqAvatarBeginResponse(200, 'OK', $maxAgeSeconds);
    header('Content-Type: ' . $mime, true);
    header('Content-Length: ' . strlen($body), true);
    header('Cache-Control: ' . $cacheControl, true);

    if (!$isHead) {
        echo $body;
    }
    exit;
}

/**
 * 失败回退：302 重定向到 Typecho 系统默认头像逻辑（不传邮箱，零隐私泄露）。
 */
function materialQqAvatarRedirectFallback($archive) {
    $options = Helper::options();
    $rating = (is_object($options) && isset($options->commentsAvatarRating))
        ? (string) $options->commentsAvatarRating
        : null;

    $isSecure = false;
    if (is_object($archive) && isset($archive->request) && method_exists($archive->request, 'isSecure')) {
        $isSecure = (bool) $archive->request->isSecure();
    } elseif (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        $isSecure = true;
    }

    $fallbackUrl = Common::gravatarUrl(null, 40, $rating, '', $isSecure);
    $fallbackUrl = html_entity_decode($fallbackUrl, ENT_QUOTES, 'UTF-8');

    materialQqAvatarBeginResponse(302, 'Found', MATERIAL_QQ_AVATAR_FALLBACK_TTL);
    header('Location: ' . $fallbackUrl, true);
    header('Cache-Control: public, max-age=' . MATERIAL_QQ_AVATAR_FALLBACK_TTL, true);
    exit;
}

/**
 * 从当前请求的归一化 PathInfo 中提取 /avatar/qq/{token} 的 token；不匹配返回 null。
 */
function materialQqAvatarExtractToken($archive = null) {
    $pathInfo = '';
    if (is_object($archive) && isset($archive->request) && method_exists($archive->request, 'getPathInfo')) {
        $pathInfo = (string) $archive->request->getPathInfo();
    } elseif (class_exists(Request::class)) {
        $pathInfo = (string) Request::getInstance()->getPathInfo();
    }

    if ($pathInfo === '') {
        return null;
    }

    $pattern = '#^' . preg_quote(MATERIAL_QQ_AVATAR_ROUTE_PREFIX, '#') . '([^/]+)$#';
    if (!preg_match($pattern, $pathInfo, $matches)) {
        return null;
    }

    return $matches[1];
}

/**
 * 拦截并处理同源 QQ 头像代理请求（在 themeInit 中最先执行）。
 */
function materialHandleQqAvatarRequest($archive = null) {
    $token = materialQqAvatarExtractToken($archive);
    if ($token === null) {
        return;
    }

    // 尽早释放 Typecho 开启的 Session 文件锁，避免并发加载多个头像时互相阻塞。
    if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    if (!materialQqAvatarEnabled()) {
        materialQqAvatarSendStatus(404, 'Not Found');
    }

    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    if ($method !== 'GET' && $method !== 'HEAD') {
        materialQqAvatarSendStatus(405, 'Method Not Allowed', ['Allow: GET, HEAD']);
    }
    $isHead = $method === 'HEAD';

    $qq = materialQqAvatarDecrypt($token);
    if ($qq === '') {
        materialQqAvatarLog('WARN', 'token decrypt or verify failed');
        materialQqAvatarSendStatus(400, 'Bad Request');
    }

    $keys = materialQqAvatarKeys();
    if ($keys === null) {
        materialQqAvatarLog('ERROR', 'missing site secret during request');
        materialQqAvatarRedirectFallback($archive);
    }

    $hash = hash_hmac('sha256', $qq, $keys['salt']);
    $hashPrefix = substr($hash, 0, 8);
    $cacheDir = materialQqAvatarCacheDir();
    $normalCacheControl = 'public, max-age=' . MATERIAL_QQ_AVATAR_BROWSER_TTL
        . ', stale-while-revalidate=' . MATERIAL_QQ_AVATAR_BROWSER_SWR;

    // 1. 优先命中有效本地缓存（14 天内）。
    $cached = materialQqAvatarFindCache($cacheDir, $hash);
    if ($cached !== null && (time() - $cached['mtime']) < MATERIAL_QQ_AVATAR_CACHE_TTL) {
        materialQqAvatarOutputFile(
            $cached['path'],
            $cached['mime'],
            $normalCacheControl,
            MATERIAL_QQ_AVATAR_BROWSER_TTL,
            $isHead,
            $cached['mtime']
        );
    }

    // 2. 缓存未命中或已满 14 天，回源腾讯拉取最新头像。
    $upstream = materialQqAvatarFetchUpstream($qq, $hashPrefix);
    if ($upstream !== null) {
        $writtenPath = materialQqAvatarWriteCache(
            $cacheDir,
            $hash,
            $upstream['ext'],
            $upstream['body'],
            $hashPrefix
        );

        if ($writtenPath !== '') {
            materialQqAvatarMaybeGc($cacheDir);
            materialQqAvatarOutputFile(
                $writtenPath,
                $upstream['mime'],
                $normalCacheControl,
                MATERIAL_QQ_AVATAR_BROWSER_TTL,
                $isHead
            );
        }

        // 缓存目录运行期异常时降级为直接透传内存图片。
        materialQqAvatarOutputMemory(
            $upstream['body'],
            $upstream['mime'],
            $normalCacheControl,
            MATERIAL_QQ_AVATAR_BROWSER_TTL,
            $isHead
        );
    }

    // 3. 回源失败：若存在过期旧缓存则优先降级返回，否则 302 回退 Typecho 系统默认头像。
    if ($cached !== null) {
        $staleCacheControl = 'public, max-age=' . MATERIAL_QQ_AVATAR_STALE_TTL;
        materialQqAvatarOutputFile(
            $cached['path'],
            $cached['mime'],
            $staleCacheControl,
            MATERIAL_QQ_AVATAR_STALE_TTL,
            $isHead,
            $cached['mtime']
        );
    }

    materialQqAvatarRedirectFallback($archive);
}
