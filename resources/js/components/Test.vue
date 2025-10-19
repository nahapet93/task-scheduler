<template>
    <div>
        <h1>Test page</h1>
        <p>{{ testData }}</p>
    </div>
</template>

<script>
import axios from 'axios';

export default {
    data() {
        return {
            testData: '',
        };
    },
    async created() {
        const response = await axios.get('/api/index');
        this.testData = response.data.data;
    },
};
</script>

<style scoped>

</style>
