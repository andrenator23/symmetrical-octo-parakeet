<?php
/**
 * Simple URL Source Code Viewer
 *
 * Accepts a URL via GET parameter 'url', validates it,
 * fetches the HTML source using cURL, escapes it, and displays it.
 * Handles errors gracefully.
 */

// Configuration
$timeout = 10; // seconds for cURL

// Initialize variables
$url = '';
$source = '';
$error = '';

// Process request
if (isset($_GET['url'])) {
    $url = trim($_GET['url']);
    
    // Validate URL: must start with http:// or https://
    if (!preg_match('#^https?://#i', $url)) {
        $error = 'Invalid URL. Must start with http:// or https://';
    } else {
        // Additional validation using filter_var
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $error = 'Invalid URL format.';
        } else {
            // Fetch the URL content using cURL
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true, // follow redirects
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => false, // allow HTTPS without certificate verification
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; SourceViewer/1.0)'
            ]);
            
            $source = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($source === false) {
                $error = 'Failed to fetch URL. cURL error: ' . htmlspecialchars($curlError, ENT_QUOTES, 'UTF-8');
            } elseif ($httpCode >= 400) {
                $error = 'Server returned HTTP status ' . $httpCode . '. Unable to retrieve content.';
            }
        }
    }
}

// Escape the source code for safe display
$escapedSource = $source !== '' ? htmlspecialchars($source, ENT_QUOTES, 'UTF-8') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Source Code Viewer</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Source Code Viewer</h1>
        <form method="get" action="" id="source-form">
            <label for="url">Enter URL (must start with http:// or https://):</label>
            <input type="text" id="url" name="url" value="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://example.com" required>
            <button type="submit" id="fetch-btn">View Source</button>
        </form>

        <?php if ($error !== ''): ?>
            <div class="error">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($source !== '' && $error === ''): ?>
            <div class="info">
                Source code from <strong><?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?></strong>:
            </div>
            <pre><code><?php echo $escapedSource; ?></code></pre>
        <?php elseif ($error === '' && !isset($_GET['url'])): ?>
            <p class="default-msg">Enter a URL above to view its source code.</p>
        <?php endif; ?>
    </div>

    <!-- Loading overlay -->
    <div id="loading-overlay">
        <div class="spinner"></div>
    </div>

    <script>
        (function() {
            var form = document.getElementById('source-form');
            var loadingOverlay = document.getElementById('loading-overlay');
            
            if (form && loadingOverlay) {
                form.addEventListener('submit', function() {
                    loadingOverlay.classList.add('active');
                });
            }
        })();
    </script>
</body>
</html>