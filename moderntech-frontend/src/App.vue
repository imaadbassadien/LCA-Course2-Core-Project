<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import { api } from "./services/api";

const router = useRouter();
const user = ref(null);
const loading = ref(true);

onMounted(async () => {
  try {
    user.value = await api.currentUser();
  } catch {
    user.value = null;
  } finally {
    loading.value = false;
  }
});

async function logout() {
  try {
    await api.logout();
  } finally {
    user.value = null;
    router.push("/login");
  }
}
</script>

<template>
  <div id="app">
    <nav class="navbar">
      <div class="brand">ModernTech HR</div>
      <div class="nav-links">
        <template v-if="user">
          <router-link to="/dashboard">Dashboard</router-link>
          <router-link to="/employees">Employees</router-link>
          <router-link to="/departments">Departments</router-link>
          <router-link to="/time-off">Time Off</router-link>
          <router-link to="/payroll">Payroll</router-link>
          <button @click="logout">Logout</button>
        </template>
        <template v-else>
          <router-link to="/login">Login</router-link>
        </template>
      </div>
    </nav>

    <main class="main-content">
      <router-view />
    </main>
  </div>
</template>

<style scoped>
.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem 1rem;
  background: #1e293b;
  color: #fff;
}

.brand {
  font-weight: bold;
  font-size: 1.1rem;
}

.nav-links {
  display: flex;
  gap: 0.75rem;
  align-items: center;
}

.nav-links a,
.nav-links button {
  color: #fff;
  text-decoration: none;
  background: transparent;
  border: 1px solid #fff;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
  cursor: pointer;
}

.main-content {
  padding: 1rem;
}
</style>
