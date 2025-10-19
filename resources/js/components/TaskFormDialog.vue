<template>
  <v-dialog :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)" max-width="600">
    <v-card>
      <v-card-title>{{ task ? 'Edit Task' : 'Create Task' }}</v-card-title>
      <v-card-text>
        <v-form ref="formRef" @submit.prevent="handleSubmit">
          <v-text-field
            v-model="form.title"
            label="Title"
            variant="outlined"
            :error-messages="errors.title"
            required
          />
          <v-textarea
            v-model="form.description"
            label="Description"
            variant="outlined"
            :error-messages="errors.description"
            rows="3"
          />
          <v-row>
            <v-col cols="6">
              <v-text-field
                v-model="form.start_date"
                label="Start Date"
                type="date"
                variant="outlined"
                :error-messages="errors.start_date"
                required
              />
            </v-col>
            <v-col cols="6">
              <v-text-field
                v-model="form.end_date"
                label="End Date"
                type="date"
                variant="outlined"
                :error-messages="errors.end_date"
                required
              />
            </v-col>
          </v-row>
          <v-select
            v-model="form.status"
            label="Status"
            :items="statusOptions"
            variant="outlined"
            :error-messages="errors.status"
            required
          />
          <v-select
            v-model="form.assigned_to"
            label="Assigned To"
            :items="tasksStore.users"
            item-title="name"
            item-value="id"
            variant="outlined"
            :error-messages="errors.assigned_to"
            required
          />
          <v-alert v-if="tasksStore.error" type="error" class="mt-4">
            {{ tasksStore.error }}
          </v-alert>
        </v-form>
      </v-card-text>
      <v-card-actions>
        <v-spacer />
        <v-btn variant="text" @click="$emit('update:modelValue', false)">Cancel</v-btn>
        <v-btn color="primary" variant="text" :loading="tasksStore.loading" @click="handleSubmit">
          {{ task ? 'Update' : 'Create' }}
        </v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue';
import { useTasksStore } from '../stores/tasks';
import type { Task, TaskFormData } from '../types';

const props = defineProps<{
  modelValue: boolean;
  task?: Task | null;
}>();

const emit = defineEmits<{
  'update:modelValue': [value: boolean];
  'saved': [];
}>();

const tasksStore = useTasksStore();

const form = ref<TaskFormData>({
  title: '',
  description: '',
  start_date: '',
  end_date: '',
  status: 'pending',
  assigned_to: 0,
});

const errors = ref<Record<string, string[]>>({
  title: [],
  description: [],
  start_date: [],
  end_date: [],
  status: [],
  assigned_to: [],
});

const statusOptions = [
  { title: 'Pending', value: 'pending' },
  { title: 'In Progress', value: 'in_progress' },
  { title: 'Completed', value: 'completed' },
  { title: 'On Hold', value: 'on_hold' },
];

watch(() => props.task, (newTask) => {
  if (newTask) {
    form.value = {
      title: newTask.title,
      description: newTask.description || '',
      start_date: newTask.start_date,
      end_date: newTask.end_date,
      status: newTask.status,
      assigned_to: newTask.assigned_to,
    };
  } else {
    form.value = {
      title: '',
      description: '',
      start_date: '',
      end_date: '',
      status: 'pending',
      assigned_to: 0,
    };
  }
  errors.value = {
    title: [],
    description: [],
    start_date: [],
    end_date: [],
    status: [],
    assigned_to: [],
  };
}, { immediate: true });

const handleSubmit = async () => {
  errors.value = {
    title: [],
    description: [],
    start_date: [],
    end_date: [],
    status: [],
    assigned_to: [],
  };

  try {
    if (props.task) {
      await tasksStore.updateTask(props.task.id, form.value);
    } else {
      await tasksStore.createTask(form.value);
    }
    emit('saved');
  } catch (error: any) {
    if (error.response?.data?.errors) {
      errors.value = error.response.data.errors;
    }
  }
};
</script>
