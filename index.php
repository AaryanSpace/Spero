<?php
session_start();
$isLoggedIn = isset($_SESSION['user_id']) ? 'true' : 'false';
$fullName = isset($_SESSION['username']) ? $_SESSION['username'] : "Guest";
$firstName = explode(' ', trim($fullName))[0];
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <meta name="theme-color" content="#f093fb" id="theme-color-meta">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Spero Browser</title>
    <link rel="manifest" href="manifest.json">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        const IS_LOGGED_IN = <?php echo $isLoggedIn; ?>;
        const CURRENT_USER = "<?php echo htmlspecialchars($firstName); ?>";
        const USER_ID = <?php echo $userId; ?>;
    </script>

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: url('https://images.unsplash.com/photo-1522383225653-ed111181a951?q=80&w=2076&auto=format&fit=crop') no-repeat center center fixed;
            background-size: cover;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            color: #1e293b;
        }

        /* ===== TOP ADDRESS BAR ===== */
        .top-bar {
            background: #e8337a;        /* lighter rose — was #d81b7e */
            border-bottom: none;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            z-index: 1000;
            flex-shrink: 0;
            min-height: 56px;
        }

        /* Dark mode top-bar — soft dark, not jet black */
        body.dark-mode .top-bar { background: #2a1a30; }

        .nav-btns {
            display: flex;
            gap: 3px;
            flex-shrink: 0;
        }

        .nav-btn {
            background: rgba(255,255,255,0.15);
            border: none;
            border-radius: 9px;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 15px;
            color: white;
            transition: background 0.15s;
        }
        .nav-btn:hover { background: rgba(255,255,255,0.28); }

        .address-box {
            flex: 1;
            background: rgba(255,255,255,0.18);
            border-radius: 22px;
            padding: 8px 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(255,255,255,0.3);
            min-width: 0;
            transition: background 0.2s;
        }
        .address-box:focus-within {
            background: rgba(255,255,255,0.96);
        }
        .address-box:focus-within input { color: #222; }
        .address-box:focus-within .addr-lock { color: #22c55e; }

        .addr-lock { color: rgba(255,255,255,0.85); font-size: 12px; flex-shrink: 0; }

        .address-box input {
            border: none;
            background: transparent;
            flex: 1;
            font-size: 14px;
            font-weight: 600;
            color: rgba(255,255,255,0.95);
            outline: none;
            min-width: 0;
        }
        .address-box input::placeholder { color: rgba(255,255,255,0.6); }

        .top-right {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
        }

        /* Icon buttons in top-right */
        .tb-icon-btn {
            background: rgba(255,255,255,0.15);
            border: none;
            border-radius: 9px;
            width: 38px; height: 38px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; color: white; font-size: 17px;
            transition: background 0.15s; flex-shrink: 0;
        }
        .tb-icon-btn:hover { background: rgba(255,255,255,0.28); }

        .mode-pills {
            display: flex;
            background: rgba(255,255,255,0.18);
            border-radius: 14px;
            padding: 3px;
            gap: 2px;
        }

        .mode-pill {
            padding: 5px 11px;
            border-radius: 11px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
            color: rgba(255,255,255,0.85);
            border: none;
            background: transparent;
            white-space: nowrap;
        }
        .mode-pill.active {
            background: white;
            color: #d81b7e;
            box-shadow: 0 1px 4px rgba(0,0,0,0.15);
        }

        /* Profile button */
        .profile-btn {
            width: 38px; height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fff 0%, #ffd6f0 100%);
            display: flex; align-items: center; justify-content: center;
            font-weight: 900; font-size: 15px;
            color: #d81b7e; cursor: pointer;
            border: 2px solid rgba(255,255,255,0.7);
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            transition: transform 0.15s, box-shadow 0.15s;
            flex-shrink: 0;
        }
        .profile-btn:hover { transform: scale(1.08); box-shadow: 0 4px 14px rgba(0,0,0,0.25); }

        .auth-link {
            padding: 6px 15px;
            background: white;
            color: #d81b7e;
            border-radius: 16px;
            font-size: 13px; font-weight: 700;
            text-decoration: none;
            border: none;
            transition: 0.2s;
            flex-shrink: 0;
        }
        .auth-link:hover { background: #fce4ec; }

        /* ===== PROFILE DROPDOWN PANEL (Premium Glass) ===== */
        .profile-panel-overlay {
            position: fixed; inset: 0; z-index: 1100;
            display: none;
        }
        .profile-panel-overlay.open { display: block; }

        .profile-panel {
            position: fixed;
            top: 66px; right: 14px;
            width: min(340px, calc(100vw - 28px));
            background: rgba(255, 255, 255, 0.85); /* Frosted Glass */
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 24px;
            box-shadow: 0 24px 64px rgba(0,0,0,0.15), inset 0 0 0 1px rgba(255,255,255,0.4);
            z-index: 1101;
            overflow: hidden;
            animation: panelDrop 0.3s cubic-bezier(0.34,1.4,0.64,1);
        }

        @keyframes panelDrop {
            from { opacity:0; transform: translateY(-15px) scale(0.95); }
            to   { opacity:1; transform: translateY(0) scale(1); }
        }

        /* Profile header card */
        .pp-header {
            background: transparent;
            padding: 28px 20px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(0,0,0,0.06);
        }
        .pp-avatar {
            width: 72px; height: 72px;
            background: linear-gradient(135deg, #f48fb1, #d81b7e);
            border-radius: 50%;
            margin: 0 auto 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 28px; font-weight: 900; color: white;
            border: 4px solid rgba(255,255,255,0.8);
            box-shadow: 0 6px 20px rgba(216,27,126,0.35);
        }
        .pp-name { font-size: 1.1rem; font-weight: 800; color: #1e293b; }
        .pp-email { font-size: 12px; color: #64748b; margin-top: 4px; font-weight: 600; }

        /* Panel items */
        .pp-section { padding: 10px 0; border-bottom: 1px solid rgba(0,0,0,0.06); }
        .pp-section:last-child { border-bottom: none; }
        .pp-item {
            display: flex; align-items: center; gap: 14px;
            padding: 12px 20px; cursor: pointer;
            font-size: 13.5px; font-weight: 700; color: #333;
            transition: background 0.2s, color 0.2s;
            text-decoration: none;
            border: none; background: transparent; width: 100%; text-align: left;
        }
        .pp-item:hover { background: rgba(244, 63, 126, 0.08); color: #d81b7e; }
        .pp-item-icon {
            width: 32px; height: 32px;
            background: rgba(0,0,0,0.04); border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; flex-shrink: 0; transition: background 0.2s;
        }
        .pp-item:hover .pp-item-icon { background: rgba(244, 63, 126, 0.15); }

        .pp-logout { padding: 14px 20px; background: transparent; }
        .pp-logout-btn {
            width: 100%; padding: 11px;
            background: rgba(254, 226, 226, 0.5); border: 1.5px solid rgba(248, 113, 113, 0.3);
            border-radius: 12px; color: #dc2626;
            font-size: 13px; font-weight: 800; cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: 0.2s; font-family: inherit;
        }
        .pp-logout-btn:hover { background: rgba(254, 226, 226, 0.9); border-color: #ef4444; }

        /* Dark Mode Overrides for Profile Panel */
        body.dark-mode .profile-panel { 
            background: rgba(35, 15, 45, 0.80); 
            border-color: rgba(244, 63, 126, 0.25);
            box-shadow: 0 24px 64px rgba(0,0,0,0.4);
        }
        body.dark-mode .pp-header, body.dark-mode .pp-section { border-color: rgba(255,255,255,0.08); }
        body.dark-mode .pp-name { color: #fde8f3; }
        body.dark-mode .pp-email { color: #a18b9e; }
        body.dark-mode .pp-item { color: #e2d1df; }
        body.dark-mode .pp-item:hover { background: rgba(244, 63, 126, 0.15); color: #f9a8d4; }
        body.dark-mode .pp-item-icon { background: rgba(255,255,255,0.08); }
        body.dark-mode .pp-logout-btn { 
            background: rgba(220, 38, 38, 0.15); 
            border-color: rgba(220, 38, 38, 0.3); 
            color: #fca5a5; 
        }
        body.dark-mode .pp-logout-btn:hover { background: rgba(220, 38, 38, 0.25); border-color: rgba(220, 38, 38, 0.6); }

/* ═══════════════════════════════════════
           DARK MODE — Deep integration & Fixes
        ═══════════════════════════════════════ */
        body.dark-mode { color: #ede0f0; }
        body.dark-mode .top-bar { background: #2a1a30 !important; }
        
        /* Tabs Bar Dark Mode Fix */
        body.dark-mode .tabs-bar { 
            background: #221428 !important; 
            border-bottom: 1px solid rgba(255,255,255,0.08) !important; 
        }
        
        /* Bottom Bar Dark Mode Fix */
        body.dark-mode .bottom-bar {
            background: rgba(25, 12, 30, 0.95) !important;
            border-top: 1px solid rgba(255,255,255,0.1) !important;
        }
        body.dark-mode .live-bar {
            background: rgba(0, 0, 0, 0.4) !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
        }
        
        /* Text Visibility Fixes */
        body.dark-mode .spero-brand { color: #ffffff !important; } /* SPERO logo bright */
        body.dark-mode #ai-status { color: #d8b4e2 !important; } /* Ready text bright */
        body.dark-mode #live-text { color: #f9a8d4 !important; } /* You: text pink */
        
        body.dark-mode .credit-box { background: #2a1a30 !important; }
        body.dark-mode .credit-box h2 { color: #f9a8d4 !important; }
        body.dark-mode .credit-box p { color: #d8b4e2 !important; }
        /* ═══════════════════════════════════════
           TABS BAR — modern pill style
        ═══════════════════════════════════════ */
        .tabs-bar {
            background: #d42c72;        /* lighter than navbar — was #c4175f */
            border-bottom: 2px solid rgba(0,0,0,0.10);
            padding: 7px 12px 7px;
            display: flex;
            align-items: center;
            gap: 5px;
            flex-shrink: 0;
            overflow-x: auto;
            scrollbar-width: none;
            min-height: 46px;
        }
        .tabs-bar::-webkit-scrollbar { display: none; }

        /* Each tab is a full pill, not a bottom-open tab */
        .tab-item {
            padding: 6px 14px;
            background: rgba(255,255,255,0.18);
            border-radius: 100px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 7px;
            transition: background 0.18s, color 0.18s, box-shadow 0.18s;
            border: 1px solid rgba(255,255,255,0.25);
            color: rgba(255,255,255,0.85);
            white-space: nowrap;
            max-width: 190px;
            min-height: 30px;
            user-select: none;
        }
        .tab-item:hover {
            background: rgba(255,255,255,0.28);
            color: #fff;
        }
        .tab-item.active {
            background: #fff;
            color: #c4175f;
            border-color: transparent;
            box-shadow: 0 2px 12px rgba(0,0,0,0.18);
        }

        .tab-favicon {
            width: 14px; height: 14px;
            border-radius: 3px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .tab-close {
            width: 18px; height: 18px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 10px;
            transition: 0.15s;
            opacity: 0.6;
            flex-shrink: 0;
        }
        .tab-close:hover { background: rgba(196,23,95,0.15); opacity: 1; }
        .tab-item.active .tab-close:hover { background: #fce4ec; }

        /* New tab button */
        .new-tab-btn {
            width: 30px; height: 30px;
            background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            color: rgba(255,255,255,0.9);
            transition: 0.18s;
            display: flex; align-items: center; justify-content: center;
            font-weight: 300;
            line-height: 1;
            flex-shrink: 0;
        }
        .new-tab-btn:hover {
            background: rgba(255,255,255,0.32);
            transform: rotate(90deg);
        }

        /* ===== BROWSER FRAME AREA ===== */
        .browser-area {
            flex: 1;
            position: relative;
            overflow: hidden;
            
        }

        .browser-frame {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            border: none;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.15s;
            background: transparent !important; /* White background hatane ke liye */
        }

        .browser-frame.active {
            opacity: 1;
            pointer-events: all;
        }

        /* ===== BOTTOM SPERO BAR ===== */
        .bottom-bar {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-top: 1px solid rgba(255,255,255,0.65);
            padding: 0 20px;
            height: 58px;
            display: flex;
            align-items: center;
            gap: 16px;
            flex-shrink: 0;
            z-index: 1000;
        }

        .spero-brand {
            font-size: 15px;
            font-weight: 900;
            color: #1e293b;
            letter-spacing: 1.5px;
            white-space: nowrap;
        }

        .spero-badge {
            font-size: 8px;
            background: linear-gradient(135deg, #f093fb, #f5576c);
            color: white;
            padding: 3px 7px;
            border-radius: 8px;
            font-weight: 800;
            margin-left: 4px;
            vertical-align: middle;
        }

        .live-bar {
            flex: 1;
            background: rgba(255,255,255,0.65);
            border-radius: 18px;
            padding: 8px 16px;
            border: 1px solid rgba(255,255,255,0.8);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        #live-text {
            color: #e91e8c;
            font-size: 13px;
            font-weight: 700;
            flex: 1;
        }

        .mic-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
            animation: blink 2s infinite;
        }

        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }

        #ai-status {
            font-size: 12px;
            font-weight: 600;
            color: #555;
            min-width: 180px;
            text-align: right;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ===== CREDIT POPUP ===== */
        .credit-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.6);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .credit-box {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 400px;
            width: 90%;
            text-align: center;
            box-shadow: 0 30px 60px rgba(0,0,0,0.2);
        }

        .credit-box h2 { color: #e91e8c; margin-bottom: 12px; font-size: 1.5rem; }
        .credit-box p { color: #555; margin-bottom: 20px; line-height: 1.6; }

        .btn-pink {
            display: inline-block;
            background: linear-gradient(135deg, #f093fb, #f5576c);
            color: white;
            padding: 12px 28px;
            border-radius: 20px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: 0.3s;
        }
        .btn-pink:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(240,80,120,0.35); }

        /* ===== GESTURE INDICATOR ===== */
/* Before — showed video preview */
#gesture-cam { width: 180px; display: none; }

/* After — completely invisible, 1px hidden in corner */
#gesture-cam { width: 1px; height: 1px; opacity: 0; z-index: -1; }

        #air-mouse-canvas { display: none !important; visibility: hidden !important; }

        #gesture-label {
            position: fixed;
            bottom: 70px;
            right: 16px;
            background: rgba(233,30,140,0.85);
            color: white;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
            z-index: 501;
            display: none;
        }

        /* Logout btn */
        .logout-link {
            font-size: 12px;
            color: #ef4444;
            text-decoration: none;
            font-weight: 700;
            padding: 5px 10px;
            border: 1px solid #ef4444;
            border-radius: 10px;
            transition: 0.2s;
        }
        .logout-link:hover { background: #ef4444; color: white; }

        /* History link */
        .history-link {
            font-size: 12px;
            color: #e91e8c;
            text-decoration: none;
            font-weight: 700;
        }
        .history-link:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            .mode-pills { display: none; }
            #ai-status { display: none; }
            .address-box { max-width: none; }
            .nav-btns .nav-btn:nth-child(2) { display: none; }
        }
        @media (max-width: 480px) {
            .top-bar { gap: 5px; padding: 6px 8px; min-height: 50px; }
            .nav-btn { width: 34px; height: 34px; font-size: 13px; }
            .profile-btn { width: 34px; height: 34px; font-size: 13px; }
            .tb-icon-btn { width: 34px; height: 34px; font-size: 15px; }
            .profile-panel { top: 56px; }
        }
    </style>
</head>
<body>

    <!-- TOP BAR -->
    <div class="top-bar">
        <!-- Nav buttons -->
        <div class="nav-btns">
            <button class="nav-btn" onclick="navBack()" title="Back"><i class="fa fa-arrow-left"></i></button>
            <button class="nav-btn" onclick="navForward()" title="Forward"><i class="fa fa-arrow-right"></i></button>
            <button class="nav-btn" onclick="navRefresh()" title="Refresh"><i class="fa fa-rotate-right"></i></button>
            <button class="nav-btn" onclick="navHome()" title="Home"><i class="fa fa-house"></i></button>
        </div>

        <!-- Address bar -->
        <div class="address-box">
            <i class="fa fa-shield-halved addr-lock"></i>
            <input type="text" id="url-input" value="spero://home" placeholder="Search or enter web address" onkeydown="if(event.key==='Enter'){navigateToUrl(this.value);}">
        </div>

        <!-- Right side icons -->
        <div class="top-right">
            <!-- Mode pills (hidden on mobile) -->
            <div class="mode-pills" id="mode-pills-bar">
                <button class="mode-pill active" id="mode-voice" onclick="setMode('voice')">🎙️ Voice</button>
                <button class="mode-pill" id="mode-gesture" onclick="setMode('gesture')">🖱️ Air Mouse</button>
                <button class="mode-pill" id="mode-both" onclick="setMode('both')">⚡ Both</button>
                <!-- Hidden for now since eye tracking is still in early testing and can be buggy/confusing for users. Will bring back later when it's more polished. -->
                <!-- <button class="mode-pill" id="mode-eye" onclick="setMode('eye')">👁️ Eye</button> -->
            </div>
                <button class="tb-icon-btn" onclick="openInTab('about.php', '✨ About Spero')" title="About Spero">✨</button>
            <!-- Logs icon -->
            <?php if(isset($_SESSION['user_id'])): ?>
            <button class="tb-icon-btn" onclick="openInTab('history.php', '📜 Kibo Logs')" title="Kibo Logs">📜</button>
            <?php endif; ?>

            <!-- Theme toggle -->
            <button class="tb-icon-btn" id="theme-toggle-btn" onclick="toggleTheme()" title="Toggle Dark/Light mode">🌙</button>

            <!-- Profile or Sign In -->
            <?php if(isset($_SESSION['user_id'])): ?>
                <div class="profile-btn" id="profile-btn" onclick="openProfilePanel()" title="<?php echo htmlspecialchars($fullName); ?>">
                    <?php echo strtoupper(substr($firstName,0,1)); ?>
                </div>
            <?php else: ?>
                <a href="auth.php" class="auth-link" id="auth-link">Sign In</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== PROFILE PANEL ===== -->
    <?php if(isset($_SESSION['user_id'])): ?>
    <div class="profile-panel-overlay" id="profile-panel-overlay" onclick="closeProfilePanel()">
    </div>
    <div class="profile-panel" id="profile-panel" style="display:none;">
        <!-- Header -->
        <div class="pp-header">
            <div class="pp-avatar"><?php echo strtoupper(substr($firstName,0,1)); ?></div>
            <div class="pp-name"><?php echo htmlspecialchars($fullName); ?></div>
            <div class="pp-email">Spero Browser Member</div>
        </div>

        <!-- AI Controls -->
        <div class="pp-section">
            <button class="pp-item" onclick="setMode('voice'); closeProfilePanel()">
                <span class="pp-item-icon">🎙️</span> Kibo Voice AI
            </button>
            <button class="pp-item" onclick="setMode('gesture'); closeProfilePanel()">
                <span class="pp-item-icon">🖱️</span> Air Mouse Control
            </button>
            <!-- Hidden for now since eye tracking is still in early testing and can be buggy/confusing for users. Will bring back later when it's more polished. -->
            <!-- <button class="pp-item" onclick="setMode('eye'); closeProfilePanel()">
                <span class="pp-item-icon">👁️</span> Eye Tracking (Kibo)
            </button> -->
            <button class="pp-item" onclick="setMode('both'); closeProfilePanel()">
                <span class="pp-item-icon">⚡</span> Both Modes
            </button>
        </div>

        <!-- Browser -->
        <div class="pp-section">
            <button class="pp-item" onclick="openInTab('history.php', '📜 Kibo Logs'); closeProfilePanel()">
                <span class="pp-item-icon">📜</span> Kibo Command Logs
            </button>
            <button class="pp-item" onclick="openInTab('learn_gestures.php', '✋ Gestures'); closeProfilePanel()">
                <span class="pp-item-icon">✋</span> Learn Gestures
            </button>
            <button class="pp-item" onclick="openInTab('about.php', '✨ About Spero'); closeProfilePanel()">
                <span class="pp-item-icon">✨</span> About Spero
            </button>
                        <button class="pp-item" onclick="toggleTheme(); closeProfilePanel()">
                <span class="pp-item-icon" id="pp-theme-icon">🌙</span> <span id="pp-theme-label">Dark Mode</span>
            </button>
        </div>

        <!-- Logout -->
        <div class="pp-logout">
            <button class="pp-logout-btn" onclick="location.href='logout.php'">
                <i class="fa fa-sign-out-alt"></i> Sign Out
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- TABS BAR -->
    <div class="tabs-bar" id="tabs-bar">
        <div class="tab-item active" id="tab-home" onclick="switchTab('home')">
            🏠 <span>Home</span>
        </div>
        <button class="new-tab-btn" onclick="openNewTab()" title="New Tab">＋</button>
    </div>

    <!-- BROWSER AREA -->
    <div class="browser-area" id="browser-area">
        <iframe
            id="spero-frame-home"
            src="home.php"
            class="browser-frame active"
            name="spero-frame-home"
            allow="microphone; camera; geolocation"
        ></iframe>
    </div>
    <!-- <div class="browser-area" id="browser-area">
            <webview
                id="spero-frame-home"
                src="home.php"
                class="browser-frame active"
                allowpopups
            ></webview>
        </div> -->

    <!-- BOTTOM SPERO BAR -->
    <div class="bottom-bar">
        <div class="spero-brand">SPERO<span class="spero-badge">KIBO</span></div>

        <div class="live-bar">
            <div class="mic-indicator" id="mic-dot"></div>
            <span id="live-text">Say "Hey Kibo" to start...</span>
        </div>

        <div id="ai-status">Ready ✓</div>
    </div>

    <!-- CREDIT POPUP (3 free commands) -->
    <div class="credit-overlay" id="credit-popup">
        <div class="credit-box">
            <h2>🔐 Free Limit Reached</h2>
            <p>You've used your 3 free guest commands.<br>Sign in to unlock unlimited Kibo AI access.</p>
            <button class="btn-pink" onclick="document.getElementById('credit-popup').style.display='none'; switchToAuthPage();">
                Sign In / Sign Up
            </button>
        </div>
    </div>

    <!-- ONBOARDING MODAL: "What should I call you?" (shown after first signup) -->
    <?php if (isset($_GET['welcome']) && isset($_SESSION['show_onboarding'])): ?>
    <div id="onboarding-overlay" style="
        position:fixed; inset:0; background:rgba(15, 5, 20, 0.7); z-index:99999;
        display:flex; align-items:center; justify-content:center;
        backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px);
        animation: fadeInOv 0.4s ease;
    ">
    <style>
        @keyframes fadeInOv { from { opacity:0; } to { opacity:1; } }
        @keyframes slideUpCard { from { opacity:0; transform:translateY(50px) scale(0.95); } to { opacity:1; transform:translateY(0) scale(1); } }
        .ob-card { animation: slideUpCard 0.6s cubic-bezier(0.22, 1, 0.36, 1) both; }
    </style>
    <div class="ob-card" style="
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(32px); -webkit-backdrop-filter: blur(32px);
        border: 1px solid rgba(255, 255, 255, 0.6);
        border-radius: 36px;
        padding: 56px 48px; max-width: 480px; width: 92%;
        text-align: center;
        box-shadow: 0 40px 100px rgba(0,0,0,0.3), inset 0 0 0 1px rgba(255,255,255,0.5);
        position: relative; overflow: hidden;
    ">
        <div style="position:absolute;top:0;left:0;right:0;height:6px;background:linear-gradient(90deg,#f093fb,#e91e8c,#f5576c);"></div>

        <div style="font-size:2.4rem;font-weight:900;letter-spacing:2px;color:#1e293b;margin-bottom:2px;text-shadow:0 4px 12px rgba(0,0,0,0.1);">SPERO</div>
        <div style="font-size:12px;color:#e91e8c;font-weight:800;letter-spacing:1.5px;margin-bottom:32px;">POWERED BY KIBO AI</div>

        <div style="font-size:56px;margin-bottom:20px;filter:drop-shadow(0 10px 15px rgba(0,0,0,0.15));">👋</div>

        <h2 style="font-size:1.65rem;font-weight:800;color:#1e293b;margin-bottom:12px;line-height:1.2;letter-spacing:-0.5px;">
            Before we get started,<br>what should I call you?
        </h2>
        <p style="font-size:14px;color:#555;margin-bottom:36px;line-height:1.6;font-weight:500;">
            I'm Kibo, your AI assistant inside Spero Browser.<br>
            Tell me your preferred name and I'll personalise everything for you.
        </p>

        <div style="position:relative;margin-bottom:24px;">
            <input type="text" id="ob-name-input"
                placeholder="Enter your name..."
                value="<?php echo htmlspecialchars(explode(' ', trim($_SESSION['username']))[0]); ?>"
                style="
                    width:100%; padding:18px 24px;
                    border:2px solid rgba(255,255,255,0.8); border-radius:20px;
                    font-size:16px; font-weight:800; color:#1e293b;
                    outline:none; transition:0.3s; text-align:center;
                    font-family:inherit; background:rgba(255,255,255,0.6);
                    box-shadow: inset 0 2px 6px rgba(0,0,0,0.04);
                "
                oninput="document.getElementById('ob-greeting').textContent = this.value ? 'Nice to meet you, ' + this.value + '!' : ''"
                onfocus="this.style.borderColor='#e91e8c'; this.style.background='rgba(255,255,255,0.95)'; this.style.transform='translateY(-2px)';"
                onblur="this.style.borderColor='rgba(255,255,255,0.8)'; this.style.background='rgba(255,255,255,0.6)'; this.style.transform='';"
            >
        </div>

        <div id="ob-greeting" style="
            font-size:15px; color:#e91e8c; font-weight:800; min-height:22px; margin-bottom:28px;
        ">Nice to meet you, <?php echo htmlspecialchars(explode(' ', trim($_SESSION['username']))[0]); ?>!</div>

        <button onclick="saveOnboardingName()" style="
            width:100%; padding:18px;
            background:linear-gradient(135deg,#f97bb5,#e91e8c);
            color:white; border:none; border-radius:100px;
            font-size:16px; font-weight:800; cursor:pointer;
            transition:0.3s cubic-bezier(0.34,1.56,0.64,1); font-family:inherit;
            box-shadow:0 10px 30px rgba(233,30,140,0.35);
        " onmouseover="this.style.transform='translateY(-4px) scale(1.02)'; this.style.boxShadow='0 15px 40px rgba(233,30,140,0.45)';" onmouseout="this.style.transform=''; this.style.boxShadow='0 10px 30px rgba(233,30,140,0.35)';">
            Let's Go! 🚀
        </button>

        <p style="margin-top:20px;font-size:12px;color:#888;font-weight:600;">
            You can say "Hey Kibo" anytime to get started.
        </p>
    </div>
    </div>
    <script>
    // ... same script as before ...
    function saveOnboardingName() {
        const name = document.getElementById('ob-name-input').value.trim();
        if (!name) { document.getElementById('ob-name-input').focus(); return; }

        fetch('save_nickname.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'nickname=' + encodeURIComponent(name)
        }).catch(() => {});

// Dismiss with animation
        const overlay = document.getElementById('onboarding-overlay');
        overlay.style.transition = 'opacity 0.4s';
        overlay.style.opacity = '0';
        setTimeout(() => {
            overlay.remove();
            
            // 1. Refresh Home Page Frame instantly
            const homeFrame = document.querySelector('.browser-frame.active');
            if (homeFrame) { homeFrame.src = homeFrame.src; }
            
            // 2. Update Profile Icon & Menu Name instantly
            const pBtn = document.getElementById('profile-btn');
            if (pBtn) pBtn.innerText = name.charAt(0).toUpperCase();
            const pName = document.querySelector('.pp-name');
            if (pName) pName.innerText = name;
            const pAvatar = document.querySelector('.pp-avatar');
            if (pAvatar) pAvatar.innerText = name.charAt(0).toUpperCase();

            // Greet the user by voice
            if (typeof kiboSpeak === 'function') {
                setTimeout(() => kiboSpeak("Welcome to Spero, " + name + "! I'm Kibo, your AI assistant. Say hey Kibo anytime to get started!"), 600);
            }
        }, 400);
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && document.getElementById('onboarding-overlay')) saveOnboardingName();
    });
    </script>
    <?php unset($_SESSION['show_onboarding']); ?>
    <?php endif; ?>

    <!-- AIR MOUSE CANVAS OVERLAY (sits above everything, pointer-events:none so it doesn't block clicks) -->
    <canvas id="air-mouse-canvas" style="position:fixed;top:0;left:0;width:100%;height:100%;pointer-events:none;z-index:8000;display:none;"></canvas>

    <!-- HIDDEN GESTURE CAM -->
    <video id="gesture-cam" autoplay playsinline muted></video>
    <div id="gesture-label"></div>

    <!-- MEDIAPIPE SCRIPTS — Hands (Air Mouse) + FaceMesh (Eye Tracking) -->
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/drawing_utils/drawing_utils.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/hands/hands.js" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <!-- FaceMesh: enables iris landmarks 468/473 (refineLandmarks: true) -->
     <!-- Hidden for now since eye tracking is still in early testing and can be buggy/confusing for users. Will bring back later when it's more polished. -->
    <!-- <script src="https://cdn.jsdelivr.net/npm/@mediapipe/face_mesh/face_mesh.js" crossorigin="anonymous"></script> -->

    <!-- SPERO SCRIPTS — load order matters:
         1. tab_manager  → sets up unified message bridge + dedupOpenTab
         2. voice_engine → registers processKiboCommand (used by bridge)
         3. gesture_engine → registers startGestureEngine / stopGestureEngine
         4. eye_engine (commented — re-enable when ready) -->
    <script src="js/tab_manager.js"></script>
    <script src="js/voice_engine.js"></script>
    <script src="js/gesture_engine.js"></script>
    <!-- <script src="js/eye_engine.js"></script> -->

    <script>
    // ======================================
    // SPERO BROWSER - CORE CONTROLLER
    // ======================================

    let currentMode = 'voice';
    let tabCounter = 1;
    let activeTabId = 'home';

// ---- KIBO SYSTEM FUNCTIONS ----
    window.kiboTakeScreenshot = function() {
        const liveText = document.getElementById('live-text');
        if (liveText) liveText.innerText = '📸 Capturing screen...';

        html2canvas(document.body, { 
            backgroundColor: null,
            useCORS: true 
        }).then(canvas => {
            const link = document.createElement('a');
            link.download = 'Spero_Capture_' + Date.now() + '.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
            
            if (typeof kiboSpeak === 'function') kiboSpeak("Screenshot saved to your downloads.");
            if (liveText) liveText.innerText = '🟢 Kibo is awake...';
        }).catch(err => {
            console.error("Screenshot failed:", err);
            if (typeof kiboSpeak === 'function') kiboSpeak("Sorry, I couldn't capture the screen.");
        });
    };

    // ---- NAV FUNCTIONS ----
    window.navBack = function() {
        const activeFrame = document.querySelector('.browser-frame.active');
        if (activeFrame && activeFrame.contentWindow) {
            activeFrame.contentWindow.history.back(); // Asli browser back
        }
    };

    window.navForward = function() {
        const activeFrame = document.querySelector('.browser-frame.active');
        if (activeFrame && activeFrame.contentWindow) {
            activeFrame.contentWindow.history.forward(); // Asli browser forward
        }
    };
    function navRefresh() {
        const f = document.querySelector('.browser-frame.active');
        if (f) f.src = f.src;
    }
    function navHome() {
        switchTab('home');
    }

    // ---- TAB FUNCTIONS ----
    function switchTab(id) {
        document.querySelectorAll('.tab-item').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.browser-frame').forEach(f => f.classList.remove('active'));

        const tab = document.getElementById('tab-' + id);
        const frame = document.getElementById('spero-frame-' + id);

        if (tab) tab.classList.add('active');
        if (frame) {
            frame.classList.add('active');
            document.getElementById('url-input').value = frame.getAttribute('data-url') || frame.src || 'spero://home';
        }
        activeTabId = id;
    }

    // ---- Navigate URL bar ----
    function navigateToUrl(rawUrl) {
        let url = rawUrl.trim();
        if (!url || url === 'spero://home') { switchTab('home'); return; }
        if (!url.startsWith('http')) url = 'https://' + url;
        // Navigate active tab
        const frame = document.querySelector('.browser-frame.active');
        if (frame) {
            frame.src = 'proxy.php?url=' + encodeURIComponent(url);
            frame.setAttribute('data-url', url);
            document.getElementById('url-input').value = url;
        } else {
            openNewTab(url, url);
        }
    }
    window.navigateToUrl = navigateToUrl;

    function openNewTab(url, title) {
        tabCounter++;
        const id = 'tab-' + tabCounter;
        const displayTitle = title || 'New Tab';
        const frameUrl = url || 'home.php';

        // Create tab
        const tabBar = document.getElementById('tabs-bar');
        const newTabBtn = tabBar.querySelector('.new-tab-btn');

        const tabEl = document.createElement('div');
        tabEl.className = 'tab-item';
        tabEl.id = 'tab-' + id;
        tabEl.innerHTML = `<span style="font-size:13px">🌐</span> <span style="max-width:110px;overflow:hidden;text-overflow:ellipsis;">${displayTitle}</span> <span class="tab-close" onclick="closeTab(event,'${id}')">✕</span>`;
        tabEl.onclick = () => switchTab(id);
        tabBar.insertBefore(tabEl, newTabBtn);

        // Create frame
        const frame = document.createElement('iframe');
        frame.id = 'spero-frame-' + id;
        frame.className = 'browser-frame';
        frame.allow = 'microphone; camera; geolocation';
        frame.setAttribute('data-url', url || 'spero://new-tab');

        // Route ALL external URLs through the Spero proxy (stays inside browser)
        if (url && url.startsWith('http') && !url.includes('localhost') && !url.includes('127.0.0.1')) {
            frame.src = 'proxy.php?url=' + encodeURIComponent(url);
        } else {
            frame.src = frameUrl;
        }

        document.getElementById('browser-area').appendChild(frame);
        switchTab(id);
    }

    function closeTab(event, id) {
        event.stopPropagation();
        const tab = document.getElementById('tab-' + id);
        const frame = document.getElementById('spero-frame-' + id);
        if (tab) tab.remove();
        if (frame) frame.remove();
        switchTab('home');
    }

    // ---- MODE SWITCH ----
    // Controls three independent engines: Voice (Kibo), Air Mouse, Eye Tracking
    // Voice always stays running — only gesture/eye engines toggle on/off.
    function setMode(mode) {
        const prevMode = currentMode;
        currentMode = mode;

        // Update active pill highlight in top bar
        document.querySelectorAll('.mode-pill').forEach(p => p.classList.remove('active'));
        const pill = document.getElementById('mode-' + mode);
        if (pill) pill.classList.add('active');

        // ── Air Mouse (gesture_engine.js) ──────────────────
        const needsGesture = (mode === 'gesture' || mode === 'both');
        if (needsGesture) {
            if (typeof startGestureEngine === 'function') startGestureEngine();
        } else {
            if (typeof stopGestureEngine === 'function') stopGestureEngine();
        }

        // ── Eye Tracking (eye_engine.js — commented out until stable) ──
        const needsEye = (mode === 'eye');
        if (needsEye) {
            if (typeof startEyeEngine === 'function') startEyeEngine();
        } else {
            if (typeof stopEyeEngine === 'function') stopEyeEngine();
        }

        // ── Voice (Kibo) — always running; just update UI display ──
        // Kibo's mic is never stopped by a mode change.
        const liveText = document.getElementById('live-text');
        if (mode === 'voice' || mode === 'both') {
            if (liveText && !liveText.innerText.includes('🟢'))
                liveText.innerText = 'Say "Hey Kibo" to wake me up...';
        }

        console.log('[Spero] Mode:', prevMode, '→', mode);
    }

    // ---- Auth page ----
    function switchToAuthPage() {
        switchTab('home');
        const homeFrame = document.getElementById('spero-frame-home');
        if (homeFrame) homeFrame.src = 'auth.php';
    }

    // ─────────────────────────────────────────────────────────
    // MESSAGE BRIDGE — owned by tab_manager.js v3.0
    // tab_manager handles: open_url, nova_action, spero_action,
    // navigate, and voice_command messages from ALL iframes.
    //
    // This secondary listener only catches the theme_change broadcast
    // which index.php needs to relay to all child iframes.
    // ─────────────────────────────────────────────────────────
    window.addEventListener('message', (e) => {
        if (!e.data || typeof e.data !== 'object') return;

        // Relay theme changes to all iframe children
        if (e.data.type === 'theme_change') {
            document.querySelectorAll('.browser-frame').forEach(f => {
                try { f.contentWindow.postMessage({ type: 'theme_change', dark: e.data.dark }, '*'); } catch (err) {}
            });
        }
    });

    // ---- OPEN INTERNAL PAGE IN A TAB (keeps navbar visible) ----
    function openInTab(url, title) {
        openNewTab(url, title);
    }

    // ---- PROFILE PANEL ----
    function openProfilePanel() {
        const panel = document.getElementById('profile-panel');
        const overlay = document.getElementById('profile-panel-overlay');
        if (!panel) return;
        panel.style.display = 'block';
        if (overlay) overlay.classList.add('open');
    }
    function closeProfilePanel() {
        const panel = document.getElementById('profile-panel');
        const overlay = document.getElementById('profile-panel-overlay');
        if (panel) panel.style.display = 'none';
        if (overlay) overlay.classList.remove('open');
    }
    // Close panel if clicking outside
    document.addEventListener('click', (e) => {
        const panel = document.getElementById('profile-panel');
        const btn = document.getElementById('profile-btn');
        if (panel && panel.style.display === 'block') {
            if (!panel.contains(e.target) && e.target !== btn) closeProfilePanel();
        }
    });

    // ---- THEME TOGGLE ----
    function toggleTheme() {
        const isDark = document.body.classList.toggle('dark-mode');
        localStorage.setItem('spero-theme', isDark ? 'dark' : 'light');
        // Update toggle button icons
        const btn     = document.getElementById('theme-toggle-btn');
        const ppIcon  = document.getElementById('pp-theme-icon');
        const ppLabel = document.getElementById('pp-theme-label');
        if (btn)     btn.textContent    = isDark ? '☀️' : '🌙';
        if (ppIcon)  ppIcon.textContent = isDark ? '☀️' : '🌙';
        if (ppLabel) ppLabel.textContent = isDark ? 'Light Mode' : 'Dark Mode';
        // 👇 OS Window Title Bar Color ke liye 👇
        const metaTheme = document.getElementById('theme-color-meta');
        if (metaTheme) metaTheme.setAttribute('content', isDark ? '#2a1a30' : '#f093fb');
        // Broadcast theme change to all child iframes
        document.querySelectorAll('.browser-frame').forEach(f => {
            try { f.contentWindow.postMessage({ type: 'theme_change', dark: isDark }, '*'); } catch (err) {}
        });
    }
    // Restore saved theme
    (function() {
        if (localStorage.getItem('spero-theme') === 'dark') {
            document.body.classList.add('dark-mode');
            const btn = document.getElementById('theme-toggle-btn');
            if (btn) btn.textContent = '☀️';
            const ppIcon = document.getElementById('pp-theme-icon');
            const ppLabel = document.getElementById('pp-theme-label');
            if (ppIcon) ppIcon.textContent = '☀️';
            if (ppLabel) ppLabel.textContent = 'Light Mode';
            // 👇 YEH NAYI LINE ADD KARO 👇
            const metaTheme = document.getElementById('theme-color-meta');
            if (metaTheme) metaTheme.setAttribute('content', '#2a1a30');
        }
    })();

    // ── INIT ─────────────────────────────────────────────────
    window.addEventListener('load', () => {
        console.log('🌸 Spero Browser Ready');

        // Ensure mic dot starts amber (sleeping) until Kibo wakes
        const dot = document.getElementById('mic-dot');
        if (dot) dot.style.background = '#f59e0b';

        // Restore saved theme on load
        // (already done inline below, but call again after load in case of flash)
        if (localStorage.getItem('spero-theme') === 'dark') {
            document.body.classList.add('dark-mode');
        }
    });
    </script>
</body>
</html>