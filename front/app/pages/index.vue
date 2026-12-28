<template>
    <section
        class="container mx-auto grid grid-cols-1 gap-5 p-6 lg:grid-cols-2"
    >
        <div
            class="col-span-full flex justify-between text-xl font-bold text-neutral-500"
        >
            <h1>
                Bonjour, <br />
                <span class="capitalize text-primary">{{
                    authUser &&
                    authUser?.userIdentifier || "Utilisateur"
                }}</span>
            </h1>
            <div>
                <UButton
                    icon="i-mdi-logout"
                    variant="ghost"
                    color="primary"
                    label="Deconnexion"
                    @click="signOut"
                />
            </div>
        </div>
        <ErrorAlert
            v-if="error"
            class="col-span-full"
            title="Impossible de charger vos prélèvements"
            :description="error.message"
            :retry="refresh"
            :retrying="status === 'pending'"
        />
        <template v-else>
            <div
                class="col-span-1 flex flex-col h-fit rounded-lg bg-blue-600 p-5 text-white"
            >
                <span>Restant ce mois-ci</span>
                <span class="text-2xl font-extrabold">{{ sumCurrent || 0 }}€</span>
                <span class="self-end">Total</span>
                <span class="self-end text-xl font-extrabold">{{ sum || 0 }}€</span>
            </div>
            <div v-if="data?.userBanks && data.userBanks.length > 0" class="col-span-1 flex gap-5">
                <div class="flex-1">
                    <h1 class="text-xl font-bold text-neutral-500">Banques</h1>
                    <div class="w-full overflow-auto py-5">
                        <div
                            class="flex w-fit gap-5"
                            role="group"
                            aria-label="Filtrer par banque"
                        >
                            <UButton
                                v-for="bank in data?.userBanks"
                                :key="bank.id"
                                size="xl"
                                variant="ghost"
                                class="w-15 p-0 rounded-xl"
                                :class="[
                                    selectedBank === bank.id
                                        ? 'border-2 border-offset-2 border-primary'
                                        : '',
                                ]"
                                :title="bank.name"
                                :aria-label="bank.name"
                                :aria-pressed="selectedBank === bank.id"
                                @click="updateQuery(bank.id)"
                            >
                                <img
                                    class="h-full w-full rounded-lg object-cover"
                                    :src="bank.image"
                                    :alt="bank.abbreviation"
                                />
                            </UButton>
                            <UButton
                                icon="i-mdi-view-grid"
                                size="xl"
                                color="neutral"
                                class="p-0 rounded-xl w-15"
                                block
                                :class="[
                                    !selectedBank
                                        ? 'border-2 border-offset-2 border-primary'
                                        : 'border-2 border-offset-2 border-neutral-500 dark:border-neutral-400',
                                ]"
                                title="Tous"
                                aria-label="Toutes les banques"
                                :aria-pressed="!selectedBank"
                                @click="updateQuery()"
                            ></UButton>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-span-full h-auto flex flex-col gap-5">
                <div class="flex justify-between">
                    <div class="flex gap-3 justify-center">
                        <h1 class="text-xl font-bold text-neutral-500">
                            Prélevements
                        </h1>
                        <UFieldGroup role="group" aria-label="Affichage">
                            <UButton
                                icon="i-lucide-layout-list"
                                title="Liste"
                                aria-label="Afficher la liste"
                                :aria-pressed="displayList"
                                @click="displayList = true"
                                class="lg:rounded-full lg:px-5"
                                :color="displayList ? 'primary' : 'neutral'"
                            >
                            </UButton>
                            <UButton
                                icon="i-lucide-chart-pie"
                                title="Graphique"
                                aria-label="Afficher le graphique"
                                :aria-pressed="!displayList"
                                @click="displayList = false"
                                class="lg:rounded-full lg:px-5"
                                :color="displayList ? 'neutral' : 'primary'"
                            >
                            </UButton>
                        </UFieldGroup>
                    </div>
                    <div class="flex gap-2">
                        <UButton
                            title="Réinitialiser le mois"
                            aria-label="Réinitialiser le mois"
                            icon="i-mdi-calendar-refresh"
                            color="neutral"
                            @click="openModal('reset')"
                        />
                        <UButton
                            title="Ajouter"
                            aria-label="Ajouter un prélèvement"
                            icon="i-mdi-plus"
                            @click="openModal('create')"
                        />
                    </div>
                </div>
                <template v-if="displayList">
                    <template v-for="group in groupedCharges" :key="group.dayOfWithdrawal">
                        <USeparator>
                           <UBadge :color="isPassedDate(group.dayOfWithdrawal) ? 'neutral' : 'primary' " variant="soft" :label="formatDayLabel(group.dayOfWithdrawal)" />
                        </USeparator>
                        <LazyChargeCard
                            v-for="charge in group.charges"
                            :key="charge['@id']"
                            :charge="charge"
                            @update-state="(charge) => updateChargeState({ id: String(charge.id), value: charge.value })"
                            @edit="openModal('edit', charge)"
                            @delete="openModal('delete', charge)"
                        />
                    </template>
                </template>
                <template v-else>
                    <LazyChargeCategoryChart :charges="data?.charges || []" />
                </template>
            </div>
        </template>

        <UModal
            :open="modal === 'create' || modal === 'edit'"
            :title="
                selectedCharge
                    ? `Mise à jour : ${selectedCharge.name}`
                    : 'Ajouter un prélèvement'
            "
            :ui="{ wrapper: 'min-w-0 pe-10 sm:pe-8', title: 'wrap-anywhere line-clamp-2' }"
            @update:open="closeModal"
            @after:leave="restoreFocus"
        >
            <template #body>
                <ChargeForm
                    :initial-value="selectedCharge"
                    :pending="pending"
                    :error="modalError"
                    @on-submit="saveCharge"
                    @cancel="closeModal"
                />
            </template>
        </UModal>
        <ConfirmModal
            :open="modal === 'delete'"
            title="Confirmer la suppression ?"
            confirm-label="Confirmer"
            error-title="Prélèvement non supprimé"
            :pending="pending"
            :error="modalError"
            @confirm="deleteCharge"
            @cancel="closeModal"
            @closed="restoreFocus"
        />
        <ConfirmModal
            :open="modal === 'reset'"
            title="Commencer un nouveau mois ?"
            description="Tous vos prélèvements, toutes banques confondues, seront marqués comme non débités. Vous ne pourrez pas revenir en arrière."
            confirm-label="Réinitialiser"
            error-title="Mois non réinitialisé"
            :pending="pending"
            :error="modalError"
            @confirm="resetCharges"
            @cancel="closeModal"
            @closed="restoreFocus"
        />
    </section>
