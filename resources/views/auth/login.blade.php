@extends('layouts.app')
@section('content')
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">Login</div>
                @if(request('message') == 'unauthenticated')
                    <div class="alert alert-danger">Unauthenticated access. Please login.</div>
                @endif
                <div class="card-body" id="loginFormContainer">
                    <form id="loginForm">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email address</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                    <div class="mt-3 text-center">
                        <a href="{{ route('register') }}">Don't have an account? Register</a>
                    </div>
                </div>
                <div class="card-body" id="loggedInMessage" style="display: none;">
                    <div class="alert alert-success">
                        <h4>Login Successful!</h4>
                        <p>Welcome back, <span id="loggedInUserName"></span></p>
                        <div class="mt-3">
                            <a href="/dashboard" class="btn btn-primary me-2">Go to Dashboard</a>
                            <a href="/departments" class="btn btn-info me-2">Departments</a>
                            <a href="/employees" class="btn btn-success">Employees</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    // Check if user is already logged in
    document.addEventListener('DOMContentLoaded', function() {
        const token = localStorage.getItem('token');
        const user = localStorage.getItem('user');
        
        if (token && user) {
            // User is already logged in, show success message
            showLoggedInState();
        }
    });

    function showLoggedInState() {
        const user = JSON.parse(localStorage.getItem('user') || '{}');
        
        // Update header UI
        if (typeof updateAuthUI === 'function') {
            updateAuthUI();
        }
        
        // Show logged in message on login page
        document.getElementById('loginFormContainer').style.display = 'none';
        document.getElementById('loggedInMessage').style.display = 'block';
        document.getElementById('loggedInUserName').textContent = user.name || 'User';
        
        // Update page title
        document.querySelector('.card-header').textContent = 'Welcome, ' + (user.name || 'User');
    }

    document.getElementById('loginForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        
        try {
            const response = await fetch('/api/v1/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, password })
            });
            const data = await response.json();
            
            if (response.ok) {
                localStorage.setItem('token', data.token);
                localStorage.setItem('user', JSON.stringify(data.user));
                document.cookie = `jwt_token=${data.token}; path=/; max-age=86400`;
                
                // Call /me API to get full logged-in user details
                try {
                    const meResponse = await fetch('/api/v1/me', {
                        headers: { 'Authorization': 'Bearer ' + data.token, 'Accept': 'application/json' }
                    });
                    const meData = await meResponse.json();
                    if (meResponse.ok && meData.user) {
                        // Store the complete user data from /me API
                        localStorage.setItem('user', JSON.stringify(meData.user));
                        console.log('User data fetched from /me API:', meData.user);
                    }
                } catch (err) {
                    console.error('Error fetching /me:', err);
                }
                
                // Show logged in state with updated user data
                showLoggedInState();
            } else {
                alert(data.message || 'Login failed');
            }
        } catch (err) {
            console.error('Error:', err);
            alert('Network error. Please try again.');
        }
    });
</script>
@endsection
