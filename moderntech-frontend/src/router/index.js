import { createRouter, createWebHistory } from "vue-router";
import { api } from "../services/api";

const routes = [
  {
    path: "/",
    redirect: "/dashboard",
  },
  {
    path: "/login",
    component: () => import("../views/Login.vue"),
  },
  {
    path: "/dashboard",
    component: () => import("../views/Dashboard.vue"),
    meta: { requiresAuth: true },
  },
  {
    path: "/employees",
    component: () => import("../views/Employees.vue"),
    meta: { requiresAuth: true },
  },
  {
    path: "/time-off",
    component: () => import("../views/TimeOff.vue"),
    meta: { requiresAuth: true },
  },
  {
    path: "/payroll",
    component: () => import("../views/Payroll.vue"),
    meta: { requiresAuth: true },
  },
  {
    path: "/departments",
    component: () => import("../views/Departments.vue"),
    meta: { requiresAuth: true },
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach(async (to) => {
  if (!to.meta.requiresAuth) {
    return true;
  }

  try {
    await api.currentUser();
    return true;
  } catch {
    return "/login";
  }
});

export default router;
