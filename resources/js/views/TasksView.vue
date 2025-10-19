<template>
  <v-container fluid>
    <v-row>
      <v-col cols="12">
        <div class="d-flex justify-space-between align-center mb-4">
          <h1 class="text-h4">Tasks</h1>
          <v-btn
            v-if="authStore.isAdmin"
            color="primary"
            prepend-icon="mdi-plus"
            @click="showCreateDialog = true"
          >
            Create Task
          </v-btn>
        </div>

        <!-- Filters -->
        <v-card class="mb-4">
          <v-card-text>
            <v-row>
              <v-col cols="12" md="3">
                <v-text-field
                  v-model="filters.search"
                  label="Search"
                  prepend-inner-icon="mdi-magnify"
                  variant="outlined"
                  density="compact"
                  clearable
                  @update:model-value="fetchTasksDebounced"
                />
              </v-col>
              <v-col cols="12" md="3">
                <v-select
                  v-model="filters.status"
                  label="Status"
                  :items="statusOptions"
                  variant="outlined"
                  density="compact"
                  clearable
                  @update:model-value="fetchTasksData"
                />
              </v-col>
              <v-col cols="12" md="3">
                <v-select
                  v-model="filters.assigned_to"
                  label="Assigned To"
                  :items="userOptions"
                  item-title="name"
                  item-value="id"
                  variant="outlined"
                  density="compact"
                  clearable
                  @update:model-value="fetchTasksData"
                />
              </v-col>
              <v-col cols="12" md="3">
                <v-select
                  v-model="filters.sort_by"
                  label="Sort By"
                  :items="sortOptions"
                  variant="outlined"
                  density="compact"
                  @update:model-value="fetchTasksData"
                />
              </v-col>
            </v-row>
          </v-card-text>
        </v-card>

        <!-- Tasks List -->
        <v-row>
          <v-col
            v-for="task in tasksStore.tasks"
            :key="task.id"
            cols="12"
            md="6"
            lg="4"
          >
            <v-card>
              <v-card-title class="d-flex justify-space-between">
                <span>{{ task.title }}</span>
                <v-chip
                  :color="getStatusColor(task.status)"
                  size="small"
                >
                  {{ task.status.replace('_', ' ') }}
                </v-chip>
              </v-card-title>
              <v-card-text>
                <div v-if="task.description" class="mb-2">
                  {{ task.description }}
                </div>
                <div class="text-caption">
                  <v-icon size="small">mdi-calendar</v-icon>
                  {{ formatDate(task.start_date) }} - {{ formatDate(task.end_date) }}
                </div>
                <div class="text-caption mt-1">
                  <v-icon size="small">mdi-account</v-icon>
                  Assigned to: {{ task.assigned_user?.name || 'Unknown' }}
                </div>
              </v-card-text>
              <v-card-actions v-if="authStore.isAdmin">
                <v-btn
                  size="small"
                  variant="text"
                  color="primary"
                  @click="editTask(task)"
                >
                  Edit
                </v-btn>
                <v-btn
                  size="small"
                  variant="text"
                  color="error"
                  @click="confirmDelete(task)"
                >
                  Delete
                </v-btn>
              </v-card-actions>
            </v-card>
          </v-col>
        </v-row>

        <!-- Empty State -->
        <v-card v-if="!tasksStore.loading && tasksStore.tasks.length === 0" class="text-center pa-8">
          <v-icon size="64" color="grey-lighten-1">mdi-clipboard-text-off</v-icon>
          <div class="text-h6 mt-4">No tasks found</div>
          <div class="text-caption text-grey">
            {{ filters.search || filters.status || filters.assigned_to ? 'Try adjusting your filters' : 'Create your first task to get started' }}
          </div>
        </v-card>

        <!-- Loading -->
        <v-progress-linear v-if="tasksStore.loading" indeterminate />
      </v-col>
    </v-row>

    <!-- Create/Edit Dialog -->
    <TaskFormDialog
      v-model="showCreateDialog"
      :task="selectedTask"
      @saved="onTaskSaved"
    />

    <!-- Delete Confirmation Dialog -->
    <v-dialog v-model="showDeleteDialog" max-width="400">
      <v-card>
        <v-card-title>Confirm Delete</v-card-title>
        <v-card-text>
          Are you sure you want to delete the task "{{ taskToDelete?.title }}"?
        </v-card-text>
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="showDeleteDialog = false">Cancel</v-btn>
          <v-btn color="error" variant="text" @click="deleteTaskConfirmed">Delete</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-container>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useAuthStore } from '../stores/auth';
import { useTasksStore } from '../stores/tasks';
import type { Task, TaskFilters } from '../types';
import TaskFormDialog from '../components/TaskFormDialog.vue';

const authStore = useAuthStore();
const tasksStore = useTasksStore();

const showCreateDialog = ref(false);
const showDeleteDialog = ref(false);
const selectedTask = ref<Task | null>(null);
const taskToDelete = ref<Task | null>(null);

const filters = ref<TaskFilters>({
  search: '',
  status: undefined,
  assigned_to: undefined,
  sort_by: 'created_at',
  sort_order: 'desc',
  per_page: 15,
});

const statusOptions = [
  { title: 'Pending', value: 'pending' },
  { title: 'In Progress', value: 'in_progress' },
  { title: 'Completed', value: 'completed' },
  { title: 'On Hold', value: 'on_hold' },
];

const sortOptions = [
  { title: 'Created Date', value: 'created_at' },
  { title: 'Start Date', value: 'start_date' },
  { title: 'End Date', value: 'end_date' },
  { title: 'Title', value: 'title' },
];

const userOptions = computed(() => tasksStore.users);

let debounceTimeout: ReturnType<typeof setTimeout> | null = null;

const fetchTasksDebounced = () => {
  if (debounceTimeout) {
    clearTimeout(debounceTimeout);
  }
  debounceTimeout = setTimeout(() => {
    fetchTasksData();
  }, 500);
};

const fetchTasksData = async () => {
  try {
    await tasksStore.fetchTasks(filters.value);
  } catch (error) {
    console.error('Failed to fetch tasks:', error);
  }
};

const editTask = (task: Task) => {
  selectedTask.value = task;
  showCreateDialog.value = true;
};

const confirmDelete = (task: Task) => {
  taskToDelete.value = task;
  showDeleteDialog.value = true;
};

const deleteTaskConfirmed = async () => {
  if (!taskToDelete.value) return;
  try {
    await tasksStore.deleteTask(taskToDelete.value.id);
    showDeleteDialog.value = false;
    taskToDelete.value = null;
  } catch (error) {
    console.error('Failed to delete task:', error);
  }
};

const onTaskSaved = () => {
  showCreateDialog.value = false;
  selectedTask.value = null;
  fetchTasksData();
};

const getStatusColor = (status: string) => {
  const colors: Record<string, string> = {
    pending: 'orange',
    in_progress: 'blue',
    completed: 'green',
    on_hold: 'grey',
  };
  return colors[status] || 'grey';
};

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString();
};

onMounted(async () => {
  await tasksStore.fetchUsers();
  await fetchTasksData();
});
</script>
