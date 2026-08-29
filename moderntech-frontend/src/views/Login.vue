<script setup>
import { reactive, ref } from "vue";
import { useRouter } from "vue-router";
import { api } from "../services/api";

const router = useRouter();

const form = reactive({
  email: "",
  password: "",
});

const errorMessage = ref("");
const loading = ref(false);

async function login() {
  errorMessage.value = "";
  loading.value = true;

  try {
    await api.login(form.email, form.password);
    router.push("/dashboard");
  } catch (error) {
    errorMessage.value = error.message;
  } finally {
    loading.value = false;
  }
}
</script>

<template>
  <main class="login-page">
    <form @submit.prevent="login" class="login-form">
      <h1>ModernTech HR Login</h1>

      <p v-if="errorMessage" class="error">
        {{ errorMessage }}
      </p>

      <label>
        Email
        <input v-model="form.email" type="email" required />
      </label>

      <label>
        Password
        <input v-model="form.password" type="password" required />
      </label>

      <button type="submit" :disabled="loading">
        {{ loading ? "Logging in..." : "Login" }}
      </button>
    </form>
  </main>
</template>

<style scoped>
.login-page {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  background: #f1f5f9;
}

.login-form {
  background: #fff;
  padding: 1.5rem;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  width: 100%;
  max-width: 320px;
}

.login-form h1 {
  margin-top: 0;
  font-size: 1.25rem;
}

.login-form label {
  display: block;
  margin-bottom: 0.75rem;
}

.login-form input {
  width: 100%;
  padding: 0.4rem;
  margin-top: 0.25rem;
  box-sizing: border-box;
}

.login-form button {
  width: 100%;
  padding: 0.5rem;
  background: #2563eb;
  color: #fff;
  border: none;
  border-radius: 4px;
  cursor: pointer;
}

.error {
  color: #dc2626;
  font-size: 0.9rem;
  margin-bottom: 0.5rem;
}
</style>
