<script setup>
import { ref, onMounted, reactive } from "vue";
import { api, request } from "../services/api";

const departments = ref([]);
const loading = ref(true);
const errorMessage = ref("");

const showForm = ref(false);

const form = reactive({
  name: "",
  location: "",
});

const formErrors = ref({});

async function loadData() {
  errorMessage.value = "";
  loading.value = true;

  try {
    departments.value = await api.getDepartments();
  } catch (error) {
    errorMessage.value = error.message;
  } finally {
    loading.value = false;
  }
}

function openCreate() {
  showForm.value = true;
  form.name = "";
  form.location = "";
  formErrors.value = {};
}

async function saveDepartment() {
  formErrors.value = {};

  try {
    await request("/departments", {
      method: "POST",
      body: JSON.stringify({
        name: form.name,
        location: form.location,
      }),
    });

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
    <h1>Departments</h1>

    <p v-if="errorMessage" class="error">{{ errorMessage }}</p>

    <div class="actions">
      <button @click="openCreate">Add Department</button>
    </div>

    <div v-if="showForm" class="form-card">
      <h2>Add Department</h2>

      <div class="form-row">
        <label>
          Name
          <input v-model="form.name" />
        </label>

        <label>
          Location
          <input v-model="form.location" />
        </label>
      </div>

      <div v-if="Object.keys(formErrors).length" class="form-errors">
        <p v-for="(msg, field) in formErrors" :key="field">
          {{ msg }}
        </p>
      </div>

      <div class="form-actions">
        <button @click="saveDepartment">Save</button>
        <button @click="showForm = false">Cancel</button>
      </div>
    </div>

    <div v-if="loading">Loading departments...</div>

    <table v-else-if="departments.length">
      <thead>
        <tr>
          <th>Name</th>
          <th>Location</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="d in departments" :key="d.id">
          <td>{{ d.name }}</td>
          <td>{{ d.location }}</td>
        </tr>
      </tbody>
    </table>

    <p v-else>No departments found.</p>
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

.form-row input {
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
