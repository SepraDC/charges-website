<template>
    <div
        class="flex items-center gap-5 p-5 bg-gray-100 rounded-md"
    >
        <slot name="img">
            <UButton
                class="rounded-lg bg-gray-200 p-2 hover:bg-gray-300 focus:outline-gray-300"
                size="xl"
                @click="
                    $emit('updateState', {
                        id: charge.id,
                        value: !charge.state,
                    })
                "
            >
                <MoneySvg
                    :class="[charge.state ? 'text-green-500' : 'text-red-500']"
                    class="h-12 w-12"
                ></MoneySvg>
            </UButton>
        </slot>
        <div class="flex-1 truncate">
            <p class="mb-2 block font-bold truncate" :title="charge.name">
                {{ charge.name }}
            </p>
            <UBadge
                :label="charge.chargeType?.name"
                color="primary"
                variant="subtle"
            />
        </div>
        <p class="font-extrabold">{{ charge.amount }} €</p>
        <div class="block md:hidden">
            <UDropdownMenu
                :items="[
                    [
                        {
                            label: 'Modifier',
                            icon: 'i-mdi-edit',
                            onSelect: () => $emit('edit'),
                        },
                        {
                            label: 'Supprimer',
                            icon: 'i-mdi-trash',
                            onSelect: () => $emit('delete'),
                        },
                    ],
                ]"
            >
                <UButton icon="i-mdi-menu" variant="ghost" />
            </UDropdownMenu>
        </div>
        <div class="hidden md:flex gap-2">
            <UButton
                color="error"
                variant="outline"
                icon="i-mdi-trash"
                @click="$emit('delete')"
            />
            <UButton
                color="secondary"
                variant="outline"
                icon="i-mdi-edit"
                @click="$emit('edit')"
            />
        </div>
    </div>
</template>
<script setup lang="ts">
import type { Charge } from "../@type/Charge";

defineProps<{
	charge: Charge;
}>();

defineEmits<{
	updateState: [value: { id?: number; value: boolean }];
	edit: [];
	delete: [];
}>();
</script>
