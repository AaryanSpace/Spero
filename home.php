<?php
session_start();
$userName = isset($_SESSION['username']) ? $_SESSION['username'] : "Guest";
$firstName = explode(' ', trim($userName))[0];

$hour = (int)date('H');
$timeGreet = $hour < 12 ? "Good morning" : ($hour < 18 ? "Good afternoon" : "Good evening");

$phrases = [
    "what should we explore today?",
    "ready for touchless browsing?",
    "how can I assist you?",
    "where shall we go today?",
    "what are we building today?",
    "your voice is my command.",
    "let's dive in together!",
    "the web awaits your command.",
];
$phrase = $phrases[array_rand($phrases)];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Spero — New Tab</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

/* ══════════════════════════════════════
   DESIGN TOKENS  (edit sizes here)
   ══════════════════════════════════════
   Greeting "Good morning, X"  → .greeting   → font-size: clamp(2.4rem, 6vw, 3.8rem)
   Phrase "what are we..."     → .greeting-sub → font-size: clamp(1.4rem, 2.8vw, 1.75rem)
   ══════════════════════════════════════ */
:root {
  --rose:      #f43f7e;
  --rose-deep: #d01668;
  --font:      'Plus Jakarta Sans', -apple-system, sans-serif;
  --navbar-bg: rgba(240, 100, 160, 0.72);   /* lighter, more translucent */

  /* ── LIGHT MODE ── */
  --bg-overlay:       linear-gradient(160deg,rgba(200,40,110,.20) 0%,rgba(15,5,25,.38) 50%,rgba(8,2,18,.62) 100%);
  --vignette:         radial-gradient(ellipse 82% 78% at 50% 46%, transparent 52%, rgba(5,0,15,.68) 100%);

  --card-bg:          rgba(255,255,255,0.42);
  --card-border:      rgba(255,255,255,0.62);
  --card-hover-bg:    rgba(255,255,255,0.58);
  --card-title:       #1a0a20;
  --card-desc:        #3d1a40;
  --card-cta-bg:      #f43f7e;
  --card-cta-border:  #f43f7e;
  --card-cta-c:       #fff;

  --search-bg:        rgba(255,255,255,0.92);
  --search-c:         #1a1a2e;
  --search-ph:        #b8a0b8;
  --search-chip-bg:   #fce7f3;
  --search-chip-c:    #b06090;
  --search-div:       #e0cce0;

  --label-c:          rgba(255,255,255,0.55);
  --greeting-c:       #fff;
  --sub-c:            #fff;        /* ← SAME full white as greeting */

  --demo-bg:          rgba(255,255,255,0.38);
  --demo-border:      rgba(255,255,255,0.55);
  --demo-title:       #fff;
  --demo-desc:        rgba(255,255,255,0.85);
}

/* ── DARK MODE ── */
body.dark-mode {
  --bg-overlay:       linear-gradient(160deg,rgba(30,8,50,.55) 0%,rgba(20,5,40,.72) 50%,rgba(10,2,25,.88) 100%);
  --vignette:         radial-gradient(ellipse 82% 78% at 50% 46%, transparent 48%, rgba(8,2,20,.82) 100%);

  --card-bg:          rgba(35,14,52,0.68);
  --card-border:      rgba(244,63,126,0.28);
  --card-hover-bg:    rgba(55,20,75,0.82);
  --card-title:       #fde8f3;
  --card-desc:        rgba(253,225,240,0.72);
  --card-cta-bg:      rgba(244,63,126,0.30);
  --card-cta-border:  rgba(244,63,126,0.55);
  --card-cta-c:       #ffc8e2;

  --search-bg:        rgba(28,10,42,0.90);
  --search-c:         #fde8f3;
  --search-ph:        rgba(253,232,243,0.35);
  --search-chip-bg:   rgba(244,63,126,0.20);
  --search-chip-c:    #f9a8d4;
  --search-div:       rgba(244,63,126,0.22);

  --label-c:          rgba(249,168,212,0.50);
  --greeting-c:       #fde8f3;
  --sub-c:            #fde8f3;     /* ← stays full opacity in dark too */

  --demo-bg:          rgba(28,10,42,0.68);
  --demo-border:      rgba(244,63,126,0.28);
  --demo-title:       #fde8f3;
  --demo-desc:        rgba(253,225,240,0.70);
}

