<script setup>
import { ref, onMounted, reactive } from "vue";
import { api } from "../services/api";

const requests = ref([]);
const employees = ref([]);
const loading = ref(true);
const errorMessage = ref("");

const showForm = ref(false);

const form = reactive({
  employee_id: "",
  start_date: "",
  end_date: "",
  reason: "",
});

const formErrors = ref({});

async function loadData() {
  errorMessage.value = "";
  loading.value = true;

  try {
    const [reqs, emps] = await Promise.all([
      api.getTimeOffRequests(),
      api.getEmployees(),
    ]);
    requests.value = reqs;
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
    start_date: "",
    end_date: "",
    reason: "",
  });
  formErrors.value = {};
}

async function submitRequest() {
  formErrors.value = {};

  try {
    const payload = {
      employee_id: Number(form.employee_id),
      start_date: form.start_date,
      end_date: form.end_date,
      reason: form.reason,
    };

    await api.createTimeOffRequest(payload);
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

async function updateStatus(id, status) {
  try {
    await api.updateTimeOffStatus(id, status);
    await loadData();
  } catch (error) {
    errorMessage.value = error.message;
  }
}

onMounted(loadData);
</script>

<template>
  <section>
    <h1>Time-Off Requests</h1>

    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <div class="actions">
      <button @click="openCreate">New Request</button>
    </div>

    <div v-if="showForm" class="form-card">
      <h2>New Time-Off Request</h2>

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
          Start date
          <input v-model="form.start_date" type="date" />
        </label>

        <label>
          End date
          <input v-model="form.end_date" type="date" />
        </label>
      </div>

      <label>
        Reason
        <textarea v-model="form.reason" rows="3" style="width: 100%"></textarea>
      </label>

      <div v-if="Object.keys(formErrors).length" class="form-errors">
        <p v-for="(msg, field) in formErrors" :key="field">
          {{ msg }}
        </p>
      </div>

      <div class="form-actions">
        <button @click="submitRequest">Submit</button>
        <button @click="showForm = false">Cancel</button>
      </div>
    </div>

    <div v-if="loading">Loading time-off requests...</div>

    <table v-else-if="requests.length">
      <thead>
        <tr>
          <th>Employee</th>
          <th>Start</th>
          <th>End</th>
          <th>Reason</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="r in requests" :key="r.id">
          <td>{{ r.first_name }} {{ r.last_name }}</td>
          <td>{{ r.start_date }}</td>
          <td>{{ r.end_date }}</td>
          <td>{{ r.reason }}</td>
          <td>{{ r.status }}</td>
          <td>
            <button
              v-if="r.status === 'pending'"
              @click="updateStatus(r.id, 'approved')"
            >
              Approve
            </button>
            <button
              v-if="r.status === 'pending'"
              @click="updateStatus(r.id, 'rejected')"
            >
              Reject
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <p v-else>No time-off requests found.</p>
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
