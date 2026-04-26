<?php
$url = isset($_GET['url']) ? filter_var($_GET['url'], FILTER_SANITIZE_URL) : '';
if (!$url || !filter_var($url, FILTER_VALIDATE_URL)) {
    $domain = "Unknown";
    $url = "#";
    $isValid = false;
} else {
    $domain = parse_url($url, PHP_URL_HOST);
    $domain = str_replace('www.', '', $domain);
    $isValid = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spero | Opening <?= htmlspecialchars($domain) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --rose: #f43f7e;
            --rose-deep: #d01668;
            --bg-overlay: linear-gradient(160deg,rgba(200,40,110,.20) 0%,rgba(15,5,25,.38) 50%,rgba(8,2,18,.62) 100%);
            --vignette: radial-gradient(ellipse 82% 78% at 50% 46%, transparent 52%, rgba(5,0,15,.68) 100%);
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #1a0a20;
            overflow: hidden;
            position: relative;
        }

        /* ── BACKGROUND (Matches Spero Theme) ── */
        .bg-layer {
            position: fixed; inset: 0; z-index: -1;
            background: url('https://images.unsplash.com/photo-1522383225653-ed111181a951?q=90&w=2200&auto=format&fit=crop') center center / cover no-repeat;
        }
        .bg-layer::before { content:''; position:absolute; inset:0; background: var(--bg-overlay); }
        .bg-layer::after { content:''; position:absolute; inset:0; background: var(--vignette); }

        /* ── GLASS CARD ── */
        .premium-loader-card {
            display: flex; align-items: center; justify-content: center;
            height: 100vh; width: 100%;
            animation: fadeUp 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .loader-glass {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(28px) saturate(150%);
            -webkit-backdrop-filter: blur(28px) saturate(150%);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 32px;
            padding: 40px 45px; 
            text-align: center;
            max-width: 420px; width: 100%;
            box-shadow: 0 40px 80px rgba(0,0,0,0.15), inset 0 0 0 1px rgba(255,255,255,0.4);
            position: relative;
        }

        .site-icon {
            width: 72px; height: 72px;
            background: rgba(255,255,255,0.8);
            border-radius: 20px;
            margin: 0 auto 20px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border: 1px solid rgba(255,255,255,0.9);
        }
        .site-icon img { width: 40px; height: 40px; border-radius: 8px; }

        h2 { font-size: 1.5rem; font-weight: 800; margin-bottom: 12px; color: #1e293b; letter-spacing: -0.5px; }
        p { opacity: 0.85; margin-bottom: 24px; font-size: 14px; line-height: 1.6; color: #334155; font-weight: 500; }
        
        .url-badge {
            background: rgba(255, 255, 255, 0.5);
            padding: 10px 16px; border-radius: 12px;
            font-size: 13px; color: var(--rose-deep); 
            margin: 20px 0; font-family: monospace; font-weight: 700;
            border: 1px solid rgba(255,255,255,0.8);
            word-break: break-all;
        }

        .launch-btn {
            width: 100%; padding: 16px;
            background: linear-gradient(135deg, #f97bb5, var(--rose));
            border: none; border-radius: 16px;
            color: white; font-size: 15px; font-weight: 800; cursor: pointer;
            transition: 0.3s cubic-bezier(0.25, 1, 0.5, 1);
            box-shadow: 0 10px 20px rgba(244,63,126,.3);
            display: flex; align-items: center; justify-content: center; gap: 8px;
            font-family: inherit;
        }
        .launch-btn:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 15px 25px rgba(244,63,126,.45); 
            background: linear-gradient(135deg, #ff92c5, var(--rose-deep));
        }

        .tip { font-size: 12px; font-weight: 700; color: #64748b; margin-top: 24px; }

        /* ── DARK MODE OVERRIDES ── */
        body.dark-mode .bg-layer::before { background: linear-gradient(160deg,rgba(40,10,30,.7) 0%,rgba(15,5,25,.85) 50%,rgba(8,2,18,.95) 100%); }
        body.dark-mode .loader-glass { 
            background: rgba(35, 15, 45, 0.75); 
            border-color: rgba(244, 63, 126, 0.25);
            box-shadow: 0 40px 80px rgba(0,0,0,0.4);
        }
        body.dark-mode h2 { color: #fdf2f8; }
        body.dark-mode p { color: #cbd5e1; }
        body.dark-mode .site-icon { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.15); box-shadow: 0 10px 25px rgba(0,0,0,0.3); }
        body.dark-mode .url-badge { background: rgba(0,0,0,0.3); border-color: rgba(255,255,255,0.1); color: #f9a8d4; }
        body.dark-mode .tip { color: #94a3b8; }
    </style>
</head>
<body>

<div class="bg-layer"></div>

<div class="premium-loader-card">
    <div class="loader-glass">
        <div class="site-icon">
            <?php if($isValid): ?>
                <img src="https://www.google.com/s2/favicons?sz=64&domain=<?= $domain ?>" alt="<?= $domain ?> icon">
            <?php else: ?>
                <span style="font-size:32px;">⚠️</span>
            <?php endif; ?>
        </div>
        
        <h2>Opening <?= htmlspecialchars(ucfirst($domain)) ?></h2>
        <p>For a seamless and secure experience, this site is launching in its own dedicated layer.</p>
        
        <?php if($isValid): ?>
            <div class="url-badge"><?= htmlspecialchars($url) ?></div>
            
            <button onclick="launchSite()" class="launch-btn">
                Launch Site <i class="fas fa-external-link-alt"></i>
            </button>
            
            <div class="tip">🚀 Tip: Say "Hey Kibo" to control this tab.</div>
        <?php else: ?>
            <div class="url-badge">Invalid Link</div>
            <p style="color:#ef4444; font-weight:700;">Please check the URL and try again.</p>
        <?php endif; ?>
    </div>
</div>

<script>
    // 1. Sync Theme Instantly on load
    if (localStorage.getItem('spero-theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }

    // 2. Listen for theme changes from Spero Index
    window.addEventListener('message', (e) => {
        if (e.data && e.data.type === 'theme_change') {
            document.body.classList.toggle('dark-mode', !!e.data.dark);
        }
    });

    // 3. Launch Function
    const targetUrl = "<?= addslashes($url) ?>";
    function launchSite() {
        if (targetUrl && targetUrl !== "#") {
            // Replace current page with the target site
            window.location.replace(targetUrl); 
        }
    }
</script>

</body>
</html>