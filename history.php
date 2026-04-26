<?php
include 'config.php';

if (!isLoggedIn()) {
    header("Location: auth.php");
    exit;
}

$userId = (int)$_SESSION['user_id'];
$firstName = explode(' ', trim($_SESSION['username']))[0];

// Clear all logs
if (isset($_GET['clear'])) {
    mysqli_query($conn, "DELETE FROM command_history WHERE user_id = $userId");
    header("Location: history.php");
    exit;
}

// Delete single log
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM command_history WHERE id = $deleteId AND user_id = $userId");
    header("Location: history.php");
    exit;
}

// Fetch logs
$res = mysqli_query($conn, "SELECT * FROM command_history WHERE user_id = $userId ORDER BY created_at DESC LIMIT 50");
$logs = [];
while ($row = mysqli_fetch_assoc($res)) {
    $logs[] = $row;
}
$totalCount = count($logs);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spero | Command History</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        /* ── DESIGN TOKENS ── */
        :root {
            --rose:       #f43f7e;
            --rose-deep:  #d01668;
            --font:       'Plus Jakarta Sans', -apple-system, sans-serif;

            /* Light */
            --body-bg-filter:    brightness(1) saturate(1);
            --overlay:           linear-gradient(160deg,rgba(200,40,110,.18) 0%,rgba(15,5,25,.32) 50%,rgba(8,2,18,.55) 100%);
            --card-bg:           rgba(255,255,255,0.88);
            --card-border:       rgba(255,255,255,0.70);
            --card-shadow:       0 20px 60px rgba(0,0,0,0.14);
            --title-c:           #1e293b;
            --sub-c:             #64748b;
            --btn-back-bg:       rgba(241,245,249,0.90);
            --btn-back-c:        #555;
            --btn-back-hover:    #e2e8f0;
            --btn-clear-bg:      #fee2e2;
            --btn-clear-c:       #ef4444;
            --item-bg:           rgba(248,250,252,0.85);
            --item-border:       #e2e8f0;
            --item-hover-bg:     rgba(255,255,255,0.95);
            --item-hover-shadow: 0 4px 12px rgba(0,0,0,0.06);
            --cmd-c:             #1e293b;
            --reply-c:           #64748b;
            --meta-c:            #94a3b8;
            --badge-bg:          #e0e7ff;
            --badge-c:           #6366f1;
            --delete-c:          #cbd5e1;
            --empty-c:           #94a3b8;
            --scrollbar-thumb:   linear-gradient(180deg, #f43f7e, #d01668);
        }

        /* ── DARK MODE TOKENS ── */
        body.dark-mode {
            --body-bg-filter:    brightness(0.42) saturate(0.55);
            --overlay:           linear-gradient(160deg,rgba(30,8,50,.55) 0%,rgba(20,5,40,.72) 50%,rgba(10,2,25,.88) 100%);
            --card-bg:           rgba(28,10,42,0.88);
            --card-border:       rgba(244,63,126,0.22);
            --card-shadow:       0 20px 60px rgba(0,0,0,0.50);
            --title-c:           #fde8f3;
            --sub-c:             rgba(253,232,243,0.55);
            --btn-back-bg:       rgba(255,255,255,0.08);
            --btn-back-c:        #fde8f3;
            --btn-back-hover:    rgba(255,255,255,0.14);
            --btn-clear-bg:      rgba(239,68,68,0.18);
            --btn-clear-c:       #fca5a5;
            --item-bg:           rgba(35,14,52,0.72);
            --item-border:       rgba(244,63,126,0.18);
            --item-hover-bg:     rgba(55,20,75,0.85);
            --item-hover-shadow: 0 4px 16px rgba(0,0,0,0.28);
            --cmd-c:             #fde8f3;
            --reply-c:           rgba(253,225,240,0.62);
            --meta-c:            rgba(253,225,240,0.38);
            --badge-bg:          rgba(99,102,241,0.22);
            --badge-c:           #a5b4fc;
            --delete-c:          rgba(253,225,240,0.28);
            --empty-c:           rgba(253,225,240,0.40);
            --scrollbar-thumb:   linear-gradient(180deg, #f43f7e, #9d1744);
        }

        /* ── SCROLLBAR ── */
        html { scrollbar-width: thin; scrollbar-color: #f43f7e transparent; }
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb {
            background: var(--scrollbar-thumb);
            border-radius: 10px;
            opacity: 0;
            transition: opacity 0.3s;
        }
        body:hover::-webkit-scrollbar-thumb { opacity: 1; }

        /* ── BACKGROUND ── */
        body {
            font-family: var(--font);
            min-height: 100vh;
            padding: 30px 20px;
            position: relative;
            overflow-x: hidden;
            transition: background 0.6s;
        }
        .bg-layer {
            position: fixed; inset: 0; z-index: 0;
            background: url('https://images.unsplash.com/photo-1522383225653-ed111181a951?q=80&w=2076&auto=format&fit=crop') no-repeat center center / cover;
            filter: var(--body-bg-filter);
            transition: filter 0.7s;
        }
        .bg-layer::before {
            content:''; position:absolute; inset:0;
            background: var(--overlay);
            transition: background 0.7s;
        }

        /* ── PAGE CARD ── */
        .page-card {
            position: relative; z-index: 1;
            background: var(--card-bg);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid var(--card-border);
            border-radius: 24px;
            max-width: 900px;
            margin: 0 auto;
            padding: 36px;
            box-shadow: var(--card-shadow);
            transition: background 0.6s, border-color 0.6s, box-shadow 0.6s;
        }

        /* ── HEADER ── */
        .header-row {
            display: flex; align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            flex-wrap: wrap; gap: 12px;
        }
        .page-title {
            font-size: 1.6rem; font-weight: 800;
            color: var(--title-c);
            transition: color 0.6s;
        }
        .page-title span {
            background: linear-gradient(135deg, #f093fb, #e91e8c);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .page-subtitle { color: var(--sub-c); font-size: 13px; margin-top: 4px; transition: color 0.6s; }

        /* ── BUTTONS ── */
        .btn {
            padding: 9px 18px; border-radius: 18px;
            font-weight: 700; font-size: 13px;
            cursor: pointer; text-decoration: none;
            display: inline-flex; align-items: center; gap: 6px;
            border: none; font-family: var(--font);
            transition: 0.3s;
        }
        .btn-back { background: var(--btn-back-bg); color: var(--btn-back-c); }
        .btn-back:hover { background: var(--btn-back-hover); }
        .btn-clear { background: var(--btn-clear-bg); color: var(--btn-clear-c); }
        .btn-clear:hover { background: #fca5a5; color: #fff; }

        /* ── STATS ── */
        .stats-row { display: flex; gap: 16px; margin-bottom: 24px; flex-wrap: wrap; }
        .stat-pill {
            background: rgba(244,63,126,0.12);
            border: 1px solid rgba(244,63,126,0.28);
            border-radius: 12px; padding: 10px 18px;
            font-size: 13px; font-weight: 700; color: var(--rose);
        }

        /* ── LOG ITEMS ── */
        .logs-list { display: flex; flex-direction: column; gap: 12px; }
        .log-item {
            background: var(--item-bg);
            border: 1px solid var(--item-border);
            border-radius: 14px; padding: 16px 20px;
            display: flex; align-items: flex-start; gap: 14px;
            transition: background 0.2s, box-shadow 0.2s, border-color 0.6s;
        }
        .log-item:hover { background: var(--item-hover-bg); box-shadow: var(--item-hover-shadow); }
        .log-icon {
            width: 38px; height: 38px;
            background: linear-gradient(135deg, #f093fb, #e91e8c);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 16px; flex-shrink: 0;
        }
        .log-body { flex: 1; }
        .log-command { font-weight: 700; font-size: 14px; color: var(--cmd-c); margin-bottom: 4px; transition: color 0.6s; }
        .log-reply { font-size: 13px; color: var(--reply-c); margin-bottom: 4px; transition: color 0.6s; }
        .log-meta { font-size: 11px; color: var(--meta-c); display: flex; gap: 12px; transition: color 0.6s; }
        .action-badge {
            background: var(--badge-bg); color: var(--badge-c);
            font-size: 10px; font-weight: 700;
            padding: 2px 8px; border-radius: 6px;
            transition: background 0.6s, color 0.6s;
        }
        .log-delete { color: var(--delete-c); cursor: pointer; transition: 0.2s; font-size: 14px; padding: 4px; }
        .log-delete:hover { color: #ef4444; }

        /* ── EMPTY STATE ── */
        .empty-state { text-align: center; padding: 60px 20px; color: var(--empty-c); transition: color 0.6s; }
        .empty-state i { font-size: 48px; margin-bottom: 16px; display: block; }

        /* ── UNIVERSAL THIN SCROLLBAR ── */
        html, body {
            overflow-y: overlay !important; 
            background-color: transparent !important;
        }
        ::-webkit-scrollbar { width: 5px !important; }
        ::-webkit-scrollbar-track { background: rgba(0,0,0,0) !important; margin: 5px 0; }
        ::-webkit-scrollbar-thumb { background: rgba(244, 63, 126, 0.3) !important; border-radius: 20px !important; }
        body.dark-mode::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2) !important; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(244, 63, 126, 0.6) !important; }
    </style>
</head>
<body id="history-body">

<div class="bg-layer"></div>

<div class="page-card">
    <div class="header-row">
        <div>
            <div class="page-title">📜 <span>System Logs</span></div>
            <p class="page-subtitle">
                Your Spero voice command history, <?php echo htmlspecialchars($firstName); ?>
            </p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="javascript:history.back()" class="btn btn-back"><i class="fa fa-arrow-left"></i> Back</a>
            <?php if ($totalCount > 0): ?>
                <a href="history.php?clear=1" class="btn btn-clear" onclick="return confirm('Clear all logs?')">
                    <i class="fa fa-trash"></i> Clear All
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($totalCount > 0): ?>
        <div class="stats-row">
            <div class="stat-pill">📊 <?php echo $totalCount; ?> commands recorded</div>
            <?php
            $actions = array_count_values(array_column($logs, 'action_taken'));
            foreach (array_slice($actions, 0, 3) as $action => $count):
            ?>
                <div class="stat-pill">🔹 <?php echo htmlspecialchars($action); ?>: <?php echo $count; ?></div>
            <?php endforeach; ?>
        </div>

        <div class="logs-list">
        <?php foreach ($logs as $log): ?>
            <?php
            $icon = '🎙️';
            if (strpos($log['action_taken'], 'scroll') !== false) $icon = '↕️';
            elseif (strpos($log['action_taken'], 'url') !== false) $icon = '🌐';
            elseif (strpos($log['action_taken'], 'refresh') !== false) $icon = '🔄';
            elseif (strpos($log['action_taken'], 'play') !== false) $icon = '🎵';
            elseif (strpos($log['action_taken'], 'search') !== false) $icon = '🔍';
            ?>
            <div class="log-item">
                <div class="log-icon"><?php echo $icon; ?></div>
                <div class="log-body">
                    <div class="log-command"><?php echo htmlspecialchars($log['command']); ?></div>
                    <div class="log-reply">↳ <?php echo htmlspecialchars($log['ai_reply'] ?? '–'); ?></div>
                    <div class="log-meta">
                        <span><?php echo date('d M y, h:i A', strtotime($log['created_at'])); ?></span>
                        <span class="action-badge"><?php echo htmlspecialchars($log['action_taken'] ?? 'chat'); ?></span>
                        <?php if (!empty($log['url_opened'])): ?>
                            <span title="<?php echo htmlspecialchars($log['url_opened']); ?>">🔗 URL</span>
                        <?php endif; ?>
                    </div>
                </div>
                <a href="history.php?delete=<?php echo $log['id']; ?>" class="log-delete" title="Delete">
                    <i class="fa fa-xmark"></i>
                </a>
            </div>
        <?php endforeach; ?>
        </div>

    <?php else: ?>
        <div class="empty-state">
            <i class="fa fa-microphone-slash"></i>
            <p>No commands recorded yet.<br>Start using Spero's voice features!</p>
        </div>
    <?php endif; ?>
</div>

<script>
function syncTheme() {
    try {
        const dark = window.parent !== window && window.parent.document.body.classList.contains('dark-mode');
        document.getElementById('history-body').classList.toggle('dark-mode', dark);
    } catch(e) {}
}
syncTheme();
window.addEventListener('message', (e) => {
    if (e.data && e.data.type === 'theme_change') {
        document.getElementById('history-body').classList.toggle('dark-mode', !!e.data.dark);
    }
});
</script>
</body>
</html>