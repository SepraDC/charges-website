<template>
    <div
        class="flex items-center gap-3 p-4 rounded-md sm:gap-5 sm:p-5"
        :class="display.card"
    >
        <slot name="img">
            <UButton
                class="rounded-lg bg-gray-200 p-2 hover:bg-gray-300 focus:outline-gray-300"
                size="xl"
                :aria-label="`${charge.name} : débité`"
                :aria-pressed="charge.state"
                :title="
                    charge.state
                        ? 'Marquer comme non débité'
                        : 'Marquer comme débité'
                "
                @click="
                    $emit('updateState', {
                        id: charge.id,
                        value: !charge.state,
                    })
                "
            >
                <MoneySvg
                    :class="display.icon"
                    aria-hidden="true"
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
                class="max-w-full"
            />
        </div>
        <div class="flex flex-col items-end gap-1 whitespace-nowrap">
            <p class="font-extrabold">{{ charge.amount }} €</p>
            <p
                class="flex items-center gap-1 text-xs font-bold"
                :class="display.text"
            >
                <UIcon :name="display.glyph" class="size-4" />
                {{ display.label }}
            </p>
        </div>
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
                <UButton
                    icon="i-mdi-menu"
                    variant="ghost"
                    :aria-label="`Actions pour ${charge.name}`"
                />
            </UDropdownMenu>
        </div>
        <div class="hidden md:flex gap-2">
            <UButton
                color="error"
                variant="outline"
                icon="i-mdi-trash"
                :aria-label="`Supprimer ${charge.name}`"
                @click="$emit('delete')"
            />
            <UButton
                color="secondary"
                variant="outline"
                icon="i-mdi-edit"
                :aria-label="`Modifier ${charge.name}`"
                @click="$emit('edit')"
            />
        </div>
    </div>
</template>
<script setup lang="ts">
import { computed } from "vue";
import type { Charge } from "../@type/Charge";
import { type ChargeStatus, getChargeStatus } from "../utils/chargeStatus";

const props = defineProps<{
	charge: Charge;
}>();

defineEmits<{
	updateState: [value: { id?: number; value: boolean }];
	edit: [];
	delete: [];
}>();

// Paid charges step back, late ones stand out
const DISPLAY: Record<
	ChargeStatus,
	{ label: string; glyph: string; text: string; icon: string; card: string }
> = {
	paid: {
		label: "Débité",
		glyph: "i-mdi-check-circle",
		text: "text-green-800",
		icon: "text-green-700",
		card: "bg-gray-50 text-neutral-600",
	},
	upcoming: {
		label: "À venir",
		glyph: "i-mdi-clock-outline",
		text: "text-neutral-600",
		icon: "text-neutral-500",
		card: "bg-gray-100",
	},
	late: {
		label: "En retard",
		glyph: "i-mdi-alert-circle",
		text: "text-error",
		icon: "text-error",
		card: "bg-red-50 ring ring-error/40",
	},
};

const display = computed(() => DISPLAY[getChargeStatus(props.charge)]);
</script>
