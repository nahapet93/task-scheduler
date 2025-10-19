import { defineStore } from 'pinia';
import { ref } from 'vue';
import type { Task, TaskFormData, TaskFilters, User } from '../types';
import { tasksApi, usersApi } from '../api/tasks';

export const useTasksStore = defineStore('tasks', () => {
  const tasks = ref<Task[]>([]);
  const users = ref<User[]>([]);
  const currentTask = ref<Task | null>(null);
  const loading = ref(false);
  const error = ref<string | null>(null);
  const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 15,
    total: 0,
  });

  async function fetchTasks(filters?: TaskFilters) {
    loading.value = true;
    error.value = null;
    try {
      const response = await tasksApi.getAll(filters);
      tasks.value = response.data;
      if (response.meta) {
        pagination.value = {
          current_page: response.meta.current_page,
          last_page: response.meta.last_page,
          per_page: response.meta.per_page,
          total: response.meta.total,
        };
      }
      return response;
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to fetch tasks';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function fetchTask(id: number) {
    loading.value = true;
    error.value = null;
    try {
      const response = await tasksApi.getOne(id);
      currentTask.value = response.task;
      return response.task;
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to fetch task';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function createTask(data: TaskFormData) {
    loading.value = true;
    error.value = null;
    try {
      const response = await tasksApi.create(data);
      tasks.value.unshift(response.task);
      return response;
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to create task';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function updateTask(id: number, data: Partial<TaskFormData>) {
    loading.value = true;
    error.value = null;
    try {
      const response = await tasksApi.update(id, data);
      const index = tasks.value.findIndex(t => t.id === id);
      if (index !== -1) {
        tasks.value[index] = response.task;
      }
      if (currentTask.value?.id === id) {
        currentTask.value = response.task;
      }
      return response;
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to update task';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function deleteTask(id: number) {
    loading.value = true;
    error.value = null;
    try {
      const response = await tasksApi.delete(id);
      tasks.value = tasks.value.filter(t => t.id !== id);
      if (currentTask.value?.id === id) {
        currentTask.value = null;
      }
      return response;
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to delete task';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  async function fetchUsers() {
    loading.value = true;
    error.value = null;
    try {
      const response = await usersApi.getAll();
      users.value = response.data;
      return response.data;
    } catch (err: any) {
      error.value = err.response?.data?.message || 'Failed to fetch users';
      throw err;
    } finally {
      loading.value = false;
    }
  }

  return {
    tasks,
    users,
    currentTask,
    loading,
    error,
    pagination,
    fetchTasks,
    fetchTask,
    createTask,
    updateTask,
    deleteTask,
    fetchUsers,
  };
});