</template>
<script lang="ts" setup>
import { computed, ref } from "vue";
import type { Bank } from "../@type/Bank";
import type { Charge } from "../@type/Charge";
import ChargeForm from "../components/ChargeForm.vue";
import ConfirmModal from "../components/ConfirmModal.vue";
import ErrorAlert from "../components/ErrorAlert.vue";
import {
	type CollectionFacade,
	getMembers,
	useApiRoutes,
} from "../composables/api";
import { useActionModal } from "../composables/useActionModal";
import { useChargeGrouping } from "../composables/useChargeGrouping";
import { apiErrorMessage, withReadableError } from "../utils/apiError";

definePageMeta({
	middleware: ["auth"],
});

useSeoMeta({
	title: "Prélèvements – suivi personnel de charges mensuelles",
	description:
		"Suivi personnel de prélèvements et charges mensuelles. Service indépendant, sans lien avec une banque : aucune donnée bancaire, montants saisis à la main.",
	robots: "index, follow, max-snippet:-1",
});

const { authUser, signOut, ensureSession } = useAuth();
const api = useApiRoutes();
const displayList = ref(true);
const toast = useToast();
const { groupChargesByDay, formatDayLabel, isPassedDate } = useChargeGrouping();

const query = ref();
const { data, error, status, refresh } = await useAsyncData(
	"userDatas",
	async () => {
		// Still missing when the API was down as the page opened
		if (!authUser.value) await ensureSession();

		const [userBanks, charges] = await withReadableError(
			Promise.all([
				getMembers<Bank>(api.banks.getUserBanks()),
				getMembers<Charge>(api.charges.getCollection(query.value)),
			]),
		);
		return { userBanks, charges };
	},
);

const sum = computed(() => {
	return data.value?.charges
		?.reduce(
			(partialSum: number, item: Charge) => partialSum + Number(item.amount),
			0,
		)
		.toFixed(2);
});

const sumCurrent = computed(() => {
	return data.value?.charges
		?.reduce(
			(partialSum: number, item: Charge) =>
				partialSum + (!item.state ? Number(item.amount) : 0),
			0,
		)
		.toFixed(2);
});

const selectedBank = ref<number | null>();

const groupedCharges = computed(() => {
	return groupChargesByDay(data.value?.charges || []);
});

const updateQuery = async (id?: number) => {
	if (!id) {
		selectedBank.value = null;
		query.value = {};
	} else {
		selectedBank.value = id;
		query.value = { "bank.id": id };
	}
	await refresh();
};

const {
	active: modal,
	item: selectedCharge,
	pending,
	error: modalError,
	open: openModal,
	close: closeModal,
	submit: submitModal,
	restoreFocus,
} = useActionModal<"create" | "edit" | "delete" | "reset", Charge>();

const saveCharge = async (charge: Partial<Charge>) => {
	const payload = { ...charge, amount: charge.amount?.toString() };
	const id = selectedCharge.value?.id;
	const saved = await submitModal(() =>
		id ? api.charges.update(String(id), payload) : api.charges.create(payload),
	);
	if (saved) await refresh();
};

const deleteCharge = async () => {
	const id = String(selectedCharge.value?.id);
	if (await submitModal(() => api.charges.delete(id))) await refresh();
};

const resetCharges = async () => {
	if (await submitModal(() => api.charges.reset())) await refresh();
};

const updateChargeState = async (charge: { id: string; value: boolean }) => {
	try {
		await api.charges.update(charge.id, { state: charge.value });
	} catch (e) {
		console.error(e);
		toast.add({
			color: "error",
			icon: "i-mdi-alert-circle-outline",
			title: "Pointage non enregistré",
			description: apiErrorMessage(e),
		});
		return;
	}
	await refresh();
};
</script>
