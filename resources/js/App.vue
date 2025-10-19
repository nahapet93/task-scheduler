<template>
  <v-app>
    <v-app-bar v-if="authStore.isAuthenticated" color="primary" prominent>
      <v-app-bar-title>Task Scheduler</v-app-bar-title>
      <v-spacer />
      <div class="text-caption mr-4">
        {{ authStore.user?.name }}
        <v-chip v-if="authStore.isAdmin" size="x-small" color="accent" class="ml-2">Admin</v-chip>
      </div>
      <v-btn icon="mdi-logout" @click="handleLogout" />
    </v-app-bar>

    <v-main>
      <router-view />
    </v-main>
  </v-app>
</template>

<script setup lang="ts">
import { onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from './stores/auth';

const router = useRouter();
const authStore = useAuthStore();

onMounted(() => {
  authStore.initializeAuth();
});

const handleLogout = async () => {
  await authStore.logout();
  router.push({ name: 'login' });
};
</script>
