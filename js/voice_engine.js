// ====================================================
// SPERO BROWSER — Voice Engine v5.1
// AI: KIBO | Unified · Echo-Safe · Session-Persistent
// ====================================================
// FIX SUMMARY:
//   #1 — "go home" routing bug fixed
//   #2 — Fuzzy wake word visual normalisation
//   #3 — Acoustic echo / self-interrupt guard (Levenshtein)
//   #4 — Groq timeout (8s AbortController) + clean error state
//   #5 — conversationActive persists entire session
//   #6 — Aggressive mic watchdog (restartPending flag)
//   #7 — processKiboCommand exposed globally (iframe bridge)
//   #8 — UI sync: live-text + mic-dot always reflect real state
// ====================================================

(function () {
    'use strict';

    // ── WAKE WORDS ──────────────────────────────────────────
    // All fuzzy phonetic variants that map to "Kibo"
    const WAKE_WORDS_EXACT = [
        'hey kibo','ok kibo','okay kibo','hi kibo','kibo',
        'key bo','key bow','keebo','cabo','kivo','kibou',
        'keyboard','hey keyboard','ok keyboard',
        'kibo please','yo kibo','hello kibo','oye kibo',
        'hey keebo','okay keebo',
    ];

    // The regex version — built once for reuse (used in display normalisation)
    const WAKE_WORD_REGEX = new RegExp(
        '(' + WAKE_WORDS_EXACT
            .map(w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
            .sort((a, b) => b.length - a.length)   // longest first = greedy match
            .join('|') + ')',
        'gi'
    );

    // Phrases that ALWAYS cancel TTS even if they sound like an echo
    const HARD_INTERRUPT_PHRASES = [
        'stop','quiet','shut up','kibo stop','enough',
        'cancel','be quiet','silence','stop talking',
    ];

    // ── CORE STATE ──────────────────────────────────────────
    let recognition           = null;
    let recognitionRunning    = false;
    let recognitionShouldRun  = true;
    let restartPending        = false;   // FIX #6: prevents stacked restart timers

    let isSpeaking            = false;
    let currentTTSText        = '';      // FIX #3: tracks what Kibo is currently saying

    // FIX #5: conversationActive is session-persistent.
    // Only resets on explicit sleep commands, never on errors/timeouts.
    let conversationActive    = false;

    let chatHistory           = [];
    let guestCount            = parseInt(localStorage.getItem('spero_guest_count') || '0');
    const GUEST_LIMIT         = 3;
    const GROQ_KEY            = "YOUR_GROQ_API_KEY_HERE"; // Apni naya key yahan dalein

    // ── DOM HELPERS ──────────────────────────────────────────
    const liveEl = () => document.getElementById('live-text');  
    const statEl = () => document.getElementById('ai-status');
    const micDot = () => document.getElementById('mic-dot');

    // FIX #8 — UI sync helpers always call both text + dot together
    function setLive(t) {
        const e = liveEl(); if (e) e.innerText = t;
    }
    function setStat(t) {
        const e = statEl(); if (e) e.innerText = t;
    }
    function setMicState(state) {
        // state: 'listening' | 'sleeping' | 'processing' | 'speaking' | 'off'
        const d = micDot();
        const colors = {
            listening:  '#22c55e',   // green
            sleeping:   '#f59e0b',   // amber
            processing: '#a855f7',   // purple
            speaking:   '#3b82f6',   // blue
            off:        '#ef4444',   // red
        };
        if (d) d.style.background = colors[state] || colors.off;
    }

    // ════════════════════════════════════════════════════════
    // 1. TEXT-TO-SPEECH
    //    FIX #3: store currentTTSText for echo guard.
    //    FIX #8: update UI to 'speaking' state.
    // ════════════════════════════════════════════════════════
    function speak(text, lang) {
        if (!text) return;
        lang = lang || 'en-IN';

        window.speechSynthesis.cancel();

        currentTTSText = text.toLowerCase().trim();
        isSpeaking     = true;

        // FIX #8 — UI: show speaking state
        setMicState('speaking');
        setStat('🔊 Kibo: ' + text.substring(0, 48) + (text.length > 48 ? '…' : ''));

        const u = new SpeechSynthesisUtterance(text);
        u.lang   = lang;
        u.rate   = 1.05;
        u.pitch  = 1;
        u.volume = 1;

        // Voice selection: prefer exact lang → any English → first available
        const voices = window.speechSynthesis.getVoices();
        const v = voices.find(vx => vx.lang === lang)
               || voices.find(vx => vx.lang.startsWith('en'))
               || voices[0];
        if (v) u.voice = v;

        u.onend = () => {
            isSpeaking     = false;
            currentTTSText = '';
            // FIX #8 — restore correct listening UI after speech
            if (conversationActive) {
                setLive('Kibo is listening...');
                setMicState('listening');
            } else {
                setLive('Say "Hey Kibo" to wake me up...');
                setMicState('sleeping');
            }
            setStat('Ready ✓');
            ensureMicRunning(150);
        };
        u.onerror = () => {
            isSpeaking     = false;
            currentTTSText = '';
            setStat('Ready ✓');
            ensureMicRunning(150);
        };

        window.speechSynthesis.speak(u);
    }

    // Public aliases
    window.kiboSpeak = speak;

    // ════════════════════════════════════════════════════════
    // 2. SPEECH RECOGNITION INIT
    //    FIX #6: restartPending guard · aggressive restart
    // ════════════════════════════════════════════════════════
    function initVoice() {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SR) {
            setLive('❌ Voice recognition not supported.');
            setStat('Voice unavailable');
            return;
        }

        recognition = new SR();
        recognition.continuous      = true;
        recognition.interimResults  = true;   // needed for real-time barge-in
        recognition.lang            = 'en-IN';
        recognition.maxAlternatives = 3;

        recognition.onstart = () => {
            recognitionRunning = true;
            restartPending     = false;
            setMicState(conversationActive ? 'listening' : 'sleeping');
            setLive(conversationActive
                ? 'Kibo is listening...'
                : 'Say "Hey Kibo" to wake me up...'
            );
        };

        // FIX #6 — onend: ONE deferred restart, guarded by restartPending
        recognition.onend = () => {
            recognitionRunning = false;
            setMicState('off');
            if (recognitionShouldRun && !restartPending) {
                restartPending = true;
                setTimeout(() => {
                    restartPending = false;
                    safeMicStart();
                }, 200);
            }
        };

        // FIX #6 — onerror: silent on 'aborted'/'no-speech'; longer delay for network
        recognition.onerror = (e) => {
            if (e.error === 'aborted') return;   // intentional stop — ignore

            recognitionRunning = false;

            if (recognitionShouldRun && !restartPending) {
                restartPending = true;
                const delay = (e.error === 'network') ? 2500 : 400;
                setTimeout(() => {
                    restartPending = false;
                    safeMicStart();
                }, delay);
            }
        };

        recognition.onresult = onResult;
        safeMicStart();

        // Chrome's continuous mode occasionally dies silently after ~60s.
        // This heartbeat confirms the mic is still alive every 30s.
        setInterval(() => {
            if (recognitionShouldRun && !recognitionRunning && !restartPending) {
                restartPending = true;
                setTimeout(() => { restartPending = false; safeMicStart(); }, 100);
            }
        }, 30000);
    }

    function safeMicStart() {
        if (!recognitionShouldRun || recognitionRunning) return;
        try {
            recognition.start();
        } catch (e) {
            // InvalidStateError = already running; ignore
        }
    }

    function ensureMicRunning(delay) {
        if (recognitionRunning || restartPending) return;
        restartPending = true;
        setTimeout(() => {
            restartPending = false;
            safeMicStart();
        }, delay || 300);
    }

    // ════════════════════════════════════════════════════════
    // 3. ACOUSTIC ECHO GUARD
    //    FIX #3: Levenshtein similarity stops Kibo hearing himself.
    //    Only hard interrupt phrases or genuinely different speech
    //    trigger speechSynthesis.cancel().
    // ════════════════════════════════════════════════════════
    function levenshtein(a, b) {
        if (a === b) return 0;
        if (!a.length) return b.length;
        if (!b.length) return a.length;
        if (a.length > b.length) [a, b] = [b, a];

        let prev = Array.from({ length: a.length + 1 }, (_, i) => i);
        for (let j = 1; j <= b.length; j++) {
            const curr = [j];
            for (let i = 1; i <= a.length; i++) {
                curr[i] = Math.min(
                    prev[i]     + 1,
                    curr[i - 1] + 1,
                    prev[i - 1] + (a[i - 1] === b[j - 1] ? 0 : 1)
                );
            }
            prev = curr;
        }
        return prev[a.length];
    }

    function looksLikeEcho(transcript) {
        if (!currentTTSText || transcript.length < 3) return false;
        const t   = transcript.toLowerCase().trim();
        const tts = currentTTSText;

        // Check 1: substring containment (fastest — catches partial echoes)
        if (tts.includes(t) || t.includes(tts.substring(0, Math.min(tts.length, 25)))) {
            return true;
        }
        // Check 2: Levenshtein on first 60 chars
        const a    = t.substring(0, 60);
        const b    = tts.substring(0, 60);
        const dist = levenshtein(a, b);
        const sim  = 1 - dist / Math.max(a.length, b.length);
        return sim > 0.60;
    }

    // ════════════════════════════════════════════════════════
    // 4. RESULT HANDLER
    // ════════════════════════════════════════════════════════
    function onResult(event) {
        let interim = '', final = '';

        for (let i = event.resultIndex; i < event.results.length; i++) {
            if (event.results[i].isFinal) final  += event.results[i][0].transcript + ' ';
            else                          interim += event.results[i][0].transcript;
        }

        const rawTranscript = (final || interim).trim();
        if (!rawTranscript) return;
        const rawLower = rawTranscript.toLowerCase().trim();

        // ── FIX #3: Smart barge-in with echo guard ────────────
        if (isSpeaking) {
            const isHardInterrupt = HARD_INTERRUPT_PHRASES.some(p => rawLower.includes(p));
            if (isHardInterrupt) {
                window.speechSynthesis.cancel();
                isSpeaking = false; currentTTSText = '';
                setStat('Interrupted ✋');
            } else if (!looksLikeEcho(rawLower)) {
                // Distinct speech — treat as barge-in
                window.speechSynthesis.cancel();
                isSpeaking = false; currentTTSText = '';
                setStat('Interrupted...');
            } else {
                return; // It's an echo — discard silently
            }
        }

        // ── FIX #2: Visual wake word normalisation ────────────
        // Replace any fuzzy variant with "Kibo" for the display string
        const displayTranscript = rawTranscript.replace(WAKE_WORD_REGEX, 'Kibo');

        // ── FIX #8: Live UI update ────────────────────────────
        if (conversationActive) {
            // Strip leading wake word from display in active mode
            const cleanDisplay = displayTranscript
                .replace(/^Kibo\s*/i, '').trim() || displayTranscript;
            setLive(`🟢 You: "${cleanDisplay}"`);
        } else {
            setLive(`Listening: "${displayTranscript}"`);
        }

        // Only process committed (final) transcripts from here
        if (!final.trim()) return;
        const finalCmd = final.toLowerCase().trim();

        // ── SLEEP COMMANDS (highest priority) ─────────────────
        const sleepCmds = [
            'go to sleep','stop listening','bye kibo',
            'sleep kibo','kibo sleep','shut up kibo',
        ];
        if (sleepCmds.some(s => finalCmd.includes(s))) {
            // FIX #5: ONLY place we flip conversationActive to false
            conversationActive = false;
            speak("Going to sleep. Say Hey Kibo whenever you need me.");
            setLive('Kibo is sleeping... Say "Hey Kibo"');
            setStat('Sleeping 💤');
            setMicState('sleeping');
            return;
        }

        // ── COMMAND EXTRACTION ────────────────────────────────
        let cmdToProcess = '';

        if (conversationActive) {
                    // Already awake
                    cmdToProcess = finalCmd.replace(WAKE_WORD_REGEX, '').trim();
                    if (!cmdToProcess) cmdToProcess = '__greeting__';
                } else {
                    // FIX: Sleeping — scan ALL results (interim AND final) for a wake word instantly
                    outer:
                    for (let i = event.resultIndex; i < event.results.length; i++) {
                        // Line Removed: if (!event.results[i].isFinal) continue; // Ab Kibo turant sunega
                        for (let alt = 0; alt < event.results[i].length; alt++) {
                            const altText  = event.results[i][alt].transcript.toLowerCase().trim();
                            const detected = detectWakeWord(altText);
                            if (detected) { 
                                cmdToProcess = detected; 
                                break outer; 
                            }
                        }
                    }
                }

        if (!cmdToProcess) return;

        // ── WAKE-UP (greeting with no command) ────────────────
        if (cmdToProcess === '__greeting__') {
            conversationActive = true;  // FIX #5: stays true for session
            speak("Yes? I'm here.");
            setLive('🟢 Kibo is awake! Talk naturally...');
            setStat('Awake! ✅');
            setMicState('listening');
            return;
        }

        // Valid command — ensure awake state
        conversationActive = true;
        setMicState('listening');

        // ── GUEST LIMIT ───────────────────────────────────────
        const loggedIn = typeof IS_LOGGED_IN !== 'undefined' ? IS_LOGGED_IN : false;
        if (!loggedIn && guestCount >= GUEST_LIMIT) {
            const popup = document.getElementById('credit-popup');
            if (popup) popup.style.display = 'flex';
            speak("You've used your free commands. Please sign in for unlimited Kibo.");
            return;
        }
        if (!loggedIn) {
            guestCount++;
            localStorage.setItem('spero_guest_count', guestCount);
        }

        setMicState('processing');
        setStat('Processing...');
        processCommand(cmdToProcess);
    }

    // ── WAKE WORD DETECTOR ───────────────────────────────────
    function detectWakeWord(raw) {
        for (const ww of WAKE_WORDS_EXACT) {
            const idx = raw.indexOf(ww);
            if (idx !== -1) {
                const after = raw.substring(idx + ww.length).replace(/^[\s,!?.]+/, '').trim();
                return after || '__greeting__';
            }
        }
        return '';
    }

    // ════════════════════════════════════════════════════════
    // 5. GROQ AI CHAT
    //    FIX #4: 8s AbortController timeout · preserves
    //    conversationActive on failure · detailed error logging
    // ════════════════════════════════════════════════════════
    async function kiboChat(userMsg) {
        setStat('Kibo is thinking...');
        chatHistory.push({ role: 'user', content: userMsg });
        const recent = chatHistory.slice(-10);

        const sysPrompt = `You are KIBO, the AI assistant inside Spero Browser — a touchless web browser controlled by voice and hand gestures.
You are in a live voice session. Rules:
- Answer in 1-2 short sentences MAX. Voice-friendly, no markdown, no bullets.
- If asked to open a site, say "Opening it now" — the system handles it.
- Be warm, confident, concise.`;

        const controller = new AbortController();
        const timeoutId  = setTimeout(() => controller.abort(), 8000);

        try {
            const res = await fetch('https://api.groq.com/openai/v1/chat/completions', {
                method:  'POST',
                headers: {
                    'Content-Type':  'application/json',
                    'Authorization': 'Bearer ' + GROQ_KEY,
                },
                signal: controller.signal,
                body: JSON.stringify({
                    model:       'llama3-8b-8192',
                    messages:    [{ role: 'system', content: sysPrompt }, ...recent],
                    temperature: 0.7,
                    max_tokens:  120,
                }),
            });

            clearTimeout(timeoutId);

            if (!res.ok) {
                const errBody = await res.text().catch(() => '');
                console.warn('[KiboVoice] Groq error', res.status, errBody);
                throw new Error('HTTP ' + res.status);
            }

            const data  = await res.json();
            const reply = data.choices?.[0]?.message?.content?.trim();
            if (!reply) throw new Error('Empty reply');

            chatHistory.push({ role: 'assistant', content: reply });
            speak(reply);
            saveLog(userMsg, reply, 'chat');

        } catch (err) {
            clearTimeout(timeoutId);
            // FIX #4: conversationActive NOT touched — user stays awake
            if (err.name === 'AbortError') {
                console.warn('[KiboVoice] Groq timed out after 8s');
                speak("That took too long. Please try again.");
            } else {
                console.warn('[KiboVoice] Groq error:', err.message);
                speak("I had a hiccup. Try again?");
            }
            setStat('Ready ✓');
        }
    }

    // ════════════════════════════════════════════════════════
    // 6. COMMAND ROUTER
    //    FIX #1: Home routing guard before generic open handler
    //    FIX #7: Exposed as window.processKiboCommand for iframe bridge
    // ════════════════════════════════════════════════════════
    async function processCommand(cmd) {
        const c = cmd.toLowerCase().trim();

        // ── FIX #1: HOME — must be before generic "open/go to" ─
        const homeAliases = [
            'home','go home','go to home','open home',
            'back to home','homepage','home page','take me home',
        ];
        if (homeAliases.some(alias => c === alias || c.endsWith(' ' + alias))) {
            if (typeof navHome === 'function') navHome();
            speak("Going home.");
            return;
        }

        // ── BROWSER ACTIONS ───────────────────────────────────
        if (c.includes('scroll down'))  { scrollActive(650);  speak('Scrolling down.');        return; }
        if (c.includes('scroll up'))    { scrollActive(-650); speak('Scrolling up.');          return; }
        if (c.includes('screenshot') || c.includes('take screenshot')) {
            if (typeof kiboTakeScreenshot === 'function') kiboTakeScreenshot();
            else speak("Screenshot feature not available here.");
            return;
        }
        if (c.includes('refresh') || c.includes('reload')) {
            if (typeof navRefresh === 'function') navRefresh();
            speak('Refreshing the page.');
            return;
        }
        if (c === 'back' || c.includes('go back')) {
            if (typeof navBack === 'function') navBack();
            speak('Going back.');
            return;
        }
        if (c.includes('go forward') || c.includes('forward')) {
            if (typeof navForward === 'function') navForward();
            speak('Going forward.');
            return;
        }
        if (c.includes('new tab') || c.includes('open new tab')) {
            if (typeof openNewTab === 'function') openNewTab();
            speak('New tab opened.');
            return;
        }
        if (c.includes('close tab')) {
            const btn = document.querySelector('.tab-item.active .tab-close');
            if (btn) btn.click();
            speak('Closing this tab.');
            return;
        }
        if (c.includes('dark mode') || c.includes('night mode')) {
            if (typeof toggleTheme === 'function') toggleTheme();
            speak('Theme switched.');
            return;
        }
        if (c.includes('light mode') || c.includes('day mode')) {
            if (typeof toggleTheme === 'function') {
                // Only toggle if currently dark
                if (document.body.classList.contains('dark-mode')) toggleTheme();
            }
            speak('Light mode on.');
            return;
        }
// ── SPERO SYSTEM CONTROLS (Profile, Logs, Modes) ──
        if (c.includes('my profile') || c.includes('open profile')) {
            if (typeof openProfilePanel === 'function') openProfilePanel();
            speak('Opening your profile.');
            return;
        }
        if (c.includes('command log') || c.includes('history') || c.includes('show logs')) {
            if (typeof openInTab === 'function') openInTab('history.php', '📜 Kibo Logs');
            speak('Opening command logs.');
            return;
        }
        if (c.includes('learn gestures') || c.includes('gesture guide')) {
            if (typeof openInTab === 'function') openInTab('learn_gestures.php', '✋ Gestures');
            speak('Opening gesture guide.');
            return;
        }
        
        // ── MODE SWITCHING ──
        if (c.includes('air mouse') && (c.includes('on') || c.includes('enable') || c.includes('switch'))) {
            if (typeof setMode === 'function') setMode('gesture');
            speak('Air mouse enabled.');
            return;
        }
        if (c.includes('voice mode') || c.includes('voice only')) {
            if (typeof setMode === 'function') setMode('voice');
            speak('Switched to voice mode.');
            return;
        }
        if (c.includes('both modes') || c.includes('enable both')) {
            if (typeof setMode === 'function') setMode('both');
            speak('Both modes enabled.');
            return;
        }
        // ── PLAY / MUSIC ─────────────────────────────────────
        if (c.startsWith('play ')) {
            const song   = cmd.replace(/^play\s+/i, '').trim();
            const ytUrl  = 'https://music.youtube.com/search?q=' + encodeURIComponent(song);
            speak('Playing ' + song + '.');
            if (typeof dedupOpenTab === 'function') dedupOpenTab(ytUrl, '▶ ' + song);
            else if (typeof openNewTab === 'function') openNewTab(ytUrl, '▶ ' + song);
            saveLog(cmd, 'Played: ' + song, 'open_url', ytUrl);
            return;
        }

        // ── SEARCH ────────────────────────────────────────────
        if (c.startsWith('search ') || c.startsWith('search for ') || c.startsWith('google ')) {
            const query = cmd.replace(/^(search for|search|google)\s+/i, '').trim();
            const url   = 'https://www.google.com/search?q=' + encodeURIComponent(query);
            speak('Searching for ' + query + '.');
            if (typeof dedupOpenTab === 'function') dedupOpenTab(url, '🔍 ' + query);
            else if (typeof openNewTab === 'function') openNewTab(url, '🔍 ' + query);
            saveLog(cmd, 'Searched: ' + query, 'open_url', url);
            return;
        }

        // ── OPEN SITE — checked AFTER home guard ──────────────
        if (c.startsWith('open ') || c.startsWith('go to ')) {
            const target = c.replace(/^(open|go to)\s+/, '').trim();

            // Second safety net for home (belt + suspenders)
            if (['home', 'homepage', 'home page'].includes(target)) {
                if (typeof navHome === 'function') navHome();
                speak('Going home.');
                return;
            }

            const slug = target.replace(/\s+/g, '');
            const url  = 'https://www.' + slug + '.com';
            speak('Opening ' + target + '.');
            if (typeof dedupOpenTab === 'function') dedupOpenTab(url, target);
            else if (typeof openNewTab === 'function') openNewTab(url, target);
            saveLog(cmd, 'Opened ' + target, 'open_url', url);
            return;
        }

        // ── FALLBACK: Groq conversational AI ─────────────────
        await kiboChat(cmd);
    }

    // FIX #7 — Expose globally so tab_manager can route iframe voice_command messages
    window.processKiboCommand = processCommand;

    // ── HELPERS ──────────────────────────────────────────────
    function scrollActive(px) {
        const f = document.querySelector('.browser-frame.active');
        if (f && f.contentWindow) {
            try { f.contentWindow.scrollBy({ top: px, behavior: 'smooth' }); return; } catch (e) {}
        }
        window.scrollBy({ top: px, behavior: 'smooth' });
    }

    function saveLog(command, reply, action, url) {
        const body = new URLSearchParams();
        body.set('command', command);
        body.set('reply',   reply  || '');
        body.set('action',  action || 'chat');
        if (url) body.set('url', url);
        fetch('brain.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body:    'log_only=1&' + body.toString(),
        }).catch(() => {});
    }

    // ── PUBLIC LIFECYCLE API ──────────────────────────────────
    window.stopKiboVoice  = () => {
        recognitionShouldRun = false;
        try { recognition && recognition.stop(); } catch (e) {}
        setMicState('off');
        setLive('Voice paused.');
    };
    window.startKiboVoice = () => {
        recognitionShouldRun = true;
        ensureMicRunning(300);
    };

    // ── INIT ─────────────────────────────────────────────────
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initVoice);
    } else {
        initVoice();
    }

    console.log('[KiboVoice] Voice Engine v5.1 loaded');
})();