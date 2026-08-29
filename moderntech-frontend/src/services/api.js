const API_URL = "http://localhost/moderntech-api/public";

// Internal helper (not exported)
async function apiRequest(endpoint, options = {}) {
  const response = await fetch(`${API_URL}${endpoint}`, {
    credentials: "include",
    headers: {
      "Content-Type": "application/json",
      ...(options.headers || {}),
    },
    ...options,
  });

  const result = await response.json();

  if (!response.ok || !result.success) {
    const error = new Error(result.message || "Request failed");
    error.status = response.status;
    error.errors = result.errors || {};
    throw error;
  }

  return result.data;
}

export const api = {
  login(email, password) {
    return apiRequest("/auth/login", {
      method: "POST",
      body: JSON.stringify({ email, password }),
    });
  },

  logout() {
    return apiRequest("/auth/logout", {
      method: "POST",
    });
  },

  currentUser() {
    return apiRequest("/auth/me");
  },

  getEmployees() {
    return apiRequest("/employees");
  },

  createEmployee(employee) {
    return apiRequest("/employees", {
      method: "POST",
      body: JSON.stringify(employee),
    });
  },

  updateEmployee(id, employee) {
    return apiRequest(`/employees/${id}`, {
      method: "PUT",
      body: JSON.stringify(employee),
    });
  },

  deleteEmployee(id) {
    return apiRequest(`/employees/${id}`, {
      method: "DELETE",
    });
  },

  getDepartments() {
    return apiRequest("/departments");
  },

  getTimeOffRequests() {
    return apiRequest("/time-off");
  },

  createTimeOffRequest(requestData) {
    return apiRequest("/time-off", {
      method: "POST",
      body: JSON.stringify(requestData),
    });
  },

  updateTimeOffStatus(id, status) {
    return apiRequest(`/time-off/${id}/status`, {
      method: "PATCH",
      body: JSON.stringify({ status }),
    });
  },

  getPayroll() {
    return apiRequest("/payroll");
  },

  createPayroll(payroll) {
    return apiRequest("/payroll", {
      method: "POST",
      body: JSON.stringify(payroll),
    });
  },
};

// Exported generic request for components like Departments.vue
export async function request(endpoint, options = {}) {
  return apiRequest(endpoint, options);
}
