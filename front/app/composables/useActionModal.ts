import { ref, shallowRef } from "vue";
import { apiErrorMessage, isSessionExpired } from "../utils/apiError";

/**
 * State of a page whose modals each send one request: which one is open, on
 * what item, and what happened to the request.
 */
export const useActionModal = <Name extends string, Item>() => {
	const toast = useToast();

	const active = ref<Name | null>(null);
	const item = shallowRef<Item>();
	const pending = ref(false);
	const error = ref<string | null>(null);

	// The modals have no trigger of their own, so focus is given back by hand
	let opener: HTMLElement | null = null;

	const findOpener = () => {
		const focused = document.activeElement;
		// A menu item is gone once its menu closes: remember the menu's button
		const menuButtonId = focused
			?.closest("[role=menu]")
			?.getAttribute("aria-labelledby");
		const element = menuButtonId
			? document.getElementById(menuButtonId)
			: focused;

		return element instanceof HTMLElement ? element : null;
	};

	const open = (name: Name, target?: Item) => {
		opener = findOpener();
		error.value = null;
		item.value = target;
		active.value = name;
	};

	// Stay open while a request is running, or its failure would go unseen
	const close = () => {
		if (!pending.value) active.value = null;
	};

	const restoreFocus = () => {
		if (opener?.isConnected) opener.focus();
		opener = null;
	};

	/**
	 * Close on success, keep the modal and its input on failure. Resolves to
	 * whether the request went through.
	 */
	const submit = async (request: () => Promise<unknown>): Promise<boolean> => {
		if (pending.value) return false;

		pending.value = true;
		error.value = null;
		try {
			await request();
			active.value = null;
			return true;
		} catch (e) {
			console.error(e);
			error.value = apiErrorMessage(e);
			// The API client already left for the login page, modal included
			if (isSessionExpired(e)) {
				toast.add({
					color: "error",
					icon: "i-mdi-alert-circle-outline",
					title: "Action non enregistrée",
					description: error.value,
				});
			}
			return false;
		} finally {
			pending.value = false;
		}
	};

	return { active, item, pending, error, open, close, submit, restoreFocus };
};
