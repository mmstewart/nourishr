<script setup lang="ts">
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/composables/useInitials';
import type { User } from '@/types';
import { computed } from 'vue';

interface Props {
    user: User;
    showEmail?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    showEmail: false,
});

const { getInitials } = useInitials();

// Fall back to the hosted service if the env var is missing, so we never request "undefined/1"
const avatarBase = import.meta.env.VITE_LARAVEL_AVATARS_URL || 'https://avatars.laravel.cloud';
const avatarSrc = computed(() => `${avatarBase.replace(/\/$/, '')}/${props.user.id}?vibe=stealth`);
</script>

<template>
    <Avatar class="h-8 w-8 overflow-hidden rounded-md">
        <AvatarImage :src="avatarSrc" :alt="`${user.name}'s avatar`" class="aspect-square size-full" />
        <AvatarFallback class="rounded-md text-black dark:text-white">
            {{ getInitials(user.name) }}
        </AvatarFallback>
    </Avatar>

    <div class="grid flex-1 text-left text-sm leading-tight">
        <span class="truncate font-medium">{{ user.name }}</span>
        <span v-if="showEmail" class="truncate text-xs text-muted-foreground">{{ user.email }}</span>
    </div>
</template>
