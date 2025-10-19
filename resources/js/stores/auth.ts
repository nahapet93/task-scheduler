import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import type { User, LoginCredentials, RegisterCredentials } from '../types';
import { authApi } from '../api/auth';

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null);
  const token = ref<string | null>(null);
  const loading = ref(false);
  const error = ref<string | null>(null);

  const isAuthenticated = computed(() => !!token.value);
  const isAdmin = computed(() => user.value?.is_admin ?? false);

  function setAuth(authToken: string, authUser: User) {
    token.value = authToken;
    user.value = authUser;
    localStorage.setItem('auth_token', authToken);
    localStorage.setItem('user', JSON.stringify(authUser));
  }

  function clearAuth() {
    token.value = null;
    user.value = null;
    localStorage.removeItem('auth_token');
    localStorage.removeItem('user');
  }

  async function login(credentials: LoginCredentials) {
    loading.value = true;
    error.value = null;
    try {
      const response = await authApi.login(credentials);
      setAuth(response.token, response.user);
      return response;
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Login failed';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function register(credentials: RegisterCredentials) {
    loading.value = true;
    error.value = null;
    try {
      const response = await authApi.register(credentials);
      setAuth(response.token, response.user);
      return response;
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Registration failed';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function logout() {
    loading.value = true;
    try {
      await authApi.logout();
    } catch (err) {
      console.error('Logout error:', err);
    } finally {
      clearAuth();
      loading.value = false;
    }
  }

  async function fetchUser() {
    loading.value = true;
    error.value = null;
    try {
      const response = await authApi.me();
      user.value = response.user;
      localStorage.setItem('user', JSON.stringify(response.user));
      return response.user;
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to fetch user';
      clearAuth();
      throw err;
    } finally {
      loading.value = false;
    }
  }

  function initializeAuth() {
    const storedToken = localStorage.getItem('auth_token');
    const storedUser = localStorage.getItem('user');

    if (storedToken && storedUser) {
      token.value = storedToken;
      user.value = JSON.parse(storedUser);
    }
  }

  return {
    user,
    token,
    loading,
    error,
    isAuthenticated,
    isAdmin,
    login,
    register,
    logout,
    fetchUser,
    initializeAuth,
  };
});
