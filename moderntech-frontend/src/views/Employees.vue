<script setup>
import { ref, onMounted, reactive } from "vue";
import { api } from "../services/api";

const employees = ref([]);
const departments = ref([]);
const loading = ref(true);
const errorMessage = ref("");

const showForm = ref(false);
const editingId = ref(null);

const form = reactive({
  first_name: "",
  last_name: "",
  email: "",
  job_title: "",
  department_id: "",
  salary: "",
  hire_date: "",
});

const formErrors = ref({});

async function loadData() {
  errorMessage.value = "";
  loading.value = true;

  try {
    const [emp, dept] = await Promise.all([
      api.getEmployees(),
      api.getDepartments(),
    ]);
    employees.value = emp;
    departments.value = dept;
  } catch (error) {
    errorMessage.value = error.message;
  } finally {
    loading.value = false;
  }
}

function openCreate() {
  showForm.value = true;
  editingId.value = null;
  Object.assign(form, {
    first_name: "",
    last_name: "",
    email: "",
    job_title: "",
    department_id: "",
    salary: "",
    hire_date: "",
  });
  formErrors.value = {};
}

function openEdit(employee) {
  showForm.value = true;
  editingId.value = employee.id;
  Object.assign(form, {
    first_name: employee.first_name,
    last_name: employee.last_name,
    email: employee.email,
    job_title: employee.job_title,
    department_id: employee.department_id,
    salary: employee.salary,
    hire_date: employee.hire_date,
  });
  formErrors.value = {};
}

async function saveEmployee() {
  formErrors.value = {};

  try {
    const payload = {
      ...form,
      department_id: Number(form.department_id),
      salary: Number(form.salary),
    };

    if (editingId.value) {
      await api.updateEmployee(editingId.value, payload);
    } else {
      await api.createEmployee(payload);
    }

    showForm.value = false;
    await loadData();
  } catch (error) {
    if (error.errors && Object.keys(error.errors).length) {
      formErrors.value = error.errors;
    } else {
      errorMessage.value = error.message;
    }
  }
}

async function removeEmployee(id) {
  if (!confirm("Delete this employee?")) return;

  try {
    await api.deleteEmployee(id);
    await loadData();
  } catch (error) {
    errorMessage.value = error.message;
  }
}

onMounted(loadData);
</script>

<template>
  <section>
    <h1>Employees</h1>

    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <div class="actions">
      <button @click="openCreate">Add Employee</button>
    </div>

    <div v-if="showForm" class="form-card">
      <h2>{{ editingId ? "Edit" : "Add" }} Employee</h2>

      <div class="form-row">
        <label>
          First name
          <input v-model="form.first_name" />
        </label>
        <label>
          Last name
          <input v-model="form.last_name" />
        </label>
      </div>

      <div class="form-row">
        <label>
          Email
          <input v-model="form.email" type="email" />
        </label>
        <label>
          Job title
          <input v-model="form.job_title" />
        </label>
      </div>

      <div class="form-row">
        <label>
          Department
          <select v-model="form.department_id">
            <option value="">Select department</option>
            <option v-for="d in departments" :key="d.id" :value="d.id">
              {{ d.name }}
            </option>
          </select>
        </label>

        <label>
          Salary
          <input v-model="form.salary" type="number" step="0.01" />
        </label>

        <label>
          Hire date
          <input v-model="form.hire_date" type="date" />
        </label>
      </div>

      <div v-if="Object.keys(formErrors).length" class="form-errors">
        <p v-for="(msg, field) in formErrors" :key="field">
          {{ msg }}
        </p>
      </div>

      <div class="form-actions">
        <button @click="saveEmployee">Save</button>
        <button @click="showForm = false">Cancel</button>
      </div>
    </div>

    <div v-if="loading">Loading employees...</div>

    <table v-else-if="employees.length">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Department</th>
          <th>Job title</th>
          <th>Salary</th>
          <th>Hire date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="e in employees" :key="e.id">
          <td>{{ e.first_name }} {{ e.last_name }}</td>
          <td>{{ e.email }}</td>
          <td>{{ e.department_name }}</td>
          <td>{{ e.job_title }}</td>
          <td>{{ e.salary }}</td>
          <td>{{ e.hire_date }}</td>
          <td>
            <button @click="openEdit(e)">Edit</button>
            <button @click="removeEmployee(e.id)">Delete</button>
          </td>
        </tr>
      </tbody>
    </table>

    <p v-else>No employees found.</p>
  </section>
</template>

<style scoped>
.actions {
  margin-bottom: 0.75rem;
}

.form-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  padding: 0.75rem;
  border-radius: 6px;
  margin-bottom: 1rem;
}

.form-row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}

.form-row label {
  display: block;
}

.form-row input,
.form-row select {
  width: 100%;
  padding: 0.3rem;
  box-sizing: border-box;
}

.form-errors {
  color: #dc2626;
  font-size: 0.9rem;
  margin-bottom: 0.5rem;
}

.form-actions {
  display: flex;
  gap: 0.5rem;
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  border: 1px solid #e2e8f0;
  padding: 0.4rem;
  text-align: left;
}

.error {
  color: #dc2626;
  margin-bottom: 0.5rem;
}
</style>
