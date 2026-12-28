<template>
    <UModal
        :open="open"
        :title="title"
        :description="description"
        @update:open="$emit('cancel')"
        @after:leave="$emit('closed')"
    >
        <template #body>
            <div class="flex flex-col gap-4">
                <ErrorAlert
                    v-if="error"
                    :title="errorTitle"
                    :description="error"
                />
                <div class="flex items-center justify-center gap-3">
                    <UButton
                        size="lg"
                        color="neutral"
                        variant="outline"
                        label="Annuler"
                        :disabled="pending"
                        @click="$emit('cancel')"
                    />
                    <UButton
                        size="lg"
                        color="error"
                        :label="confirmLabel"
                        :loading="pending"
                        @click="$emit('confirm')"
                    />
                </div>
            </div>
        </template>
    </UModal>
</template>

<script setup lang="ts">
import ErrorAlert from "./ErrorAlert.vue";

defineProps<{
	open: boolean;
	title: string;
	description?: string;
	confirmLabel: string;
	errorTitle: string;
	pending?: boolean;
	error?: string | null;
}>();

defineEmits<{
	confirm: [];
	cancel: [];
	closed: [];
}>();
</script>