/* ══════════════════════════════════════
   BACKGROUND + VIGNETTE RING
   ══════════════════════════════════════ */
body {
  font-family: var(--font);
  min-height: 100vh;
  overflow-x: hidden;
  overflow-y: auto;
  position: relative;
  color: #fff;
}

/* Base photo */
.bg-layer {
  position: fixed; inset: 0; z-index: 0;
  background:
    url('https://images.unsplash.com/photo-1522383225653-ed111181a951?q=90&w=2200&auto=format&fit=crop')
    center center / cover no-repeat;
  transition: filter 0.7s;
}
body.dark-mode .bg-layer { filter: brightness(0.42) saturate(0.55); }

/* Colour overlay */
.bg-layer::before {
  content:''; position:absolute; inset:0;
  background: var(--bg-overlay);
  transition: background 0.7s;
}

/* Circular-edge vignette — makes centre bright, edges dark → premium frame */
.bg-layer::after {
  content:''; position:absolute; inset:0;
  background: var(--vignette);
  transition: background 0.7s;
}

/* ══════════════════════════════════════
   PAGE
   ══════════════════════════════════════ */
.page {
  position: relative; z-index: 1;
  display: flex; flex-direction: column; align-items: center;
  padding: 22px 24px 100px;
  min-height: 100vh;
}

/* ══════════════════════════════════════
   HERO
   ══════════════════════════════════════ */
.hero {
  width: 100%; max-width: 780px;
  text-align: center;
  margin-bottom: 22px;
  animation: fadeUp .65s cubic-bezier(.22,1,.36,1) both;
}

.kibo-badge {
  display: inline-flex; align-items: center; gap: 7px;
  background: rgba(255,255,255,0.14);
  border: 1px solid rgba(255,255,255,0.32);
  backdrop-filter: blur(14px);
  border-radius: 100px;
  padding: 6px 16px 6px 10px;
  font-size: 12px; font-weight: 700;
  color: rgba(255,255,255,0.90);
  letter-spacing: .5px;
  margin-bottom: 22px;
}
.kibo-dot {
  width: 8px; height: 8px;
  background: #22d76e; border-radius: 50%;
  box-shadow: 0 0 8px #22d76e;
  animation: pulsedot 2s infinite;
}
@keyframes pulsedot { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.5)} }

