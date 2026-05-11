<?php

/**
 * Minimal URL shortener — one PHP file + config.php (no template engine).
 * Set debug => true in config.php temporarily to see errors on screen.
 */

function generateRandomLink($length = 11)
{
    $chars = '123456789abcdefghijklmnopqrstuvwxyz';
    $out = '';
    $n = strlen($chars);
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, $n - 1)];
    }
    return $out;
}

/**
 * @return string|null
 */
function shortener_request_code()
{
    $pathInfo = isset($_SERVER['PATH_INFO']) ? (string) $_SERVER['PATH_INFO'] : '';
    $pathInfo = trim($pathInfo, '/');
    if ($pathInfo !== '' && strcasecmp($pathInfo, 'index.php') !== 0) {
        return $pathInfo;
    }

    $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    $path = trim((string) parse_url($uri, PHP_URL_PATH), '/');
    if ($path === '' || strcasecmp($path, 'index.php') === 0) {
        return null;
    }
    if (stripos($path, 'index.php/') === 0) {
        $path = trim(substr($path, 10), '/');
    }
    if ($path === '') {
        return null;
    }
    if (!preg_match('/^[a-z0-9]{4,32}$/', $path)) {
        return null;
    }
    $reserved = ['privacy', 'terms', 'termscondition', 'terms_condition', 'robots', 'logo', 'faviconico', 'settings'];
    if (in_array(strtolower($path), $reserved, true)) {
        return null;
    }
    return $path;
}

$configFile = __DIR__ . '/config.php';
if (!is_readable($configFile)) {
    header('HTTP/1.1 503 Service Unavailable');
    header('Content-Type: text/html; charset=utf-8');
    echo '<p>Missing <code>config.php</code>. Copy <code>config.example.php</code> to <code>config.php</code> and set your database credentials and <code>site_url</code>.</p>';
    exit;
}

/** @var array<string, mixed> $config */
$config = require $configFile;
$debug = !empty($config['debug']);

if ($debug) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
    register_shutdown_function(static function () use ($debug) {
        if (!$debug) {
            return;
        }
        $err = error_get_last();
        if ($err === null) {
            return;
        }
        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (!in_array($err['type'], $fatalTypes, true)) {
            return;
        }
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<h1>PHP fatal error</h1><pre>'
            . htmlspecialchars($err['message'] . "\n" . $err['file'] . ':' . $err['line'], ENT_QUOTES, 'UTF-8')
            . '</pre>';
    });
}

