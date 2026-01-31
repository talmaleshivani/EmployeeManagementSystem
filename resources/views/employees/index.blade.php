@extends('layouts.app')

@section('content')
<div class="container mt-5">
    <div class="d-flex justify-content-between mb-3">
        <div class="d-flex gap-2">
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#employeeModal">
                Add Employee
            </button>
        </div>
    </div>

    <!-- Search and Filter Section -->
    <div class="row mb-3">
        <div class="col-md-3">
            <select id="departmentFilter" class="form-control">
                <option value="">All Departments</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100" onclick="applyFilter()">Filter</button>
        </div>
        <div class="col-md-2">
            <button class="btn btn-secondary w-100" onclick="resetFilter()">Reset</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered" id="employeesTable">
            <thead>
                <tr>
                    <th>Sr. No.</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Status</th>
                    <th width="140">Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <!-- ADD / EDIT MODAL -->
    <div class="modal fade" id="employeeModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add / Edit Employee</h5>
                    <button class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="employeeForm" enctype="multipart/form-data">
                        <input type="hidden" id="employeeId">

                        <div class="mb-2">
                            <label>Name *</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>

                        <div class="mb-2">
                            <label>Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>

                        <div class="mb-2">
                            <label>Password</label>
                            <input type="password" class="form-control" name="password">
                            <small class="text-muted">Leave blank while editing</small>
                        </div>

                        <div class="mb-2">
                            <label>Department *</label>
                            <select class="form-control" name="department_id" id="department_id" required></select>
                        </div>

                        <div class="mb-2">
                            <label>Phone</label>
                            <input type="text" class="form-control" name="phone">
                        </div>

                        <div class="mb-2">
                            <label>Address</label>
                            <input type="text" class="form-control" name="address">
                        </div>

                        <div class="mb-2">
                            <label>Hire Date *</label>
                            <input type="date" class="form-control" name="hire_date" required>
                        </div>

                        <div class="mb-3">
                            <label>Salary</label>
                            <input type="number" class="form-control" name="salary">
                        </div>

                        <div class="mb-3">
                            <label>Photo</label>
                            <input type="file" class="form-control" name="profile_photo" accept="image/*">
                        </div>

                        <button class="btn btn-success w-100">Save</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

