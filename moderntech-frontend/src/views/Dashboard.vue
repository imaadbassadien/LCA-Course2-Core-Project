<script setup>
import { ref, onMounted } from "vue";
import { api } from "../services/api";

const user = ref(null);
const stats = ref({
  employees: 0,
  timeOff: 0,
  payroll: 0,
});
const loading = ref(true);

onMounted(async () => {
  try {
    user.value = await api.currentUser();

    const [employees, timeOff, payroll] = await Promise.all([
      api.getEmployees(),
      api.getTimeOffRequests(),
      api.getPayroll(),
    ]);

    stats.value = {
      employees: employees.length,
      timeOff: timeOff.length,
      payroll: payroll.length,
    };
  } catch {
    // user will be redirected by router guard
  } finally {
    loading.value = false;
  }
});
</script>

<template>
  <section v-if="!loading">
    <h1>Dashboard</h1>
    <p>Welcome, {{ user?.email }} ({{ user?.role }})</p>

    <div class="stats">
      <div class="stat-card">
        <h3>Employees</h3>
        <p>{{ stats.employees }}</p>
      </div>
      <div class="stat-card">
        <h3>Time-Off Requests</h3>
        <p>{{ stats.timeOff }}</p>
      </div>
      <div class="stat-card">
        <h3>Payroll Records</h3>
        <p>{{ stats.payroll }}</p>
      </div>
    </div>

    <nav class="dashboard-links">
      <router-link to="/employees">Manage Employees</router-link>
      <router-link to="/time-off">Time-Off Requests</router-link>
      <router-link to="/payroll">Payroll</router-link>
    </nav>
  </section>

  <p v-else>Loading dashboard...</p>
</template>

<style scoped>
.stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 0.75rem;
  margin: 1rem 0;
}

.stat-card {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  padding: 0.75rem;
  border-radius: 6px;
}

.stat-card h3 {
  margin: 0 0 0.25rem;
  font-size: 0.95rem;
}

.dashboard-links {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.dashboard-links a {
  background: #2563eb;
  color: #fff;
  padding: 0.4rem 0.6rem;
  border-radius: 4px;
  text-decoration: none;
}
</style>
