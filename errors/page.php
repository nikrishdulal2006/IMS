<?php
$errorCode = isset($errorCode) && in_array($errorCode, [403, 404, 500], true) ? $errorCode : 500;
$errorContent = [
    403 => ['title' => 'Access denied', 'message' => 'You do not have permission to view this page.'],
    404 => ['title' => 'Page not found', 'message' => 'The page may have moved, or the address may be incorrect.'],
    500 => ['title' => 'Something went wrong', 'message' => 'The request could not be completed. Please try again or return to the dashboard.'],
];
$error = $errorContent[$errorCode];
$applicationRoot = realpath(dirname(__DIR__));
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$applicationBase = '';
if ($applicationRoot !== false && $documentRoot !== false) {
    $documentRootPrefix = rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (strncasecmp($applicationRoot, $documentRootPrefix, strlen($documentRootPrefix)) === 0) {
        $applicationBase = '/' . str_replace(
            DIRECTORY_SEPARATOR,
            '/',
            substr($applicationRoot, strlen($documentRootPrefix))
        );
    }
}
http_response_code($errorCode);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $errorCode; ?> | IMS Nepal</title>
    <script src="<?php echo htmlspecialchars($applicationBase, ENT_QUOTES, 'UTF-8'); ?>/assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($applicationBase, ENT_QUOTES, 'UTF-8'); ?>/css/tokens.css?v=3">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($applicationBase, ENT_QUOTES, 'UTF-8'); ?>/css/error.css?v=2">
</head>
<body>
<main class="error-page">
    <a class="error-brand" href="<?php echo htmlspecialchars($applicationBase, ENT_QUOTES, 'UTF-8'); ?>/signin.php">IMS <strong>Nepal</strong></a>
    <section class="error-card" aria-labelledby="error-title">
        <p class="error-code"><?php echo $errorCode; ?></p>
        <h1 id="error-title"><?php echo htmlspecialchars($error['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><?php echo htmlspecialchars($error['message'], ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="error-actions">
            <a class="error-primary" href="<?php echo htmlspecialchars($applicationBase, ENT_QUOTES, 'UTF-8'); ?>/signin.php">Sign in</a>
        </div>
    </section>
</main>
</body>
</html>