/* ── EDIT GREETING SIZE: change clamp values below ── */
.greeting {
  font-size: clamp(2.4rem, 6vw, 3.8rem);   /* ← greeting "Good morning, X" */
  font-weight: 900;
  line-height: 1.12;
  letter-spacing: -.03em;
  color: var(--greeting-c);
  text-shadow: 0 4px 28px rgba(0,0,0,.30);
  margin-bottom: 16px;
  transition: color .5s;
}
.greeting em {
  font-style: normal;
  /* Naya Golden-Sunrise Gradient jo pink background pe ekdum pop karega */
  background: linear-gradient(130deg, #fef08a 10%, #f59e0b 90%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  /* Halka sa golden glow effect */
  filter: drop-shadow(0 2px 10px rgba(245, 158, 11, 0.45));
}

/* ── EDIT PHRASE SIZE: change clamp values below ── */
.greeting-sub {
  font-size: clamp(1.4rem, 2.8vw, 1.75rem);  /* ← phrase "what are we building today?" */
  color: var(--sub-c);
  font-weight: 600;
  letter-spacing: -.01em;
  transition: color .5s;
  line-height: 1.45;
  text-shadow: 0 2px 16px rgba(0,0,0,.25);
}


/* ══════════════════════════════════════
   SEARCH BAR
   ══════════════════════════════════════ */
.search-zone {
  width: 100%; max-width: 680px;
  margin-bottom: 28px;
  animation: fadeUp .65s .1s cubic-bezier(.22,1,.36,1) both;
}
.search-shell {
  display: flex; align-items: center;
  padding: 6px 6px 6px 22px;
  border-radius: 50px;
  background: var(--search-bg);
  backdrop-filter: blur(20px);
  box-shadow: 0 16px 48px rgba(0,0,0,.20), 0 0 0 1px rgba(255,255,255,.20);
  transition: box-shadow .25s, transform .25s, background .6s;
}
.search-shell:focus-within {
  box-shadow: 0 24px 60px rgba(244,63,126,.28), 0 0 0 3px rgba(244,63,126,.22);
  transform: translateY(-3px);
}
.search-spark { font-size: 18px; color: var(--rose); flex-shrink:0; margin-right:10px; }
.search-input {
  flex:1; border:none; outline:none;
  background:transparent;
  font-size:15px; font-weight:600;
  color: var(--search-c);
  font-family: var(--font);
  caret-color: var(--rose);
  transition: color .6s;
}
.search-input::placeholder { color: var(--search-ph); font-weight:500; transition: color .6s; }
.search-divider { width:1px; height:26px; background: var(--search-div); flex-shrink:0; margin:0 10px; transition: background .6s; }
.search-chip {
  display:flex; align-items:center; gap:5px;
  font-size:11px; font-weight:800;
  color: var(--search-chip-c);
  background: var(--search-chip-bg);
  border-radius:100px; padding:4px 12px;
  letter-spacing:.4px; white-space:nowrap; flex-shrink:0;
  transition: color .6s, background .6s;
}
.search-go {
  background: linear-gradient(135deg,#f97bb5,var(--rose));
  border:none; border-radius:50%;
  width:44px; height:44px;
  display:flex; align-items:center; justify-content:center;
  cursor:pointer; color:#fff; font-size:16px; flex-shrink:0; margin-left:8px;
  box-shadow: 0 4px 18px rgba(244,63,126,.45);
  transition: transform .2s, box-shadow .2s;
}
.search-go:hover { transform:scale(1.1) rotate(-6deg); box-shadow:0 8px 24px rgba(244,63,126,.55); }

/* ══════════════════════════════════════
   SECTION LABEL
   ══════════════════════════════════════ */
.features-section {
  width: 100%; max-width: 940px;
  /* 👇 UPAR SE EXTRA GAP DENE KE LIYE 👇 */
  margin-top: 25px !important;
  animation: fadeUp .65s .18s cubic-bezier(.22,1,.36,1) both;
}
.section-label {
  font-size: 14px; font-weight: 800;
  letter-spacing: 0.3px;
  color: rgba(255,255,255,0.92);
  text-shadow: 0 0 22px rgba(244,63,126,0.55), 0 2px 10px rgba(0,0,0,.30);
  margin-bottom: 16px;
  transition: color .6s;
}

/* ══════════════════════════════════════
   FEATURE CARDS
   ══════════════════════════════════════ */
.features-grid {
  display: grid;
  grid-template-columns: repeat(3,1fr);
  gap: 18px;
  margin-bottom: 32px;
}

.feat-card {
  background: var(--card-bg);
  border: 1px solid var(--card-border);
  border-radius: 22px;
  backdrop-filter: blur(28px);
  -webkit-backdrop-filter: blur(28px);
  cursor: pointer;
  transition: transform .28s cubic-bezier(.34,1.4,.64,1), box-shadow .28s, background .6s, border-color .6s;
  display: flex; flex-direction: column;
  overflow: hidden;
  box-shadow: 0 4px 24px rgba(0,0,0,.12);
}
.feat-card:hover {
  transform: translateY(-9px) scale(1.018);
  box-shadow: 0 28px 60px rgba(0,0,0,.26), 0 0 0 1.5px rgba(244,63,126,.30);
  background: var(--card-hover-bg);
}

/* Banner */
.card-banner {
  height: 118px;
  display: flex; align-items: center; justify-content: center;
  position: relative; overflow: hidden; flex-shrink:0;
}
/* Light banners — more opaque */
.card-banner.voice { background: linear-gradient(135deg,rgba(255,150,195,.55) 0%,rgba(255,80,150,.32) 100%); }
.card-banner.mouse { background: linear-gradient(135deg,rgba(80,210,145,.52) 0%,rgba(20,165,90,.28) 100%); }
.card-banner.logs  { background: linear-gradient(135deg,rgba(255,205,80,.55) 0%,rgba(235,150,20,.30) 100%); }

/* Dark banners */
body.dark-mode .card-banner.voice { background: linear-gradient(135deg,rgba(244,63,126,.38) 0%,rgba(140,18,72,.24) 100%); }
body.dark-mode .card-banner.mouse { background: linear-gradient(135deg,rgba(16,185,129,.30) 0%,rgba(5,90,52,.20) 100%); }
body.dark-mode .card-banner.logs  { background: linear-gradient(135deg,rgba(245,158,11,.30) 0%,rgba(100,58,0,.20) 100%); }

.card-banner::after {
  content:''; position:absolute;
  width:110px; height:110px; border-radius:50%;
  right:-26px; bottom:-38px; opacity:.28;
}
.card-banner.voice::after { background:#f43f7e; }
.card-banner.mouse::after { background:#10b981; }
.card-banner.logs::after  { background:#f59e0b; }

.banner-icon {
  font-size: 50px; position:relative; z-index:1;
  filter: drop-shadow(0 6px 14px rgba(0,0,0,.18));
  transition: transform .3s;
}
.feat-card:hover .banner-icon { transform: scale(1.13) translateY(-5px); }

/* Card body */
.card-body {
  padding: 18px 20px 20px;
  display: flex; flex-direction: column; flex:1;
}
.card-title {
  font-size: 15.5px; font-weight: 800;
  color: var(--card-title);
  margin-bottom: 7px; letter-spacing:-.01em;
  transition: color .6s;
}
.card-desc {
  font-size: 12.5px;
  color: var(--card-desc);
  line-height: 1.62; flex:1;
  transition: color .6s;
}

/* CTA button — always theme rose color */
.card-cta {
  margin-top: 16px; align-self: flex-start;
  display: inline-flex; align-items:center; gap:7px;
  background: var(--card-cta-bg);
  border: 1.5px solid var(--card-cta-border);
  color: var(--card-cta-c);
  border-radius: 100px;
  padding: 8px 20px;
  font-size: 12px; font-weight: 800;
  cursor: pointer; font-family: var(--font);
  transition: background .2s, transform .2s, box-shadow .2s;
}
.card-cta:hover {
  background: var(--rose-deep);
  border-color: var(--rose-deep);
  color: #fff;
  transform: scale(1.06);
  box-shadow: 0 6px 20px rgba(244,63,126,.40);
}

/* ══════════════════════════════════════
   NEW TO SPERO — Demo card
   ══════════════════════════════════════ */
.demo-section {
  width: 100%; max-width: 940px;
  animation: fadeUp .65s .26s cubic-bezier(.22,1,.36,1) both;
}

.demo-card {
  background: var(--demo-bg);
  border: 1px solid var(--demo-border);
  border-radius: 22px;
  backdrop-filter: blur(28px);
  -webkit-backdrop-filter: blur(28px);
  padding: 32px 36px;
  display: flex;
  align-items: center;
  gap: 32px;
  box-shadow: 0 4px 24px rgba(0,0,0,.12);
  transition: background .6s, border-color .6s;
}

.demo-left { flex: 1; min-width: 0; }

.demo-eyebrow {
  font-size: 12px; font-weight: 900;
  text-transform: uppercase; letter-spacing: 2px;
  color: #ffffff;
  text-shadow: 0 0 18px rgba(255,255,255,0.55), 0 2px 8px rgba(0,0,0,.40);
  margin-bottom: 10px;
  display: flex; align-items: center; gap: 6px;
}
.demo-eyebrow span {
  width: 18px; height: 2px;
  background: #ffffff; border-radius: 2px; display: inline-block;
  box-shadow: 0 0 8px rgba(255,255,255,0.80);
}

.demo-title {
  font-size: 22px; font-weight: 900;
  color: var(--demo-title);
  letter-spacing: -.02em;
  margin-bottom: 10px;
  transition: color .6s;
}
.demo-desc {
  font-size: 13px; font-weight: 500;
  color: var(--demo-desc);
  line-height: 1.65;
  margin-bottom: 22px;
  transition: color .6s;
}

.demo-features {
  display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 24px;
}
.demo-pill {
  display: inline-flex; align-items: center; gap: 6px;
  background: rgba(244,63,126,0.28);
  border: 1.5px solid rgba(244,63,126,0.65);
  color: #fff;
  border-radius: 100px;
  padding: 6px 16px;
  font-size: 12px; font-weight: 800;
  text-shadow: 0 1px 6px rgba(0,0,0,.20);
  box-shadow: 0 0 12px rgba(244,63,126,0.25);
  transition: background .2s, box-shadow .2s;
}
.demo-pill i { color: #ffb3d4; }
.demo-pill:hover {
  background: rgba(244,63,126,0.45);
  box-shadow: 0 0 18px rgba(244,63,126,0.40);
}
body.dark-mode .demo-pill {
  background: rgba(244,63,126,0.32);
  border-color: rgba(244,63,126,0.72);
}

.demo-btn {
  display: inline-flex; align-items: center; gap: 8px;
  background: linear-gradient(135deg,#f97bb5,var(--rose));
  border: none; border-radius: 100px;
  padding: 11px 26px;
  color: #fff; font-size: 13px; font-weight: 800;
  cursor: pointer; font-family: var(--font);
  box-shadow: 0 6px 22px rgba(244,63,126,.38);
  transition: transform .2s, box-shadow .2s;
}
.demo-btn:hover { transform: scale(1.05); box-shadow: 0 10px 30px rgba(244,63,126,.52); }

/* Video thumbnail area */
.demo-right {
  flex-shrink: 0;
  width: 200px;
}
.demo-thumb {
  width: 100%; aspect-ratio: 16/9;
  background: linear-gradient(135deg,rgba(244,63,126,.35),rgba(120,20,80,.55));
  border-radius: 14px;
  display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  gap: 8px;
  border: 1px solid rgba(255,255,255,.22);
  cursor: pointer;
  transition: transform .2s, box-shadow .2s;
  position: relative; overflow: hidden;
}
.demo-thumb:hover { transform: scale(1.04); box-shadow: 0 12px 32px rgba(244,63,126,.30); }
.demo-play {
  width: 44px; height: 44px;
  background: rgba(255,255,255,.92);
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 17px; color: var(--rose);
  box-shadow: 0 4px 16px rgba(0,0,0,.20);
}
.demo-thumb-label {
  font-size: 11px; font-weight: 700;
  color: rgba(255,255,255,.82);
  letter-spacing: .3px;
}
/* Decorative blobs on thumb */
.demo-thumb::before {
  content:''; position:absolute;
  width:60px; height:60px; border-radius:50%;
  background: rgba(244,63,126,.3);
  top:-14px; left:-14px;
}
.demo-thumb::after {
  content:''; position:absolute;
  width:40px; height:40px; border-radius:50%;
  background: rgba(255,200,230,.15);
  bottom:-10px; right:-10px;
}

/* ══════════════════════════════════════════════════
   GEMINI STYLE OVERLAY SCROLLBAR (No Gutter/Background)
   ══════════════════════════════════════════════════ */
html, body {
    /* Isse scrollbar content ke upar aa jayega, alag jagah nahi lega */
    overflow-y: overlay !important; 
    background-color: transparent !important;
}

/* Scrollbar ki width ekdum kam */
::-webkit-scrollbar { 
    width: 5px !important; 
}

/* Track ko puri tarah gaayab karne ke liye */
::-webkit-scrollbar-track { 
    background: rgba(0,0,0,0) !important; 
    margin: 5px 0;
}

/* Light Mode Thumb */
::-webkit-scrollbar-thumb { 
    background: rgba(244, 63, 126, 0.2) !important; 
    border-radius: 20px !important;
    border: 1px solid rgba(255,255,255,0.1);
}

/* Dark Mode Thumb */
body.dark-mode::-webkit-scrollbar-thumb { 
    background: rgba(255, 255, 255, 0.15) !important; 
}

::-webkit-scrollbar-thumb:hover { 
    background: rgba(244, 63, 126, 0.5) !important; 
}

/* ══════════════════════════════════════
   SHORTCUTS STRIP
   ══════════════════════════════════════ */
.shortcuts-section {
  width: 100%; max-width: 940px;
  /* 👇 GAP BADHANE KE LIYE YAHAN VALUE CHANGE KARO 👇 */
  margin-bottom: 50px !important;
  animation: fadeUp .65s .14s cubic-bezier(.22,1,.36,1) both;
}
.shortcuts-grid {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
  justify-content: center;
}
.shortcut-chip {
  display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  gap: 5px;
  
  /* Enhanced Glass Effect: Thoda aur white aur blur */
  background: rgba(255, 255, 255, 0.22);
  border: 1px solid rgba(255, 255, 255, 0.45);
  backdrop-filter: blur(24px);
  -webkit-backdrop-filter: blur(24px);
  border-radius: 16px;
  width: 66px; height: 66px; /* Thoda sa bada kiya hai for better look */
  text-decoration: none;
  color: #fff;
  font-size: 11px; font-weight: 700;
  cursor: pointer;
  transition: all .3s cubic-bezier(.34,1.4,.64,1); /* Apple jaisi bounce transition */
  white-space: nowrap;
  text-shadow: 0 1px 4px rgba(0,0,0,.3);
  box-shadow: 0 8px 24px rgba(0,0,0,.15);
}

.shortcut-chip:hover {
  background: rgba(255, 255, 255, 0.40);
  transform: translateY(-5px) scale(1.08);
  /* Hover par pink glow add kiya hai */
  box-shadow: 0 15px 35px rgba(244,63,126,.3);
  border-color: rgba(255, 255, 255, 0.85);
}

body.dark-mode .shortcut-chip {
  background: rgba(255, 255, 255, 0.15);
  border: 1px solid rgba(255, 255, 255, 0.25);
}
body.dark-mode .shortcut-chip:hover {
  background: rgba(60,22,82,0.85);
  border-color: rgba(244,63,126,0.52);
}
.shortcut-chip img {
  width: 22px; height: 22px;
  border-radius: 5px;
  object-fit: contain;
  flex-shrink: 0;
}

/* ══════════════════════════════════════
   DEMO CARD — prominent highlight
   ══════════════════════════════════════ */
.demo-card {
  box-shadow: 0 4px 24px rgba(244,63,126,0.16), 0 0 0 1px rgba(244,63,126,0.18);
  transition: background .6s, border-color .6s, box-shadow .3s;
}
.demo-card:hover {
  box-shadow: 0 12px 40px rgba(244,63,126,0.26), 0 0 0 1.5px rgba(244,63,126,0.32);
}

/* ══════════════════════════════════════
   KEYFRAMES
   ══════════════════════════════════════ */
@keyframes fadeUp {
  from { opacity:0; transform:translateY(28px); }
  to   { opacity:1; transform:translateY(0); }
}

/* ══════════════════════════════════════
   RESPONSIVE
   ══════════════════════════════════════ */
@media (max-width:820px) {
  .features-grid { grid-template-columns:1fr 1fr; }
  .demo-right { width: 160px; }
}
@media (max-width:580px) {
  .features-grid { grid-template-columns:1fr; }
  .demo-card { flex-direction: column; gap: 20px; }
  .demo-right { width: 100%; }
  .page { padding:16px 16px 80px; }
  .search-chip,.search-divider { display:none; }
  /* ← On mobile, greeting shrinks automatically via clamp */
}
</style>
</head>
<body id="home-body">

<div class="bg-layer"></div>

<div class="page">

  <!-- ── HERO ── -->
  <div class="hero">
    <h1 class="greeting">
      <?php echo $timeGreet; ?>,&nbsp;<em><?php echo htmlspecialchars($firstName); ?></em>
    </h1>
    <p class="greeting-sub"><?php echo htmlspecialchars($phrase); ?></p>
  </div>

  <!-- ── SEARCH ── -->
  <div class="search-zone">
    <div class="search-shell">
      <i class="fa-solid fa-wand-magic-sparkles search-spark"></i>
      <input type="text" class="search-input" id="search-input"
        placeholder="Ask Kibo or search the web…" autocomplete="off">
      <div class="search-divider"></div>
      <span class="search-chip"><i class="fa fa-bolt"></i>&nbsp;Smart</span>
      <button class="search-go" onclick="doSearch()">
        <i class="fa fa-arrow-right"></i>
      </button>
    </div>
  </div>

  <!-- ── SHORTCUTS ── -->
  <div class="shortcuts-section">
   <div class="shortcuts-grid">
  <?php
  $sites = [
    ['Gmail', 'https://mail.google.com', 'mail.google.com'],
    ['Drive', 'https://drive.google.com', 'drive.google.com'],
    ['YouTube', 'https://www.youtube.com', 'youtube.com'],
    ['Instagram', 'https://www.instagram.com', 'instagram.com'],
    ['GitHub', 'https://www.github.com', 'github.com'],
    ['LinkedIn', 'https://www.linkedin.com', 'linkedin.com'],
    ['Prime', 'https://www.primevideo.com', 'primevideo.com'],
    ['JioHotstar', 'https://www.hotstar.com', 'hotstar.com'],
    ['Netflix', 'https://www.netflix.com', 'netflix.com']
  ];

  foreach ($sites as $site): ?>
    <a href="javascript:void(0)" onclick="openExternal('<?= $site[1] ?>')" class="shortcut-chip">
      <div class="icon-wrapper">
        <img src="https://www.google.com/s2/favicons?sz=64&domain=<?= $site[2] ?>" alt="<?= $site[0] ?>">
      </div>
      <span><?= $site[0] ?></span>
    </a>
  <?php endforeach; ?>
</div>

<style>
/* ── Original Icon Styling ── */
.shortcut-chip .icon-wrapper {
  display: flex; align-items: center; justify-content: center;
  transition: 0.3s;
}
.shortcut-chip img { width: 30px; height: 30px; border-radius: 4px; }
</style>

  <!-- ── FEATURE CARDS ── -->
  <div class="features-section">
    <div class="section-label">See what Kibo can do</div>
    <div class="features-grid">

      <div class="feat-card" onclick="sendToParent('open YouTube','Try Kibo!')">
        <div class="card-banner voice"><span class="banner-icon">🎙️</span></div>
        <div class="card-body">
          <div class="card-title">Kibo Voice AI</div>
          <div class="card-desc">Say "Hey Kibo, open YouTube" or "OK Kibo, scroll down" — no keyboard needed. Natural language commands.</div>
          <button class="card-cta"><i class="fa fa-microphone"></i> Try Kibo</button>
        </div>
      </div>

      <div class="feat-card" onclick="if(window.parent!==window)window.parent.setMode?.('gesture')">
        <div class="card-banner mouse"><span class="banner-icon">🖱️</span></div>
        <div class="card-body">
          <div class="card-title">Air Mouse Control</div>
          <div class="card-desc">Point your finger at the camera — cursor follows! Pinch to click, two fingers to scroll. Zero hardware needed.</div>
          <button class="card-cta"><i class="fa fa-hand-pointer"></i> Enable</button>
        </div>
      </div>

      <div class="feat-card" onclick="openInternal('history.php','📜 Kibo Logs')">
        <div class="card-banner logs"><span class="banner-icon">📜</span></div>
        <div class="card-body">
          <div class="card-title">Kibo Command Logs</div>
          <div class="card-desc">Every voice command syncs to your cloud. Review, track and clear your AI history at any time.</div>
          <button class="card-cta"><i class="fa fa-list"></i> View Logs</button>
        </div>
      </div>

    </div>
  </div>

  <!-- ── NEW TO SPERO demo card ── -->
  <div class="demo-section">
    <div class="demo-card">
      <div class="demo-left">
        <div class="demo-eyebrow"><span></span> New to Spero?</div>
        <div class="demo-title">🎬 See Spero in action</div>
        <div class="demo-desc">
          Watch how Spero's touchless browsing works — voice commands + air mouse gestures, all without touching a keyboard or mouse.
        </div>
        <div class="demo-features">
          <span class="demo-pill"><i class="fa fa-microphone"></i> Voice Control</span>
          <span class="demo-pill"><i class="fa fa-hand-pointer"></i> Air Mouse</span>
          <span class="demo-pill"><i class="fa fa-bolt"></i> Kibo AI</span>
        </div>
        <button class="demo-btn" onclick="alert('Demo video coming soon! Check back after your presentation.')">
          <i class="fa fa-play"></i> Watch Demo
        </button>
      </div>
      <div class="demo-right">
        <div class="demo-thumb" onclick="alert('Demo video coming soon!')">
          <div class="demo-play"><i class="fa fa-play"></i></div>
          <div class="demo-thumb-label">1 min demo</div>
        </div>
      </div>
    </div>
  </div>

</div><!-- /page -->

<script>
/* ── Sync dark mode from parent ── */
function syncTheme() {
  try {
    const dark = window.parent !== window && window.parent.document.body.classList.contains('dark-mode');
    document.getElementById('home-body').classList.toggle('dark-mode', dark);
  } catch(e) {}
}
syncTheme();
window.addEventListener('message', (e) => {
  if (e.data && e.data.type === 'theme_change') {
    document.getElementById('home-body').classList.toggle('dark-mode', !!e.data.dark);
  }
});

/* ── Search ── */
function doSearch() {
  const q = document.getElementById('search-input').value.trim();
  if (!q) return;
  const url = 'https://www.google.com/search?q=' + encodeURIComponent(q);
  if (window.parent !== window) {
    window.parent.postMessage({ type:'open_url', url, title:q }, '*');
  } else { window.open(url,'_blank'); }
}
document.getElementById('search-input').addEventListener('keydown', e => {
  if (e.key === 'Enter') doSearch();
});

/* ── Open external URL via parent or new tab ── */
function openExternal(url) {
  if (window.parent !== window) {
    window.parent.postMessage({ type:'open_url', url, title: new URL(url).hostname.replace('www.','') }, '*');
  }
  // allow default <a> behavior as fallback
}

/* ── Open internal ── */
function openInternal(url, title) {
  if (window.parent !== window) {
    window.parent.postMessage({ type:'open_url', url, title }, '*');
  } else { window.open(url,'_blank'); }
}

/* ── Kibo trigger ── */
function sendToParent(cmd) {
  if (window.parent !== window) {
    window.parent.postMessage({ type:'voice_command', command:cmd }, '*');
  }
  alert('Try saying: "Hey Kibo, ' + cmd + '"');
}
</script>
</body>
</html>