export interface User {
  id: number;
  name: string;
  email: string;
  is_admin: boolean;
  created_at?: string;
  updated_at?: string;
}

export interface Task {
  id: number;
  title: string;
  description: string | null;
  start_date: string;
  end_date: string;
  status: TaskStatus;
  assigned_to: number;
  assigned_user?: User;
  created_by: number;
  creator?: User;
  created_at?: string;
  updated_at?: string;
}

export type TaskStatus = 'pending' | 'in_progress' | 'completed' | 'on_hold';

export interface AuthResponse {
  user: User;
  token: string;
  message: string;
}

export interface LoginCredentials {
  email: string;
  password: string;
}

export interface RegisterCredentials {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
}

export interface TaskFormData {
  title: string;
  description?: string;
  start_date: string;
  end_date: string;
  status: TaskStatus;
  assigned_to: number;
}

export interface PaginatedResponse<T> {
  data: T[];
  links?: {
    first: string;
    last: string;
    prev: string | null;
    next: string | null;
  };
  meta?: {
    current_page: number;
    from: number;
    last_page: number;
    per_page: number;
    to: number;
    total: number;
  };
}

export interface TaskFilters {
  status?: TaskStatus;
  assigned_to?: number;
  search?: string;
  sort_by?: string;
  sort_order?: 'asc' | 'desc';
  per_page?: number;
}