try {
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        $config['db_host'],
        $config['db_name']
    );
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $siteUrl = rtrim((string) $config['site_url'], '/');
    $siteHost = (string) $config['site_host'];

    $code = shortener_request_code();
    if ($code !== null) {
        $stmt = $pdo->prepare('SELECT `link` FROM `links` WHERE `code` = ? LIMIT 1');
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        if ($row && !empty($row['link'])) {
            header('Location: ' . $row['link'], true, 302);
            exit;
        }
        header('HTTP/1.1 404 Not Found');
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Not found</title></head><body><p>Short link not found.</p></body></html>';
        exit;
    }

    $link = '';
    $shortLink = '';
    $message = '';
    $messageBad = false;

    if (isset($_POST['shortenen'])) {
        $link = isset($_POST['link']) ? trim((string) $_POST['link']) : '';
        if ($link === '') {
            $message = 'Please enter a URL.';
            $messageBad = true;
        } elseif (filter_var($link, FILTER_VALIDATE_URL) === false) {
            $message = 'Invalid URL. Use a full address starting with http:// or https://';
            $messageBad = true;
        } else {
            $stmt = $pdo->prepare('SELECT `code`, `short_link` FROM `links` WHERE `link` = ? LIMIT 1');
            $stmt->execute([$link]);
            $existing = $stmt->fetch();
            if ($existing) {
                $shortLink = $existing['short_link'];
                $message = 'That URL was already shortened.';
            } else {
                $inserted = false;
                for ($i = 0; $i < 12 && !$inserted; $i++) {
                    $newCode = generateRandomLink();
                    $shortLink = $siteUrl . '/' . $newCode;
                    try {
                        $ins = $pdo->prepare('INSERT INTO `links` (`link`, `code`, `short_link`) VALUES (?, ?, ?)');
                        $ins->execute([$link, $newCode, $shortLink]);
                        $inserted = true;
                        $message = 'Your short link is ready.';
                    } catch (PDOException $e) {
                        $sqlState = $e->errorInfo[0] ?? '';
                        $mysqlErr = (int) ($e->errorInfo[1] ?? 0);
                        if ($sqlState === '23000' || $mysqlErr === 1062) {
                            continue;
                        }
                        throw $e;
                    }
                }
                if (!$inserted) {
                    $message = 'Could not generate a unique short code. Try again.';
                    $messageBad = true;
                    $shortLink = '';
                }
            }
        }
    }

    $h = static function ($s) {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    };

    $year = (int) date('Y');
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Shorten a link · <?php echo $h($siteHost); ?></title>
  <meta name="description" content="Free short links">
  <style>
    :root {
      --bg: #0f1419;
      --card: #1a2332;
      --text: #e7ecf3;
      --muted: #8b9cb3;
      --accent: #3d8bfd;
      --accent-hover: #5ba3ff;
      --danger: #f87171;
      --ok: #4ade80;
      --border: #2d3a4d;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, Ubuntu, sans-serif;
      background: radial-gradient(1200px 600px at 50% -10%, #1e3a5f 0%, var(--bg) 55%);
      color: var(--text);
      line-height: 1.5;
    }
    main {
      max-width: 32rem;
      margin: 0 auto;
      padding: 2.5rem 1.25rem 4rem;
    }
    h1 {
      font-size: 1.5rem;
      font-weight: 700;
      margin: 0 0 0.25rem;
      letter-spacing: -0.02em;
    }
    .sub { color: var(--muted); font-size: 0.95rem; margin-bottom: 2rem; }
    .card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: 0 12px 40px rgba(0,0,0,.25);
    }
    label { display: block; font-size: 0.8rem; color: var(--muted); margin-bottom: 0.35rem; }
    input[type="url"], input[type="text"] {
      width: 100%;
      padding: 0.75rem 0.9rem;
      font-size: 1rem;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: #121a26;
      color: var(--text);
      margin-bottom: 1rem;
    }
    input:focus {
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(61,139,253,.2);
    }
    button[type="submit"] {
      width: 100%;
      padding: 0.85rem;
      font-size: 1rem;
      font-weight: 600;
      border: none;
      border-radius: 8px;
      background: var(--accent);
      color: #fff;
      cursor: pointer;
      transition: background .15s;
    }
    button[type="submit"]:hover { background: var(--accent-hover); }
    .msg {
      margin: 0 0 1rem;
      padding: 0.75rem 1rem;
      border-radius: 8px;
      font-size: 0.9rem;
    }
    .msg.bad { background: rgba(248,113,113,.12); color: var(--danger); border: 1px solid rgba(248,113,113,.25); }
    .msg.ok { background: rgba(74,222,128,.1); color: var(--ok); border: 1px solid rgba(74,222,128,.22); }
    .out-wrap { margin-top: 1.25rem; }
    .out-row { display: flex; gap: 0.5rem; flex-wrap: wrap; }
    .out-row input { flex: 1; min-width: 0; margin-bottom: 0; font-family: ui-monospace, monospace; font-size: 0.9rem; }
    .btn-copy {
      padding: 0.75rem 1rem;
      font-size: 0.9rem;
      font-weight: 600;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: #243044;
      color: var(--text);
      cursor: pointer;
      white-space: nowrap;
    }
    .btn-copy:hover { background: #2c3c54; }
    .btn-copy.copied { border-color: var(--ok); color: var(--ok); }
    footer {
      margin-top: 2.5rem;
      text-align: center;
      font-size: 0.8rem;
      color: var(--muted);
    }
    a.home { color: var(--accent); text-decoration: none; }
    a.home:hover { text-decoration: underline; }
  </style>
</head>
<body>
  <main>
    <h1><a class="home" href="<?php echo $h($siteUrl); ?>/">Short links</a></h1>
    <p class="sub"><?php echo $h($siteHost); ?> — paste a long URL, get a short one.</p>

    <div class="card">
      <?php if ($message !== '') { ?>
        <p class="msg <?php echo $messageBad ? 'bad' : 'ok'; ?>"><?php echo $h($message); ?></p>
      <?php } ?>

      <form method="post" action="" id="form">
        <label for="link">Long URL</label>
        <input type="url" name="link" id="link" placeholder="https://example.com/very/long/path"
               value="<?php echo $h($link); ?>" required autocomplete="url" inputmode="url">

        <button type="submit" name="shortenen" value="1">Shorten</button>
      </form>

      <?php if ($shortLink !== '') { ?>
        <div class="out-wrap">
          <label for="shortout">Short link</label>
          <div class="out-row">
            <input type="text" id="shortout" readonly value="<?php echo $h($shortLink); ?>">
            <button type="button" class="btn-copy" id="copyBtn">Copy</button>
          </div>
        </div>
      <?php } ?>
    </div>

    <footer>© <?php echo $year; ?> <?php echo $h($siteHost); ?></footer>
  </main>

  <script>
    (function () {
      var out = document.getElementById('shortout');
      var btn = document.getElementById('copyBtn');
      if (!out || !btn) return;

      function flash(ok) {
        btn.textContent = ok ? 'Copied' : 'Copy failed';
        btn.classList.toggle('copied', ok);
        if (ok) {
          setTimeout(function () {
            btn.textContent = 'Copy';
            btn.classList.remove('copied');
          }, 2000);
        } else {
          setTimeout(function () { btn.textContent = 'Copy'; }, 2000);
        }
      }

      btn.addEventListener('click', function () {
        var v = out.value;
        out.focus();
        out.select();
        out.setSelectionRange(0, 99999);
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(v).then(function () { flash(true); }).catch(function () {
            try {
              document.execCommand('copy');
              flash(true);
            } catch (e) {
              flash(false);
            }
          });
        } else {
          try {
            document.execCommand('copy');
            flash(true);
          } catch (e) {
            flash(false);
          }
        }
      });
    })();
  </script>
</body>
</html>
    <?php
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    if ($debug) {
        echo '<h1>Debug</h1><pre>' . htmlspecialchars($e->getMessage() . "\n\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString(), ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo '<p>Server error. Set <code>debug</code> to <code>true</code> in <code>config.php</code> temporarily to see details.</p>';
    }
}