<script>
    var authToken = localStorage.getItem('token');
    var dataTable;
    var currentPage = 1;
    var perPage = 10;

    $(document).ready(function() {
        if (!authToken) {
            window.location.href = '/login';
            return;
        }

        loadDepartments();

        dataTable = $('#employeesTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '/api/v1/employees',
                type: 'GET',
                headers: {
                    'Authorization': 'Bearer ' + authToken,
                    'Accept': 'application/json'
                },
                data: function(d) {
                    currentPage = Math.floor(d.start / d.length) + 1;
                    perPage = d.length;
                    d.page = currentPage;
                    d.per_page = perPage;
                    d.search = d.search.value;
                },
                dataSrc: function(json) {
                    var startNo = (currentPage - 1) * perPage;
                    json.data.forEach(function(item, index) {
                        item.sr_no = startNo + index + 1;
                    });
                    return json.data;
                }
            },
            columns: [{
                    data: 'sr_no',
                    orderable: false,
                    searchable: false,
                    width: '80px'
                },
                {
                    data: function(row) {
                        return row.user ? row.user.name : '-';
                    }
                },
                {
                    data: function(row) {
                        return row.user ? row.user.email : '-';
                    }
                },
                {
                    data: function(row) {
                        return row.department ? row.department.name : '-';
                    }
                },
                {
                    data: 'status',
                    width: '100px',
                    render: function(data) {
                        if (data === 'active' || data == 1) {
                            return '<span class="badge bg-success">Active</span>';
                        }
                        return '<span class="badge bg-danger">Inactive</span>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    width: '150px',
                    render: function(row) {
                        return '<button class="btn btn-sm btn-info me-1" onclick="editEmployee(' + row.id + ')">Edit</button>' +
                            '<button class="btn btn-sm btn-danger" onclick="deleteEmployee(' + row.id + ')">Delete</button>';
                    }
                }
            ],
            order: [
                [1, 'desc']
            ],
            lengthMenu: [
                [10, 25, 50, 100],
                [10, 25, 50, 100]
            ],
            pageLength: 10,
            language: {
                processing: '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>',
                lengthMenu: 'Show _MENU_ entries',
                info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                paginate: {
                    first: 'First',
                    last: 'Last',
                    next: 'Next',
                    previous: 'Previous'
                },
                emptyTable: 'No employees found',
                zeroRecords: 'No matching employees found'
            },
            dom: '<"row"<"col-sm-12"t>><"row mt-3"<"col-sm-5"i><"col-sm-7"p>>'
        });

        $('#employeeForm').on('submit', function(e) {
            e.preventDefault();
            var id = $('#employeeId').val();
            var formData = new FormData(this);

            $.ajax({
                url: id ? '/api/v1/update_employees/' + id : '/api/v1/create_employees',
                type: id ? 'PUT' : 'POST',
                headers: {
                    'Authorization': 'Bearer ' + authToken,
                    'Accept': 'application/json'
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function() {
                    dataTable.ajax.reload();
                    $('#employeeForm')[0].reset();
                    $('#employeeId').val('');
                    bootstrap.Modal.getInstance(document.getElementById('employeeModal')).hide();
                },
                error: function(err) {
                    console.error('Error:', err);
                    alert('Error saving employee');
                }
            });
        });
    });

    function loadDepartments() {
        $.ajax({
            url: '/api/v1/departments?per_page=100',
            type: 'GET',
            headers: {
                'Authorization': 'Bearer ' + authToken,
                'Accept': 'application/json'
            },
            success: function(res) {
                var select = $('#department_id');
                select.html('<option value="">Select Department</option>');
                res.data.forEach(function(dep) {
                    select.append('<option value="' + dep.id + '">' + dep.department_name + '</option>');
                });
                
                var filterSelect = $('#departmentFilter');
                filterSelect.html('<option value="">All Departments</option>');
                res.data.forEach(function(dep) {
                    filterSelect.append('<option value="' + dep.id + '">' + dep.department_name + '</option>');
                });
            }
        });
    }

    function applyFilter() {
        var departmentId = $('#departmentFilter').val();
        
        dataTable.ajax.url('/api/v1/employees?department_id=' + departmentId + '&per_page=' + perPage);
        dataTable.ajax.reload();
    }

    function resetFilter() {
        $('#departmentFilter').val('');
        dataTable.search('').draw();
        dataTable.ajax.url('/api/v1/employees?per_page=' + perPage);
        dataTable.ajax.reload();
    }

    function editEmployee(id) {
        $.ajax({
            url: '/api/v1/employees/' + id,
            type: 'GET',
            headers: {
                'Authorization': 'Bearer ' + authToken,
                'Accept': 'application/json'
            },
            success: function(res) {
                var emp = res.data;
                $('#employeeId').val(emp.id);
                $('[name="name"]').val(emp.user ? emp.user.name : '');
                $('[name="email"]').val(emp.user ? emp.user.email : '');
                $('#department_id').val(emp.department_id);
                $('[name="phone"]').val(emp.phone ? emp.phone : '');
                $('[name="address"]').val(emp.address ? emp.address : '');
                $('[name="hire_date"]').val(emp.hire_date ? emp.hire_date : '');
                $('[name="salary"]').val(emp.salary ? emp.salary : '');
                $('[name="password"]').val('');
                new bootstrap.Modal(document.getElementById('employeeModal')).show();
            }
        });
    }

    function deleteEmployee(id) {
        if (!confirm('Are you sure you want to delete this employee?')) return;

        $.ajax({
            url: '/api/v1/employees/' + id,
            type: 'DELETE',
            headers: {
                'Authorization': 'Bearer ' + authToken,
                'Accept': 'application/json'
            },
            success: function() {
                dataTable.ajax.reload();
            },
            error: function(err) {
                console.error('Error:', err);
                alert('Error deleting employee');
            }
        });
    }
</script>
@endsection