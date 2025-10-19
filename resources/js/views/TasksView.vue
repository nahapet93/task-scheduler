<template>
  <v-container fluid class="pa-4">
    <div class="d-flex justify-space-between align-center mb-4">
      <h1 class="text-h4">Tasks Board</h1>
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
          <v-col cols="12" md="4">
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
          <v-col cols="12" md="4">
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
          <v-col cols="12" md="4">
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

    <!-- Loading -->
    <v-progress-linear v-if="tasksStore.loading" indeterminate class="mb-4" />

    <!-- Kanban Board -->
    <v-row class="kanban-board">
      <v-col
        v-for="column in kanbanColumns"
        :key="column.value"
        cols="12"
        md="6"
        lg="3"
        class="kanban-column"
      >
        <v-card class="h-100 d-flex flex-column kanban-column-card">
          <v-card-title class="text-center" :style="{ backgroundColor: getStatusColor(column.value), color: 'white' }">
            <div class="d-flex align-center justify-center">
              <span class="text-uppercase font-weight-bold">{{ column.title }}</span>
              <v-chip size="small" class="ml-2" color="white" variant="text">
                {{ getTasksByStatus(column.value).length }}
              </v-chip>
            </div>
          </v-card-title>
          <v-divider />
          <v-card-text class="flex-grow-1 pa-2 kanban-column-content">
            <!-- Tasks in this column -->
            <div
              v-for="task in getTasksByStatus(column.value)"
              :key="task.id"
              class="mb-2"
            >
              <v-card
                class="task-card"
                elevation="2"
                :style="{ minHeight: '220px', maxHeight: '220px', display: 'flex', flexDirection: 'column' }"
              >
                <v-card-title class="text-subtitle-1 pa-3 pb-2">
                  <div class="task-title">{{ task.title }}</div>
                </v-card-title>
                <v-card-text class="pa-3 pt-1 flex-grow-1 d-flex flex-column">
                  <div v-if="task.description" class="text-caption text-truncate mb-2 flex-shrink-0">
                    {{ task.description }}
                  </div>
                  <div class="mt-auto">
                    <div class="text-caption mb-1">
                      <v-icon size="small">mdi-calendar</v-icon>
                      <span class="ml-1">{{ formatDate(task.start_date) }} - {{ formatDate(task.end_date) }}</span>
                    </div>
                    <div class="text-caption font-weight-bold">
                      <v-icon size="small">mdi-account</v-icon>
                      <span class="ml-1">{{ task.assigned_user?.name || 'Unknown' }}</span>
                    </div>
                  </div>
                </v-card-text>
                <v-card-actions v-if="authStore.isAdmin" class="pa-3 pt-0 action-buttons">
                  <v-menu v-if="authStore.isAdmin">
                    <template #activator="{ props }">
                      <v-btn
                        size="small"
                        variant="tonal"
                        color="primary"
                        v-bind="props"
                        prepend-icon="mdi-swap-horizontal"
                        class="text-none font-weight-bold"
                      >
                        Move
                      </v-btn>
                    </template>
                    <v-list density="compact">
                      <v-list-item
                        v-for="status in kanbanColumns.filter(c => c.value !== task.status)"
                        :key="status.value"
                        @click="changeTaskStatus(task, status.value)"
                      >
                        <v-list-item-title>{{ status.title }}</v-list-item-title>
                      </v-list-item>
                    </v-list>
                  </v-menu>
                  <v-btn
                    size="small"
                    variant="tonal"
                    color="primary"
                    @click="editTask(task)"
                    class="text-none font-weight-bold"
                  >
                    Edit
                  </v-btn>
                  <v-btn
                    size="small"
                    variant="tonal"
                    color="error"
                    @click="confirmDelete(task)"
                    class="text-none font-weight-bold"
                  >
                    Delete
                  </v-btn>
                </v-card-actions>
              </v-card>
            </div>

            <!-- Empty state for column -->
            <div v-if="getTasksByStatus(column.value).length === 0" class="text-center pa-4 text-grey">
              <v-icon size="48" color="grey-lighten-2">mdi-clipboard-outline</v-icon>
              <div class="text-caption mt-2">No tasks</div>
            </div>
          </v-card-text>
        </v-card>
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
import type { Task, TaskFilters, TaskStatus } from '../types';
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
  per_page: 100,
});

const kanbanColumns = [
  { title: 'Pending', value: 'pending' as TaskStatus },
  { title: 'In Progress', value: 'in_progress' as TaskStatus },
  { title: 'Completed', value: 'completed' as TaskStatus },
  { title: 'On Hold', value: 'on_hold' as TaskStatus },
];

const sortOptions = [
  { title: 'Created Date', value: 'created_at' },
  { title: 'Start Date', value: 'start_date' },
  { title: 'End Date', value: 'end_date' },
  { title: 'Title', value: 'title' },
];

const userOptions = computed(() => tasksStore.users);

let debounceTimeout: ReturnType<typeof setTimeout> | null = null;

const getTasksByStatus = (status: TaskStatus): Task[] => {
  return tasksStore.tasks.filter(task => task.status === status);
};

const changeTaskStatus = async (task: Task, newStatus: TaskStatus) => {
  try {
    await tasksStore.updateTask(task.id, { status: newStatus });
  } catch (error) {
    console.error('Failed to update task status:', error);
  }
};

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
    pending: '#FF9800',
    in_progress: '#2196F3',
    completed: '#4CAF50',
    on_hold: '#9E9E9E',
  };
  return colors[status] || '#9E9E9E';
};

const formatDate = (date: string) => {
  return new Date(date).toLocaleDateString();
};

onMounted(async () => {
  await tasksStore.fetchUsers();
  await fetchTasksData();
});
</script>

<style scoped>
.kanban-board {
  min-height: 500px;
}

.kanban-column {
  display: flex;
  min-width: 0;
}

.kanban-column-card {
  width: 100%;
  min-width: 250px;
}

.kanban-column-content {
  overflow-y: auto;
  max-height: calc(100vh - 350px);
  min-height: 300px;
}

.task-card {
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s;
}

.task-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2) !important;
}

.task-title {
  display: -webkit-box;
  line-clamp: 2;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  text-overflow: ellipsis;
  line-height: 1.3;
  word-break: break-word;
}

.text-truncate {
  display: -webkit-box;
  line-clamp: 1;
  -webkit-line-clamp: 1;
  -webkit-box-orient: vertical;
  overflow: hidden;
  text-overflow: ellipsis;
}

.action-buttons {
  gap: 4px;
}

.h-100 {
  height: 100%;
}
</style>
