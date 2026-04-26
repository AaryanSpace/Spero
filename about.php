<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Spero | The Future of Browsing</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --rose: #f43f7e;
            /* Light mode: Stronger white glass for perfect readability */
            --glass: rgba(255, 255, 255, 0.85); 
            --glass-border: rgba(255, 255, 255, 0.9);
            --text: #0f0514; /* Deep dark text */
            --hero-shadow: 0 2px 15px rgba(255,255,255,0.9);
        }

        body.dark-mode {
            /* Dark mode: Deep dark glass */
            --glass: rgba(25, 10, 35, 0.85);
            --glass-border: rgba(244, 63, 126, 0.35);
            --text: #fdf2f8;
            --hero-shadow: 0 4px 20px rgba(0,0,0,0.8);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            color: var(--text);
            background: transparent;
        }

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

        /* ── BACKGROUND ── */
        .bg-layer {
            position: fixed; inset: 0; z-index: -1;
            background: url('https://images.unsplash.com/photo-1522383225653-ed111181a951?q=90&w=2200&auto=format&fit=crop') center center / cover no-repeat;
        }
        .bg-layer::before {
            content:''; position:absolute; inset:0;
            background: linear-gradient(160deg, rgba(200,40,110,.2) 0%, rgba(15,5,25,.4) 100%);
        }

        .container {
            max-width: 1050px; margin: 0 auto; padding: 60px 25px;
            animation: fadeUp 0.8s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ── HERO SECTION ── */
        .hero { text-align: center; margin-bottom: 65px; }
        .hero h1 { font-size: 4.5rem; font-weight: 900; letter-spacing: -2px; margin-bottom: 15px; text-shadow: var(--hero-shadow); }
        .hero p { font-size: 1.5rem; font-weight: 700; text-shadow: var(--hero-shadow); }

        /* ── GLASS CARD ── */
        .glass-card {
            background: var(--glass);
            backdrop-filter: blur(35px) saturate(180%);
            -webkit-backdrop-filter: blur(35px) saturate(180%);
            border: 1px solid var(--glass-border);
            border-radius: 36px;
            padding: 45px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.15);
            margin-bottom: 45px;
        }

        .section-title { font-size: 2rem; font-weight: 800; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; letter-spacing: -0.5px; }
        .section-title i { color: var(--rose); }
        .glass-card > p { font-size: 1.25rem; line-height: 1.8; font-weight: 600; }

        /* ── FEATURES GRID ── */
        .features-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .feat-item {
            background: rgba(150,150,150,0.08);
            padding: 30px; border-radius: 24px;
            cursor: pointer; transition: 0.3s;
            border: 1px solid rgba(150,150,150,0.15);
        }
        body.dark-mode .feat-item { background: rgba(255,255,255,0.05); border-color: rgba(255,255,255,0.1); }
        .feat-item:hover { transform: translateY(-5px); background: rgba(244, 63, 126, 0.1); border-color: var(--rose); }
        
        .feat-item h3 { margin-bottom: 12px; font-size: 1.4rem; font-weight: 800; }
        .feat-item p { font-size: 1.1rem; opacity: 0.85; line-height: 1.6; font-weight: 500; }

        /* ── ROADMAP ── */
        .roadmap-item {
            display: flex; gap: 25px; margin-bottom: 30px;
            padding-left: 25px; border-left: 4px solid var(--rose);
        }
        .roadmap-item h4 { font-size: 1.35rem; font-weight: 800; color: var(--rose); margin-bottom: 8px;}
        .roadmap-item p { font-size: 1.15rem; font-weight: 500; opacity: 0.85; line-height: 1.6;}

        /* ── ULTRA-PREMIUM MINIMAL FOOTER ── */
        .footer { 
            text-align: center; 
            margin-top: 70px; 
            padding-top: 30px;
            border-top: 1px solid rgba(0, 0, 0, 0.06); 
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .footer-text {
            font-size: 1.1rem; 
            font-weight: 600; 
            color: #000000; 
            letter-spacing: 0.2px;
        }

        .footer-text strong {
            font-weight: 700;
            color: #000000; 
        }

        .footer-sub {
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2.5px; 
            color: #000000; 
            opacity: 0.8;
        }

        /* ── DARK MODE FOOTER COLORS ── */
        body.dark-mode .footer { border-top-color: rgba(0, 0, 0, 0.08); }
        body.dark-mode .footer-text { color: #ffffff; }
        body.dark-mode .footer-text strong { color: #ffffff; }
        body.dark-mode .footer-sub { color: #ffffff; }

        @media (max-width: 768px) { .features-grid { grid-template-columns: 1fr; } .hero h1 { font-size: 3.2rem; } }
    </style>
</head>
<body id="about-body">

<div class="bg-layer"></div>

<div class="container">
    <div class="hero">
        <h1>SPERO<span style="color:var(--rose)">.</span></h1>
        <p>Conscious, Touchless, Future-Ready.</p>
    </div>

    <div class="glass-card">
        <div class="section-title"><i class="fas fa-eye"></i> Our Vision</div>
        <p>
            Spero is not just a browser; it's a gateway to a hands-free digital era. Built as a capstone innovation, Spero integrates <strong>Voice AI (Kibo)</strong> and <strong>Computer Vision (Air Mouse)</strong> to eliminate the barrier between human intent and machine execution.
        </p>
    </div>

    <div class="glass-card">
        <div class="section-title"><i class="fas fa-rocket"></i> Core Technology</div>
        <div class="features-grid">
            <div class="feat-item" onclick="triggerAction('voice')">
                <h3>🎙️ Kibo Voice Engine</h3>
                <p>LLM-powered assistant that understands natural commands. "Hey Kibo, open YouTube" is all it takes.</p>
            </div>
            <div class="feat-item" onclick="triggerAction('gesture')">
                <h3>🖱️ Air Mouse Control</h3>
                <p>Real-time hand tracking using MediaPipe. Control your cursor with zero physical contact.</p>
            </div>
            <div class="feat-item" onclick="triggerAction('tabs')">
                <h3>📂 Smart Tab Management</h3>
                <p>A unified communication bridge between windows for seamless multitasking.</p>
            </div>
            <div class="feat-item" onclick="triggerAction('ui')">
                <h3>✨ Premium Glass UI</h3>
                <p>Adaptive design that shifts between Light and Dark modes with Cherry Blossom aesthetics.</p>
            </div>
        </div>
    </div>

    <div class="glass-card">
        <div class="section-title"><i class="fas fa-map-signs"></i> Future Roadmap</div>
        <div class="roadmap-item">
            <div>
                <h4>V2.0: Native Desktop Core</h4>
                <p>Migrating to Electron.js to unlock system-level control, native screenshots, and zero CORS limitations.</p>
            </div>
        </div>
        <div class="roadmap-item">
            <div>
                <h4>AI Orchestrator</h4>
                <p>Integrating Gemini, ChatGPT, and Llama 3 into a single router for the ultimate intelligence suite.</p>
            </div>
        </div>
        <div class="roadmap-item">
            <div>
                <h4>Eye-Tracking Navigation</h4>
                <p>Integrating advanced facial landmark detection to enable seamless, hands-free scrolling and interface control using purely eye movements.</p>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <div class="footer-text">Designed & Engineered by <strong>Aaryan Sah</strong></div>
        <div class="footer-sub">Spero Touchless OS &nbsp;•&nbsp; Core v1.0</div>
    </div>
</div>

<script>
    function syncTheme() {
        try {
            const dark = window.parent !== window && window.parent.document.body.classList.contains('dark-mode');
            document.body.classList.toggle('dark-mode', dark);
        } catch(e) {}
    }
    syncTheme();
    window.addEventListener('message', (e) => {
        if (e.data && e.data.type === 'theme_change') {
            document.body.classList.toggle('dark-mode', !!e.data.dark);
        }
    });

    function triggerAction(action) {
        if (window.parent !== window) {
            if (action === 'voice') window.parent.setMode('voice');
            else if (action === 'gesture') window.parent.setMode('gesture');
            else if (action === 'tabs' || action === 'ui') window.parent.switchTab('home');
        } else {
            alert("This feature works best inside the Spero Browser shell!");
        }
    }
</script>

</body>
</html>