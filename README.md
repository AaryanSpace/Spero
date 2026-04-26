# 🌟 SPERO BROWSER
### AI-Powered Touchless Web Browser | Capstone Project
**Browser:** Spero | **AI Assistant:** Kibo | **Wake Words:** "Hey Kibo", "OK Kibo", "Hi Kibo"

---

## ⚡ QUICK SETUP (XAMPP Local — 3 Steps)

**Step 1 — Database:**
1. Start XAMPP → Start Apache + MySQL
2. Open `http://localhost/phpmyadmin`
3. Click **New** → Create database named `spero_db`
4. Select `spero_db` → **Import** → choose `database.sql` → **Go**

**Step 2 — Files:**
Copy the `Spero_Browser` folder to `C:\xampp\htdocs\Spero_Browser\`

**Step 3 — Open:**
Go to `http://localhost/Spero_Browser/` in Chrome

Allow **Microphone** + **Camera** when prompted. That's it! 🎉

---

## 🎙️ KIBO VOICE COMMANDS

| Say this | Action |
|---|---|
| "Hey Kibo, open YouTube" | Opens YouTube in new tab |
| "OK Kibo, scroll down" | Scrolls the current page down |
| "Hey Kibo, play Hanuman Chalisa" | Searches & opens YouTube |
| "Hi Kibo, search for AI news" | Google search opens |
| "Hey Kibo, go back" | Browser back navigation |
| "OK Kibo, refresh" | Reloads current page |
| "Hey Kibo, new tab" | Opens a new tab |
| "Hey Kibo, air mouse on" | Activates Air Mouse mode |
| "OK Kibo, enable both" | Voice + Air Mouse active |

---

## 🖱️ AIR MOUSE — Hand Gestures (No Mouse/Touchpad Needed!)

| Gesture | Action |
|---|---|
| ☝️ Point index finger | **Move cursor** on screen |
| 🤏 Pinch (thumb + index) | **Left Click** |
| ✌️ Two fingers up + move | **Scroll** up/down |
| 🖖 Three fingers up | **Double Click** |
| ✊ Fist (all fingers closed) | **Right Click** |

**Enable:** Click **🖱️ Air Mouse** button in top bar, or say "Hey Kibo, air mouse on"

---

## 📁 FILE STRUCTURE

```
Spero_Browser/
├── index.php           ← Main browser UI (tabs, address bar, KIBO bar)
├── home.php            ← New Tab page (Copilot/Edge style)
├── brain.php           ← Kibo AI command processor
├── auth.php            ← Login/Signup (sliding animation)
├── history.php         ← Command history (CRUD)
├── config.php          ← Database connection (change for deployment)
├── logout.php          ← Session clear
├── spero_blank.php     ← External site opener
├── proxy.php           ← Proxy for embeddable sites
├── learn_gestures.php  ← Air Mouse + Voice tutorial
├── manifest.json       ← PWA manifest
├── database.sql        ← Run this in phpMyAdmin
├── js/
│   ├── voice_engine.js     ← Kibo wake word + Air Mouse system
│   ├── gesture_engine.js   ← Legacy gesture engine (kept for reference)
│   └── tab_manager.js      ← Ctrl+T, Ctrl+W keyboard shortcuts
└── css/
    └── style.css           ← Global style polish
```

---

## 🔑 GROQ API KEY (for Kibo AI fallback)

Get free key at [console.groq.com](https://console.groq.com)
Replace in `brain.php`:
```php
$apiKey = "YOUR_GROQ_API_KEY_HERE";
```

---

## 🎓 CAPSTONE CRITERIA

| Requirement | Implementation |
|---|---|
| HTML/CSS/JavaScript | ✅ All pages + js/ folder |
| PHP Backend | ✅ brain.php, auth.php, history.php |
| MySQL CRUD | ✅ CREATE users, READ/DELETE history |
| PHP Sessions | ✅ Login/Logout with session management |
| 6+ Pages | ✅ index, home, auth, history, learn_gestures, spero_blank |
| Responsive | ✅ Mobile-ready CSS |
| Unique Feature | ✅ Air Mouse + Kibo Voice AI |

---

**Developer:** Aaryan Sah 
**Project:** Spero Browser — Touchless AI Browser powered by Kibo
