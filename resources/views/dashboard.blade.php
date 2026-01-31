@extends('layouts.app')
@section('content')
<div class="container mt-5">
    <h2 class="mb-4">Dashboard</h2>
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Total Departments</h5>
                    <h2 id="totalDepartments">0</h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Total Employees</h5>
                    <h2 id="totalEmployees">0</h2>
                </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Recent Employees</div>
        <div class="card-body">
            <table class="table table-striped" id="employeesTable">
                <thead>
                    <tr>
                        <th>Sr. No.</th>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
<script>
    const token = localStorage.getItem('token');
    
    // Fetch authorized user on page load
    async function fetchAuthorizedUser() {
        try {
            const meResponse = await fetch('/api/v1/me', {
                headers: { 
                    'Authorization': 'Bearer ' + token, 
                    'Accept': 'application/json' 
                }
            });
            const meData = await meResponse.json();
            if (meResponse.ok && meData.user) {
                localStorage.setItem('user', JSON.stringify(meData.user));
                // Update welcome message
                if (typeof updateAuthUI === 'function') {
                    updateAuthUI();
                }
            }
        } catch (err) {
            console.error('Error fetching /me:', err);
        }
    }

    async function loadDashboard() {
        // First fetch the authorized user
        await fetchAuthorizedUser();
        
        try {
            // Fetch departments
            const depRes = await fetch('/api/v1/departments?per_page=5', {
                headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
            });
            const depData = await depRes.json();
            document.getElementById('totalDepartments').textContent = depData.pagination ? depData.pagination.total : (depData.data ? depData.data.length : 0);

            // Fetch employees
            const empRes = await fetch('/api/v1/employees?per_page=10', {
                headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
            });
            const empData = await empRes.json();
            document.getElementById('totalEmployees').textContent = empData.pagination ? empData.pagination.total : (empData.data ? empData.data.length : 0);

            // Populate employees table with serial numbers
            const tbody = document.querySelector('#employeesTable tbody');
            tbody.innerHTML = '';
            if (empData.data) {
                empData.data.forEach((emp, index) => {
                    const statusBadge = emp.status === 'active' || emp.status === 1 
                        ? '<span class="badge bg-success">Active</span>' 
                        : '<span class="badge bg-danger">Inactive</span>';
                    
                    tbody.innerHTML += `<tr>
                        <td>${index + 1}</td>
                        <td>${emp.profile_photo ? '<img src="' + emp.profile_photo + '" width="50" height="50" class="rounded-circle">' : ''}</td>
                        <td>${emp.user?.name ?? '-'}</td>
                        <td>${emp.user?.email ?? '-'}</td>
                        <td>${emp.department?.name ?? 'N/A'}</td>
                        <td>${statusBadge}</td>
                    </tr>`;
                });
            }
        } catch (err) {
            console.error('Error loading dashboard:', err);
        }
    }

    loadDashboard();
</script>
@endsection
