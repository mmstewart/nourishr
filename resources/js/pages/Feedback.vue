<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref, type HTMLAttributes } from 'vue';

import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldGroup, FieldLabel } from '@/components/ui/field';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';

import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Feedback',
        href: '/feedback',
    },
];

defineProps<{
    class?: HTMLAttributes['class'];
}>();

// Name and email come from the signed-in account on the server, so the form only sends the message.
const MIN_LENGTH = 10;
const MAX_LENGTH = 5000;

const form = useForm({
    message: '',
    phone_number: '',
});

// Touch tracking so we don't show errors before the user interacts
const touchedMessage = ref(false);

const messageError = computed(() => {
    if (!touchedMessage.value) return '';

    const length = form.message.trim().length;

    if (length === 0) return 'Message is required.';
    if (length < MIN_LENGTH) return `Message must be at least ${MIN_LENGTH} characters.`;
    if (form.message.length > MAX_LENGTH) return `Message must be ${MAX_LENGTH} characters or fewer.`;

    return '';
});

function submit() {
    touchedMessage.value = true;

    if (messageError.value) return;

    form.post('/feedback', {
        onSuccess: () => {
            touchedMessage.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <Head title="Feedback" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex-1 md:max-w-2xl">
            <section class="max-w-xl space-y-12">
                <div class="flex flex-1 flex-col gap-4 p-4">
                    <div class="space-y-6">
                        <form @submit.prevent="submit">
                            <input
                                v-model="form.phone_number"
                                type="text"
                                class="hidden"
                                tabindex="-1"
                                autocomplete="off" />
                            <FieldGroup>
                                <div class="flex flex-col items-start text-left">
                                    <span class="sr-only">Feedback</span>
                                    <h3 class="mb-0.5 text-base font-medium">Feedback</h3>
                                    <FieldDescription>
                                        Share your feedback with us to help improve Nourishr. We'll reply to the email
                                        on your account if we have any follow-up questions.
                                    </FieldDescription>
                                </div>
                                <Field>
                                    <FieldLabel for="message">Message</FieldLabel>
                                    <Textarea
                                        v-model="form.message"
                                        @blur="touchedMessage = true"
                                        id="message"
                                        name="message"
                                        :maxlength="MAX_LENGTH"
                                        :class="[
                                            'min-h-40',
                                            { 'border-red-500': messageError || form.errors.message },
                                        ]" />
                                    <div v-if="messageError || form.errors.message" class="text-sm text-red-500">
                                        {{ messageError || form.errors.message }}
                                    </div>
                                </Field>
                                <Field class="flex items-center gap-4">
                                    <Button
                                        :disabled="form.processing || !!messageError"
                                        type="submit"
                                        class="inline-flex w-auto! cursor-pointer items-start self-start bg-green-500 hover:bg-green-400 dark:text-white">
                                        <Spinner v-if="form.processing" class="mr-2" />
                                        Submit
                                    </Button>
                                </Field>
                            </FieldGroup>
                        </form>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
