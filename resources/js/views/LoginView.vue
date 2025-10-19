<template>
  <v-container class="fill-height" fluid>
    <v-row align="center" justify="center">
      <v-col cols="12" sm="8" md="4">
        <v-card elevation="8">
          <v-card-title class="text-h5 text-center pa-4">
            Task Scheduler - Login
          </v-card-title>
          <v-card-text>
            <v-form @submit.prevent="handleLogin">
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
                Login
              </v-btn>
            </v-form>
          </v-card-text>
          <v-card-actions class="justify-center">
            <v-btn variant="text" :to="{ name: 'register' }">
              Don't have an account? Register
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
  email: '',
  password: '',
});

const showPassword = ref(false);
const emailErrors = ref<string[]>([]);
const passwordErrors = ref<string[]>([]);

const handleLogin = async () => {
  emailErrors.value = [];
  passwordErrors.value = [];

  if (!form.value.email) {
    emailErrors.value.push('Email is required');
    return;
  }
  if (!form.value.password) {
    passwordErrors.value.push('Password is required');
    return;
  }

  try {
    await authStore.login(form.value);
    router.push({ name: 'tasks' });
  } catch (error: any) {
    if (error.response?.data?.errors) {
      const errors = error.response.data.errors;
      emailErrors.value = errors.email || [];
      passwordErrors.value = errors.password || [];
    }
  }
};
</script>
