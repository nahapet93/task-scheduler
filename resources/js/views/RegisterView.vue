<template>
  <v-container class="fill-height" fluid>
    <v-row align="center" justify="center">
      <v-col cols="12" sm="8" md="5">
        <v-card elevation="8">
          <v-card-title class="text-h5 text-center pa-4">
            Task Scheduler - Register
          </v-card-title>
          <v-card-text>
            <v-form @submit.prevent="handleRegister">
              <v-text-field
                v-model="form.name"
                label="Name"
                variant="outlined"
                prepend-inner-icon="mdi-account"
                :error-messages="nameErrors"
                required
              />
              <v-text-field
                v-model="form.email"
                label="Email"
                type="email"
                variant="outlined"
                prepend-inner-icon="mdi-email"
                :error-messages="emailErrors"
                required
              />
              <v-text-field
                v-model="form.password"
                label="Password"
                :type="showPassword ? 'text' : 'password'"
                variant="outlined"
                prepend-inner-icon="mdi-lock"
                :append-inner-icon="showPassword ? 'mdi-eye' : 'mdi-eye-off'"
                @click:append-inner="showPassword = !showPassword"
                :error-messages="passwordErrors"
                required
              />
              <v-text-field
                v-model="form.password_confirmation"
                label="Confirm Password"
                :type="showPassword ? 'text' : 'password'"
                variant="outlined"
                prepend-inner-icon="mdi-lock-check"
                :error-messages="confirmPasswordErrors"
                required
              />
              <v-alert v-if="authStore.error" type="error" class="mb-4">
                {{ authStore.error }}
              </v-alert>
              <v-btn
                type="submit"
                color="primary"
                block
                size="large"
                :loading="authStore.loading"
              >
                Register
              </v-btn>
            </v-form>
          </v-card-text>
          <v-card-actions class="justify-center">
            <v-btn variant="text" :to="{ name: 'login' }">
              Already have an account? Login
            </v-btn>
          </v-card-actions>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const router = useRouter();
const authStore = useAuthStore();

const form = ref({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
});

const showPassword = ref(false);
const nameErrors = ref<string[]>([]);
const emailErrors = ref<string[]>([]);
const passwordErrors = ref<string[]>([]);
const confirmPasswordErrors = ref<string[]>([]);

const handleRegister = async () => {
  nameErrors.value = [];
  emailErrors.value = [];
  passwordErrors.value = [];
  confirmPasswordErrors.value = [];

  if (!form.value.name) {
    nameErrors.value.push('Name is required');
    return;
  }
  if (!form.value.email) {
    emailErrors.value.push('Email is required');
    return;
  }
  if (!form.value.password) {
    passwordErrors.value.push('Password is required');
    return;
  }
  if (form.value.password !== form.value.password_confirmation) {
    confirmPasswordErrors.value.push('Passwords do not match');
    return;
  }

  try {
    await authStore.register(form.value);
    router.push({ name: 'tasks' });
  } catch (error: any) {
    if (error.response?.data?.errors) {
      const errors = error.response.data.errors;
      nameErrors.value = errors.name || [];
      emailErrors.value = errors.email || [];
      passwordErrors.value = errors.password || [];
      confirmPasswordErrors.value = errors.password_confirmation || [];
    }
  }
};
</script>
