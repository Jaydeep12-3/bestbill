<?php
// login.php - Premium User Login Portal
require_once __DIR__ . '/includes/auth.php';
redirect_if_logged_in();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BestBill</title>
    <!-- Google Fonts: Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        // Set theme
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="h-full bg-slate-50 dark:bg-slate-950 flex flex-col justify-center py-12 sm:px-6 lg:px-8 font-sans transition-colors duration-300">
    
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center px-4">
        <!-- Logo -->
        <div class="inline-flex w-14 h-14 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-600 items-center justify-center shadow-xl shadow-emerald-500/20 mb-4 animate-bounce">
            <svg class="w-8 h-8 text-white" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 class="text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">Best<span class="text-emerald-500">Bill</span></h2>
        <p class="mt-2 text-sm text-slate-500 dark:text-slate-405">
            Premium offline-first billing &amp; store assistant
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md px-4">
        <div class="bg-white dark:bg-slate-900 py-8 px-6 shadow-xl shadow-slate-200/50 dark:shadow-none border border-slate-100 dark:border-slate-800 rounded-3xl sm:px-10">
            <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-6">Login to your Shop</h3>
            
            <!-- Error Alert -->
            <div id="error-alert" class="hidden mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-xs font-semibold flex items-center space-x-2">
                <i class="fa-solid fa-circle-exclamation text-base"></i>
                <span id="error-message"></span>
            </div>

            <form id="login-form" class="space-y-5">
                <div>
                    <label for="username" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Username</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <i class="fa-solid fa-user text-sm"></i>
                        </span>
                        <input id="username" name="username" type="text" required class="block w-full pl-10 pr-4 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-all duration-200" placeholder="demo_shop">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input id="password" name="password" type="password" required class="block w-full pl-10 pr-10 py-3 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-100 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-all duration-200" placeholder="••••••••">
                        <button type="button" id="pwd-toggle" class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-white">
                            <i class="fa-solid fa-eye" id="pwd-icon"></i>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" id="submit-btn" class="w-full flex justify-center py-3.5 px-4 border border-transparent rounded-xl shadow-lg shadow-emerald-500/20 text-sm font-bold text-white bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-200">
                        <span id="btn-text">Sign In</span>
                        <i class="fa-solid fa-circle-notch animate-spin ml-2 hidden" id="btn-loader"></i>
                    </button>
                </div>
            </form>

            <div class="mt-6 border-t border-slate-100 dark:border-slate-800 pt-6 text-center">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    New store owner? 
                    <a href="register.php" class="font-bold text-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 ml-1 transition-colors duration-150">Create shop account</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Password Visibility Toggle
        const pwdToggle = document.getElementById('pwd-toggle');
        const pwdInput = document.getElementById('password');
        const pwdIcon = document.getElementById('pwd-icon');

        pwdToggle.addEventListener('click', () => {
            if (pwdInput.type === 'password') {
                pwdInput.type = 'text';
                pwdIcon.className = 'fa-solid fa-eye-slash';
            } else {
                pwdInput.type = 'password';
                pwdIcon.className = 'fa-solid fa-eye';
            }
        });

        // Form Submission
        const form = document.getElementById('login-form');
        const alertEl = document.getElementById('error-alert');
        const errMsg = document.getElementById('error-message');
        const submitBtn = document.getElementById('submit-btn');
        const btnText = document.getElementById('btn-text');
        const btnLoader = document.getElementById('btn-loader');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            // Hide error alert
            alertEl.classList.add('hidden');
            
            // Show loader
            submitBtn.disabled = true;
            btnText.textContent = "Verifying...";
            btnLoader.classList.remove('hidden');

            const payload = {
                action: 'login',
                username: form.username.value,
                password: form.password.value
            };

            try {
                const response = await fetch('api/auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Redirect on success
                    window.location.href = 'index.php';
                } else {
                    // Show error
                    alertEl.classList.remove('hidden');
                    errMsg.textContent = result.message;
                    
                    // Reset button
                    submitBtn.disabled = false;
                    btnText.textContent = "Sign In";
                    btnLoader.classList.add('hidden');
                }
            } catch (err) {
                console.error(err);
                alertEl.classList.remove('hidden');
                errMsg.textContent = "An error occurred. Check server connection.";
                
                // Reset button
                submitBtn.disabled = false;
                btnText.textContent = "Sign In";
                btnLoader.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
