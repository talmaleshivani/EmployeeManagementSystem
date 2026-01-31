<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .navbar-text {
            color: white !important;
        }
        .nav-link {
            color: rgba(255,255,255,0.8) !important;
        }
        .nav-link:hover {
            color: white !important;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="/dashboard">Employee Management</a>
            <span class="navbar-text me-3" id="welcomeText" style="display: none;">Welcome, <span id="userName"></span></span>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse show" id="navbarNav">
                <ul class="navbar-nav ms-auto" id="authMenu">
                    <!-- Authenticated Menu Items -->
                    <li class="nav-item auth-only" style="display: none;">
                        <a class="nav-link" href="/dashboard">Dashboard</a>
                    </li>
                    <li class="nav-item auth-only" style="display: none;">
                        <a class="nav-link" href="/departments">Departments</a>
                    </li>
                    <li class="nav-item auth-only" style="display: none;">
                        <a class="nav-link" href="/employees">Employees</a>
                    </li>
                    <li class="nav-item auth-only" style="display: none;">
                        <a class="nav-link" href="#" id="logoutBtn">Logout</a>
                    </li>
                    <!-- Guest Menu Items -->
                    <li class="nav-item guest-only" style="display: none;">
                        <a class="nav-link" href="/login">Login</a>
                    </li>
                    <li class="nav-item guest-only" style="display: none;">
                        <a class="nav-link" href="/register">Register</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <main>
        @yield('content')
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Authentication state management - Make globally available
        window.updateAuthUI = function() {
            const token = localStorage.getItem('token');
            const user = localStorage.getItem('user');
            const authOnlyElements = document.querySelectorAll('.auth-only');
            const guestOnlyElements = document.querySelectorAll('.guest-only');
            const welcomeText = document.getElementById('welcomeText');
            const userNameSpan = document.getElementById('userName');
            
            if (token && user) {
                // User is authenticated - show menu items
                authOnlyElements.forEach(el => el.style.display = '');
                guestOnlyElements.forEach(el => el.style.display = 'none');
                welcomeText.style.display = '';
                try {
                    const userData = JSON.parse(user);
                    userNameSpan.textContent = userData.name || 'User';
                } catch (e) {
                    userNameSpan.textContent = 'User';
                }
                return true;
            } else {
                // User is not authenticated - show login/register
                authOnlyElements.forEach(el => el.style.display = 'none');
                guestOnlyElements.forEach(el => el.style.display = '');
                welcomeText.style.display = 'none';
                return false;
            }
        };
        
        // Initialize auth UI on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Try multiple times in case localStorage is slow
            let attempts = 0;
            const maxAttempts = 10;
            
            function checkAuth() {
                attempts++;
                const isAuth = updateAuthUI();
                
                const currentPath = window.location.pathname;
                const isLoginPage = currentPath === '/login';
                const isRegisterPage = currentPath === '/register';
                const isPublicPage = currentPath === '/' || currentPath === '/welcome';
                
                // If not authenticated and not on public/login/register pages, redirect to login
                if (!isAuth && !isLoginPage && !isRegisterPage && !isPublicPage) {
                    if (attempts < maxAttempts) {
                        // Try again in case localStorage isn't ready yet
                        setTimeout(checkAuth, 50);
                    } else {
                        // Give up and redirect
                        window.location.href = '/login';
                    }
                }
            }
            
            // Start checking
            setTimeout(checkAuth, 0);
        });
        
        // Logout functionality
        document.getElementById('logoutBtn')?.addEventListener('click', async function(e) {
            e.preventDefault();
            const token = localStorage.getItem('token');
            if (token) {
                try {
                    await fetch('/api/v1/logout', {
                        method: 'POST',
                        headers: {
                            'Authorization': 'Bearer ' + token,
                            'Content-Type': 'application/json'
                        }
                    });
                } catch (err) {
                    console.error('Logout API error:', err);
                }
            }
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            window.location.href = '/login';
        });
    </script>
</body>
</html>

