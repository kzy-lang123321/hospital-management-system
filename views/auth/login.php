<?php
/**
 * Hospital Management System (HMS) - Login Page
 */
require_once __DIR__ . '/../../config/app.php';
$flash = get_flash();
$hProfile = hospital_profile();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — <?= htmlspecialchars($hProfile['hospital_name']) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
    body.portal {font-family:Inter,system-ui,sans-serif;background:radial-gradient(ellipse at top left,#cbf5ee,transparent 60%),#f1f5f9;color:#123348}
    .portal .shell {max-width:940px;display:grid;grid-template-columns:1fr 1.1fr;background:white;border-radius:26px;overflow:hidden;box-shadow:0 24px 80px #17455f21}
    .portal .identity {background:linear-gradient(148deg,#063b49,#07655e);display:flex;flex-direction:column;justify-content:center;padding:clamp(24px,5vw,64px);align-items:flex-start;text-align:left;margin:0}
    .portal .identity h1 {text-transform:none;letter-spacing:-.035em;font-size:clamp(24px,3vw,38px);line-height:1.13}
    .portal .identity p {color:#b9f3eb;text-transform:none;letter-spacing:0;font-size:15px;margin-top:14px}
    .portal .card {padding:clamp(22px,4vw,46px);background:white;border:none}
    .portal .card h2 {color:#10334b;font-size:26px}
    .portal .card :is(label,p) {color:#40566d;font-size:14px}
    .portal .card input {background:#f8fafc;color:#0f2940;border-color:#cbd5e1;font-size:16px}
    .portal .card a {color:#08665e;font-size:14px}
    .portal .card :is(button[type=submit],#btnRegisterHospital) {min-height:46px;font-size:15px}
    .portal .card #btnRegisterHospital {background:#e3f6f3;box-shadow:none}
    .portal .card .border-t {border-color:#dde6ea}
    .portal .copyright {grid-column:1/-1;margin:0;padding:14px;background:#f9fbfc}
    @media(max-width:680px){.portal .shell{display:block}.portal .identity{padding:20px}.portal .identity p{display:none}.portal .identity>div{width:38px;height:38px;font-size:18px}.portal{align-items:flex-start}}
    </style>
</head>
<body class="portal bg-gradient-to-br from-slate-900 via-navy-900 to-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="shell w-full">
        <!-- Logo & Header -->
        <div class="identity text-center mb-6">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-teal-600 text-white text-2xl shadow-xl shadow-teal-500/20 mb-3">
                <i class="fa-solid fa-house-chimney-medical"></i>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight uppercase"><?= htmlspecialchars($hProfile['hospital_name']) ?></h1>
            <p class="text-xs text-teal-400 font-medium tracking-wide uppercase mt-0.5"><?= htmlspecialchars($hProfile['tagline'] ?? 'Hospital Management System') ?></p>
        </div>

        <!-- Login Card -->
        <div class="card bg-white/10 backdrop-blur-md border border-white/10 rounded-2xl p-6 sm:p-8 shadow-2xl">
            <div class="mb-6">
                <h2 class="text-lg font-semibold text-white">Staff sign in</h2>
                <p class="text-xs text-slate-300 mt-1">Use your hospital account to open your workspace.</p>
            </div>

            <?php if ($flash): ?>
            <div class="mb-4 p-3 rounded-lg text-xs <?= $flash['type'] === 'danger' ? 'bg-rose-500/20 border border-rose-500/50 text-rose-200' : 'bg-emerald-500/20 border border-emerald-500/50 text-emerald-200' ?>">
                <i class="fa-solid fa-circle-exclamation mr-1.5"></i>
                <?= htmlspecialchars($flash['message']) ?>
            </div>
            <?php endif; ?>

            <form action="index.php?action=login" method="POST" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="loginUsername" class="block text-xs font-medium text-slate-300 mb-1.5">Username or email</label>
                    <div class="relative">
                        <i class="fa-solid fa-user-shield absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input 
                            type="text" 
                            name="username" 
                            id="loginUsername" 
                            required 
                            autocomplete="username"
                            placeholder="Enter username or email"
                            class="w-full pl-9 pr-4 py-2.5 bg-slate-900/60 border border-slate-700 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 rounded-lg text-sm text-white placeholder-slate-500 outline-none transition-all"
                        >
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="loginPassword" class="block text-xs font-medium text-slate-300">Password</label>
                        <a href="index.php?page=forgot_password" class="text-[11px] text-teal-400 hover:text-teal-300 transition-colors">Forgot password?</a>
                    </div>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input 
                            type="password" 
                            name="password" 
                            id="loginPassword" 
                            required 
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full pl-9 pr-10 py-2.5 bg-slate-900/60 border border-slate-700 focus:border-teal-500 focus:ring-1 focus:ring-teal-500 rounded-lg text-sm text-white placeholder-slate-500 outline-none transition-all"
                        >
                        <button 
                            type="button" 
                            id="togglePasswordBtn" 
                            onclick="togglePasswordVisibility()" 
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-teal-400 p-1 transition-colors focus:outline-none" 
                            title="Show or hide password"
                            aria-label="Toggle password visibility"
                        >
                            <i class="fa-solid fa-eye text-xs" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <button 
                    type="submit" 
                    class="w-full py-2.5 px-4 bg-gradient-to-r from-teal-600 to-teal-700 hover:from-teal-500 hover:to-teal-600 text-white font-semibold text-sm rounded-lg shadow-lg shadow-teal-700/30 transition-all flex items-center justify-center gap-2"
                >
                    <span>Sign in</span>
                    <i class="fa-solid fa-arrow-right-to-bracket text-xs"></i>
                </button>
            </form>

            <a href="demo/index.html"
               class="mt-5 block rounded-lg border border-teal-700 px-4 py-2.5 text-center text-sm font-semibold text-teal-300 hover:bg-teal-950 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-400">
                Launch Live Demo
            </a>

            <!-- Public Hospital Registration Portal Section -->
            <div class="mt-6 pt-5 border-t border-white/10 text-center space-y-3">
                <p class="text-xs text-slate-300">New healthcare facility or hospital owner?</p>
                <a 
                    href="index.php?page=register_hospital" 
                    id="btnRegisterHospital"
                    class="w-full py-2.5 px-4 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-semibold text-xs rounded-xl shadow-lg shadow-emerald-700/20 transition-all flex items-center justify-center gap-2 border border-emerald-500/30"
                >
                    <i class="fa-solid fa-hospital"></i>
                    <span>Register Your Hospital</span>
                </a>
                <div class="pt-1">
                    <a href="index.php?page=registration_status" class="text-[11px] text-teal-400 hover:text-teal-300 transition-colors flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-file-waveform text-[10px]"></i>
                        <span>Check Registration Application Status</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="copyright text-center mt-6 text-xs text-slate-500">
            &copy; 2026 <?= htmlspecialchars($hProfile['hospital_name']) ?>. All Rights Reserved.<br>
            Protected Health Information (PHI) Access Monitored & Audited.
        </div>
    </div>

    <script>
        function togglePasswordVisibility() {
            const pwdInput = document.getElementById('loginPassword');
            const icon = document.getElementById('togglePasswordIcon');
            if (pwdInput.type === 'password') {
                pwdInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                pwdInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
