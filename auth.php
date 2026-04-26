<?php
include 'config.php';

if (isLoggedIn()) {
    // If called from iframe, send message to parent
    echo "<script>if(window.parent!==window){window.top.location.href='index.php';}else{location.href='index.php';}</script>";
    exit;
}

$msg = "";

// LOGIN
if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = trim($_POST['password']);
    $res = mysqli_query($conn, "SELECT id, username, password FROM users WHERE email='$email'");
    if (mysqli_num_rows($res) > 0) {
        $row = mysqli_fetch_assoc($res);
        if ($password === $row['password'] || password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            echo "<script>window.top.location.href='index.php';</script>";
            exit;
        } else {
            $msg = "error|Incorrect password.";
        }
    } else {
        $msg = "error|Email not found.";
    }
}

// SIGNUP
if (isset($_POST['signup'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = trim($_POST['password']);
    $confirm = trim($_POST['confirmPassword']);

    if (strlen($username) < 2) {
        $msg = "error|Name must be at least 2 characters.";
    } elseif (strlen($password) < 5) {
        $msg = "error|Password must be at least 5 characters.";
    } elseif ($password !== $confirm) {
        $msg = "error|Passwords do not match.";
    } else {
        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $msg = "error|Email already registered.";
        } else {
            mysqli_query($conn, "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$password')");
            $newId = mysqli_insert_id($conn);
            $_SESSION['user_id'] = $newId;
            $_SESSION['username'] = $username;
            // Show "what should I call you?" onboarding
            $_SESSION['show_onboarding'] = true;
            echo "<script>window.top.location.href='index.php?welcome=1';</script>";
            exit;
        }
    }
}

$msgParts = $msg ? explode('|', $msg) : ['', ''];
$msgClass = $msgParts[0];
$msgText = $msgParts[1] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spero | Sign In</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --rose: #f43f7e;
            --rose-deep: #d01668;
            --bg-overlay: linear-gradient(160deg,rgba(200,40,110,.20) 0%,rgba(15,5,25,.38) 50%,rgba(8,2,18,.62) 100%);
            --vignette: radial-gradient(ellipse 82% 78% at 50% 46%, transparent 52%, rgba(5,0,15,.68) 100%);
            --card-bg: rgba(255,255,255,0.45);
            --card-border: rgba(255,255,255,0.62);
            --input-bg: rgba(255,255,255,0.6);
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

        /* ── BACKGROUND LAYER (Same as Home) ── */
        .bg-layer {
            position: fixed; inset: 0; z-index: -1;
            background: url('https://images.unsplash.com/photo-1522383225653-ed111181a951?q=90&w=2200&auto=format&fit=crop') center center / cover no-repeat;
        }
        .bg-layer::before {
            content:''; position:absolute; inset:0;
            background: var(--bg-overlay);
        }
        .bg-layer::after {
            content:''; position:absolute; inset:0;
            background: var(--vignette);
        }

        /* ── MAIN CARD ── */
        .card {
            background: var(--card-bg);
            backdrop-filter: blur(28px) saturate(150%);
            -webkit-backdrop-filter: blur(28px) saturate(150%);
            border: 1px solid var(--card-border);
            border-radius: 32px;
            box-shadow: 0 40px 80px rgba(0,0,0,0.25), inset 0 0 0 1px rgba(255,255,255,0.4);
            width: 800px;
            max-width: 100%;
            min-height: 520px;
            position: relative;
            overflow: hidden;
            display: flex;
            animation: fadeUp 0.6s cubic-bezier(.22,1,.36,1) both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ===== FORMS ===== */
        .form-side {
            width: 50%;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            position: absolute;
            top: 0;
            height: 100%;
            transition: all 0.7s cubic-bezier(0.25, 1, 0.5, 1);
        }

        .form-sign-in { left: 0; z-index: 2; }
        .form-sign-up { left: 0; opacity: 0; z-index: 1; }

        .card.flipped .form-sign-in { transform: translateX(100%); opacity: 0; }
        .card.flipped .form-sign-up { transform: translateX(100%); opacity: 1; z-index: 5; }

        h2 { font-size: 1.8rem; font-weight: 900; color: #1a0a20; margin-bottom: 8px; letter-spacing: -0.5px; }
        .subtitle { font-size: 14px; color: #3d1a40; margin-bottom: 30px; font-weight: 600; opacity: 0.8; }

        /* Frosted Glass Inputs */
        input[type="text"], input[type="email"], input[type="password"] {
            width: 100%;
            background: var(--input-bg);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 14px;
            padding: 14px 18px;
            font-size: 14px;
            font-weight: 600;
            color: #1a1a2e;
            outline: none;
            transition: 0.3s cubic-bezier(0.25, 1, 0.5, 1);
            margin-bottom: 14px;
            font-family: inherit;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.03);
        }
        input::placeholder { color: #8e7a8e; font-weight: 500; }
        input:focus { 
            background: rgba(255, 255, 255, 0.95); 
            border-color: var(--rose); 
            box-shadow: 0 0 0 4px rgba(244, 63, 126, 0.15), inset 0 2px 4px rgba(0,0,0,0.02);
            transform: translateY(-2px);
        }

        /* Sleek Button */
        .btn-main {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #f97bb5, var(--rose));
            color: white;
            border: none;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            margin-top: 10px;
            transition: 0.3s cubic-bezier(0.25, 1, 0.5, 1);
            box-shadow: 0 8px 20px rgba(244,63,126,.35);
            font-family: inherit;
        }
        .btn-main:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 12px 25px rgba(244,63,126,.5); 
            background: linear-gradient(135deg, #ff92c5, var(--rose-deep));
        }

        .msg {
            width: 100%; padding: 12px; border-radius: 12px;
            font-size: 13px; font-weight: 700; margin-bottom: 16px;
            backdrop-filter: blur(10px);
        }
        .msg.error { background: rgba(254, 226, 226, 0.8); color: #ef4444; border: 1px solid #fecaca; }
        .msg.success { background: rgba(209, 250, 229, 0.8); color: #059669; border: 1px solid #a7f3d0; }

        /* ===== OVERLAY PANEL ===== */
        .overlay-wrap {
            position: absolute; top: 0; left: 50%;
            width: 50%; height: 100%; overflow: hidden; z-index: 100;
            transition: transform 0.7s cubic-bezier(0.25, 1, 0.5, 1);
            border-radius: 0 32px 32px 0;
        }
        .card.flipped .overlay-wrap { 
            transform: translateX(-100%); 
            border-radius: 32px 0 0 32px;
        }

        .overlay {
            /* Translucent dark glass for the overlay to match Spero Brand */
            background: linear-gradient(135deg, rgba(244,63,126,0.85) 0%, rgba(140,18,72,0.95) 100%);
            backdrop-filter: blur(10px);
            color: white; width: 200%; height: 100%;
            position: relative; left: -100%; display: flex;
            transition: transform 0.7s cubic-bezier(0.25, 1, 0.5, 1);
        }
        .card.flipped .overlay { transform: translateX(50%); }

        .overlay-panel {
            width: 50%; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            padding: 40px; text-align: center;
        }

        .overlay-panel p { font-size: 14px; opacity: 0.95; margin-bottom: 30px; line-height: 1.7; font-weight: 500; }

        .btn-ghost {
            padding: 12px 36px; background: rgba(255,255,255,0.15);
            border: 1.5px solid rgba(255,255,255,0.6); border-radius: 14px;
            color: white; font-weight: 800; font-size: 14px;
            cursor: pointer; transition: 0.3s; font-family: inherit;
        }
        .btn-ghost:hover { background: rgba(255,255,255,0.25); transform: translateY(-2px); border-color: white;}

        .spero-logo {
            font-size: 3rem; font-weight: 900; letter-spacing: 3px;
            margin-bottom: 12px; text-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }

        @media (max-width: 768px) {
            .card { flex-direction: column; min-height: auto; border-radius: 20px; }
            .form-side { position: relative; width: 100%; padding: 40px 20px; }
            .overlay-wrap { display: none; }
            .form-sign-up { transform: none !important; opacity: 1 !important; position: relative; }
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

         /* ── THEME VARIABLES (Same as Home) ── */
    </style>
</head>
<body>

<div class="bg-layer"></div>

<div class="card" id="auth-card">

    <div class="form-side form-sign-in">
        <h2>Welcome Back</h2>
        <p class="subtitle">Sign in to your Spero account</p>

        <?php if ($msgText && $msgClass === 'error'): ?>
            <div class="msg error"><?php echo htmlspecialchars($msgText); ?></div>
        <?php endif; ?>

        <form method="POST" style="width:100%;">
            <input type="email" name="email" placeholder="Email address" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login" class="btn-main">Sign In</button>
        </form>
    </div>

    <div class="form-side form-sign-up">
        <h2>Create Account</h2>
        <p class="subtitle">Start your Spero journey</p>

        <?php if ($msgText): ?>
            <div class="msg <?php echo $msgClass; ?>"><?php echo htmlspecialchars($msgText); ?></div>
        <?php endif; ?>

        <form method="POST" style="width:100%;">
            <input type="text" name="username" placeholder="Your name" required>
            <input type="email" name="email" placeholder="Email address" required>
            <input type="password" name="password" placeholder="Password (min 5 chars)" required>
            <input type="password" name="confirmPassword" placeholder="Confirm password" required>
            <button type="submit" name="signup" class="btn-main">Create Account</button>
        </form>
    </div>

    <div class="overlay-wrap">
        <div class="overlay">
            <div class="overlay-panel" style="order:1;">
                <div class="spero-logo">SPERO</div>
                <p>Already have an account?<br>Sign in to continue your touchless journey.</p>
                <button class="btn-ghost" onclick="document.getElementById('auth-card').classList.remove('flipped')">Sign In</button>
            </div>
            <div class="overlay-panel" style="order:2;">
                <div class="spero-logo">SPERO</div>
                <p>Don't have an account yet?<br>Join Spero and experience the future of browsing.</p>
                <button class="btn-ghost" onclick="document.getElementById('auth-card').classList.add('flipped')">Sign Up</button>
            </div>
        </div>
    </div>

</div>

</body>
</html>