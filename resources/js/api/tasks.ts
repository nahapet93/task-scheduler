import type { Task, TaskFormData, TaskFilters, PaginatedResponse, User } from '../types';
import apiClient from './axios';

export const tasksApi = {
  async getAll(filters?: TaskFilters): Promise<PaginatedResponse<Task>> {
    const response = await apiClient.get<PaginatedResponse<Task>>('/tasks', {
      params: filters,
    });
    return response.data;
  },

  async getOne(id: number): Promise<{ task: Task }> {
    const response = await apiClient.get<{ task: Task }>(`/tasks/${id}`);
    return response.data;
  },

  async create(data: TaskFormData): Promise<{ task: Task; message: string }> {
    const response = await apiClient.post<{ task: Task; message: string }>('/tasks', data);
    return response.data;
  },

  async update(id: number, data: Partial<TaskFormData>): Promise<{ task: Task; message: string }> {
    const response = await apiClient.put<{ task: Task; message: string }>(`/tasks/${id}`, data);
    return response.data;
  },

  async delete(id: number): Promise<{ message: string }> {
    const response = await apiClient.delete<{ message: string }>(`/tasks/${id}`);
    return response.data;
  },
};

export const usersApi = {
  async getAll(): Promise<{ data: User[] }> {
    const response = await apiClient.get<{ data: User[] }>('/users');
    return response.data;
  },

  async getOne(id: number): Promise<{ user: User; assigned_tasks_count: number }> {
    const response = await apiClient.get<{ user: User; assigned_tasks_count: number }>(`/users/${id}`);
    return response.data;
  },
};
