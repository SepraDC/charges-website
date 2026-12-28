<template>
    <div role="alert">
        <UAlert
            color="error"
            variant="subtle"
            icon="i-mdi-alert-circle-outline"
            :title="title"
            :description="description"
            :actions="actions"
        />
    </div>
</template>

<script setup lang="ts">
import { computed } from "vue";

const props = defineProps<{
	title: string;
	description: string;
	/** Adds a "Réessayer" button. */
	retry?: () => unknown;
	retrying?: boolean;
}>();

const actions = computed(() =>
	props.retry
		? [
				{
					label: "Réessayer",
					color: "error" as const,
					size: "lg" as const,
					loading: props.retrying,
					onClick: () => {
						props.retry?.();
					},
				},
			]
		: undefined,
);
</script>
