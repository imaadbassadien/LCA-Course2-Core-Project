<script setup>
import { ref, onMounted, reactive } from "vue";
import { api } from "../services/api";

const records = ref([]);
const employees = ref([]);
const loading = ref(true);
const errorMessage = ref("");

const showForm = ref(false);

const form = reactive({
  employee_id: "",
  pay_period_start: "",
  pay_period_end: "",
  gross_salary: "",
  deductions: "0",
});

const formErrors = ref({});

async function loadData() {
  errorMessage.value = "";
  loading.value = true;

  try {
    const [recs, emps] = await Promise.all([
      api.getPayroll(),
      api.getEmployees(),
    ]);
    records.value = recs;
    employees.value = emps;
  } catch (error) {
    errorMessage.value = error.message;
  } finally {
    loading.value = false;
  }
}

function openCreate() {
  showForm.value = true;
  Object.assign(form, {
    employee_id: "",
    pay_period_start: "",
    pay_period_end: "",
    gross_salary: "",
    deductions: "0",
  });
  formErrors.value = {};
}

async function savePayroll() {
  formErrors.value = {};

  try {
    const payload = {
      employee_id: Number(form.employee_id),
      pay_period_start: form.pay_period_start,
      pay_period_end: form.pay_period_end,
      gross_salary: Number(form.gross_salary),
      deductions: Number(form.deductions),
    };

    await api.createPayroll(payload);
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

onMounted(loadData);
</script>

<template>
  <section>
    <h1>Payroll</h1>

    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <div class="actions">
      <button @click="openCreate">Add Payroll Record</button>
    </div>

    <div v-if="showForm" class="form-card">
      <h2>New Payroll Record</h2>

      <div class="form-row">
        <label>
          Employee
          <select v-model="form.employee_id">
            <option value="">Select employee</option>
            <option v-for="e in employees" :key="e.id" :value="e.id">
              {{ e.first_name }} {{ e.last_name }}
            </option>
          </select>
        </label>

        <label>
          Period start
          <input v-model="form.pay_period_start" type="date" />
        </label>

        <label>
          Period end
          <input v-model="form.pay_period_end" type="date" />
        </label>
      </div>

      <div class="form-row">
        <label>
          Gross salary
          <input v-model="form.gross_salary" type="number" step="0.01" />
        </label>

        <label>
          Deductions
          <input v-model="form.deductions" type="number" step="0.01" />
        </label>
      </div>

      <div v-if="Object.keys(formErrors).length" class="form-errors">
        <p v-for="(msg, field) in formErrors" :key="field">
          {{ msg }}
        </p>
      </div>

      <div class="form-actions">
        <button @click="savePayroll">Save</button>
        <button @click="showForm = false">Cancel</button>
      </div>
    </div>

    <div v-if="loading">Loading payroll records...</div>

    <table v-else-if="records.length">
      <thead>
        <tr>
          <th>Employee</th>
          <th>Period</th>
          <th>Gross</th>
          <th>Deductions</th>
          <th>Net</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="r in records" :key="r.id">
          <td>{{ r.first_name }} {{ r.last_name }}</td>
          <td>{{ r.pay_period_start }} – {{ r.pay_period_end }}</td>
          <td>{{ r.gross_salary }}</td>
          <td>{{ r.deductions }}</td>
          <td>{{ r.net_salary }}</td>
        </tr>
      </tbody>
    </table>

    <p v-else>No payroll records found.</p>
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
