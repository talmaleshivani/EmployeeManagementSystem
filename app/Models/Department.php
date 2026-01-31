<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use SoftDeletes;

    protected $table= "departments";

    protected $fillable = [
        'department_name',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
