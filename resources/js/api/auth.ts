import type { AuthResponse, LoginCredentials, RegisterCredentials, User } from '../types';
import apiClient from './axios';

export const authApi = {
  async login(credentials: LoginCredentials): Promise<AuthResponse> {
    const response = await apiClient.post<AuthResponse>('/login', credentials);
    return response.data;
  },

  async register(credentials: RegisterCredentials): Promise<AuthResponse> {
    const response = await apiClient.post<AuthResponse>('/register', credentials);
    return response.data;
  },

  async logout(): Promise<void> {
    await apiClient.post('/logout');
  },

  async me(): Promise<{ user: User }> {
    const response = await apiClient.get<{ user: User }>('/me');
    return response.data;
  },
};
