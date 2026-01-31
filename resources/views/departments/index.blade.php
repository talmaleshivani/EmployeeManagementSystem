@extends('layouts.app')
@section('content')
<div class="container mt-5">
    <div class="d-flex justify-content-between mb-3">
        <h3>Departments</h3>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">Add Department</button>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered" id="departmentsTable">
            <thead>
                <tr>
                    <th>Sr. No.</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <!-- Add/Edit Modal -->
    <div class="modal fade" id="addDepartmentModal" tabindex="-1" aria-labelledby="addDepartmentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addDepartmentModalLabel">Add Department</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="departmentForm">
                        <input type="hidden" id="departmentId">
                        <div class="mb-3">
                            <label for="department_name" class="form-label">Department Name</label>
                            <input type="text" class="form-control" id="department_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-control" id="status">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Save</button>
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
var token = localStorage.getItem('token');
var dataTable;
var currentPage = 1;
var perPage = 10;

$(document).ready(function() {
    if (!token) {
        window.location.href = '/login';
        return;
    }
    
    dataTable = $('#departmentsTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/api/v1/departments',
            type: 'GET',
            headers: {
                'Authorization': 'Bearer ' + token,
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
                // Calculate starting serial number
                var startNo = (currentPage - 1) * perPage;
                json.data.forEach(function(item, index) {
                    item.sr_no = startNo + index + 1; 
                });
                return json.data;
            }
        },
        columns: [
            { 
                data: 'sr_no',
                orderable: false,
                searchable: false,
                width: '80px'
            },
            { 
                data: 'department_name'
            },
            { 
                data: 'status',
                width: '100px',
                render: function(data) {
                    if (data == 1) {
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
                    return '<button class="btn btn-sm btn-warning me-1" onclick="editDepartment(' + row.id + ')">Edit</button>' +
                           '<button class="btn btn-sm btn-danger" onclick="deleteDepartment(' + row.id + ')">Delete</button>';
                }
            }
        ],
        order: [[1, 'desc']],
        lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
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
            search: 'Search:',
            emptyTable: 'No departments found',
            zeroRecords: 'No matching departments found'
        },
        dom: '<"row"<"col-sm-12"t>><"row mt-3"<"col-sm-5"i><"col-sm-7"p>>'
    });
    
    $('#departmentForm').on('submit', function(e) {
        e.preventDefault();
        var id = $('#departmentId').val();
        var name = $('#department_name').val();
        var status = $('#status').val();
        var method = id ? 'PUT' : 'POST';
        var url = id ? '/api/v1/update_departments/' + id : '/api/v1/create_departments';
        
        $.ajax({
            url: url,
            type: method,
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token,
                'Accept': 'application/json'
            },
            data: JSON.stringify({ department_name: name, status: status }),
            success: function(data) {
                dataTable.ajax.reload();
                $('#departmentForm')[0].reset();
                $('#departmentId').val('');
                var modal = bootstrap.Modal.getInstance(document.getElementById('addDepartmentModal'));
                modal.hide();
            },
            error: function(err) {
                console.error('Error:', err);
                alert('Error saving department');
            }
        });
    });
});

function editDepartment(id) {
    $.ajax({
        url: '/api/v1/departments/' + id,
        type: 'GET',
        headers: {
            'Authorization': 'Bearer ' + token,
            'Accept': 'application/json'
        },
        success: function(res) {
            var dep = res.data;
            $('#departmentId').val(dep.id);
            $('#department_name').val(dep.department_name);
            $('#status').val(dep.status);
            var modal = new bootstrap.Modal(document.getElementById('addDepartmentModal'));
            modal.show();
        }
    });
}

function deleteDepartment(id) {
    if (confirm('Are you sure?')) {
        $.ajax({
            url: '/api/v1/departments/' + id,
            type: 'DELETE',
            headers: {
                'Authorization': 'Bearer ' + token,
                'Accept': 'application/json'
            },
            success: function() {
                dataTable.ajax.reload();
            },
            error: function(err) {
                console.error('Delete error:', err);
                alert('Error deleting department');
            }
        });
    }
}
</script>
@endsection

