<template>
    <v-app id="app">
        <v-app-bar>
            <v-app-bar-title>Application</v-app-bar-title>
        </v-app-bar>

        <v-main>
            <router-view></router-view>
        </v-main>
    </v-app>
</template>

<script>
export default {
    name: 'App',
};
</script>
