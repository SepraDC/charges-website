<template>
    <ErrorAlert
        v-if="optionsError"
        title="Impossible de charger les banques et les types"
        :description="optionsError.message"
        :retry="refreshOptions"
        :retrying="optionsStatus === 'pending'"
    />
    <UForm
        v-else
        class="flex flex-col gap-3"
        :ref="formComponent"
        :state="chargeState"
        :schema="chargeSchema"
        novalidate
        :validate-on-input-delay="100"
        @error="revalidateOnInput = true"
        @submit="submitCharge"
    >
        <UFormField
            name="name"
            required
            :eager-validation="revalidateOnInput"
        >
            <UInput
                v-model="chargeState.name"
                class="w-full"
                placeholder="Nom"
                type="text"
                size="lg"
            />
        </UFormField>
        <UFormField name="bank" required>
            <USelect
                v-model="chargeState.bank"
                class="w-full"
                size="lg"
                :avatar="bankItemAvatar"
                :items="bankItems"
                placeholder="Banque"
                value-key="id"
            />
        </UFormField>
        <UFormField name="chargeType" required>
            <USelect
                v-model="chargeState.chargeType"
                class="w-full"
                placeholder="Type"
                size="lg"
                :items="chargeTypesItems"
                value-key="id"
            />
        </UFormField>
        <div class="grid grid-cols-2 gap-3">
            <UFormField
                name="dayOfWithdrawal"
                :eager-validation="revalidateOnInput"
            >
                <UInput
                    v-model="chargeState.dayOfWithdrawal"
                    class="w-full"
                    placeholder="Jour de prélèvement"
                    size="lg"
                    type="number"
                    min="1"
                    max="31"
                />
            </UFormField>
            <UFormField
                name="amount"
                :eager-validation="revalidateOnInput"
            >
                <UInput
                    v-model="chargeState.amount"
                    trailing-icon="i-mdi-euro"
                    class="w-full"
                    size="lg"
                    step="0.01"
                    min="0"
                    placeholder="Montant (100€)"
                    type="number"
                />
            </UFormField>
        </div>
        <ErrorAlert
            v-if="error"
            title="Prélèvement non enregistré"
            :description="error"
        />
        <div class="flex w-full items-center justify-center gap-3">
            <UButton
                color="neutral"
                variant="outline"
                size="lg"
                label="Annuler"
                :disabled="pending"
                @click="$emit('cancel')"
            />
            <UButton
                type="submit"
                :loading="pending"
                color="primary"
                size="lg"
                label="Enregistrer"
            />
        </div>
    </UForm>
</template>

<script setup lang="ts">
import type { FormSubmitEvent } from "@nuxt/ui";
import { reactive } from "vue";
import { z } from "zod";
import type { Charge } from "../@type/Charge";
import { getMembers, useApiRoutes } from "../composables/api";
import { withReadableError } from "../utils/apiError";
import ErrorAlert from "./ErrorAlert.vue";

const api = useApiRoutes();

const props = defineProps<{
	initialValue?: Charge;
	pending?: boolean;
	error?: string | null;
}>();

const emit = defineEmits<{
	onSubmit: [value: Partial<Charge>];
	cancel: [];
}>();

const formComponent = ref();

// After a refused submit, clear errors while typing. Clearing them on blur
// would move the submit button under the pointer and lose the click.
const revalidateOnInput = ref(false);

// A cleared number input holds "", which zod reports as a wrong type
const numberErrors = (message: string) => ({
	required_error: message,
	invalid_type_error: message,
});

const chargeSchema = z
	.object({
		name: z
			.string()
			.min(3, "3 caractères minimum")
			.max(255, "255 caractères maximum"),
		// The API refuses 0, so say it before sending
		amount: z
			.number(numberErrors("Indiquez un montant"))
			.positive("Le montant doit être supérieur à 0")
			.refine((value) => Number(value.toFixed(2)) === value, {
				message: "2 décimales maximum",
			}),
		state: z.boolean(),
		bank: z.string({ required_error: "Choisissez une banque" }),
		chargeType: z.string({ required_error: "Choisissez un type" }),
		dayOfWithdrawal: z
			.number(numberErrors("Indiquez un jour"))
			.int("Indiquez un jour entre 1 et 31")
			.min(1, "Indiquez un jour entre 1 et 31")
			.max(31, "Indiquez un jour entre 1 et 31"),
	})
	.required();

const {
	data: selectOptions,
	error: optionsError,
	status: optionsStatus,
	refresh: refreshOptions,
} = await useAsyncData("selectOptions", async () => {
	const [banks, chargeTypes] = await withReadableError(
		Promise.all([
			getMembers(api.banks.getCollection()),
			getMembers(api.chargeTypes.getCollection()),
		]),
	);
	return { banks, chargeTypes };
});

const bankItems = computed(() =>
	selectOptions.value?.banks.map((item) => {
		return {
			label: item.name,
			id: item["@id"],
			avatar: { src: item.image, alt: item.name },
		};
	}),
);

const bankItemAvatar = computed(() => {
	return (
		bankItems.value?.find((item) => item.id === chargeState.bank)?.avatar ||
		null
	);
});

const chargeTypesItems = computed(() =>
	selectOptions.value?.chargeTypes.map((item) => {
		return { label: item.name, id: item["@id"] };
	}),
);

const chargeState = reactive({
	name: props.initialValue?.name || "",
	amount: props.initialValue?.amount,
	state: props.initialValue?.state || false,
	bank:
		props.initialValue?.bank?.["@id"] || selectOptions.value?.banks[0]?.["@id"],
	chargeType:
		props.initialValue?.chargeType?.["@id"] ||
		selectOptions.value?.chargeTypes[0]?.["@id"],
	dayOfWithdrawal: props.initialValue?.dayOfWithdrawal,
});

// The options may only arrive after a retry
watch(selectOptions, (options) => {
	chargeState.bank ??= options?.banks[0]?.["@id"];
	chargeState.chargeType ??= options?.chargeTypes[0]?.["@id"];
});

const submitCharge = async (event: FormSubmitEvent<Charge>) => {
	const isFormCorrect = chargeSchema.safeParse(chargeState).success;
	if (!isFormCorrect) {
		return;
	}

	emit("onSubmit", event.data);
};
</script>

<style scoped></style>
