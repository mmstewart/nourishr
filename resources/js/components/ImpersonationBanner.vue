<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const impersonating = computed(() => page.props.impersonating);
const userName = computed(() => page.props.auth.user?.name);

function stop() {
    router.post('/impersonate/stop');
}
</script>

<template>
    <div v-if="impersonating" class="flex items-center justify-center gap-2 bg-amber-500 px-4 py-2 text-sm text-white">
        <span>You're viewing as {{ userName }}.</span>
        <button type="button" class="cursor-pointer font-medium underline" @click="stop">Stop impersonating</button>
    </div>
</template>
