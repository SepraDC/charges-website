const FIELD_LABELS: Record<string, string> = {
	name: "nom",
	amount: "montant",
	bank: "banque",
	chargeType: "type",
	dayOfWithdrawal: "jour de prélèvement",
};

interface ApiErrorLike {
	name?: string;
	status?: number;
	data?: { violations?: { propertyPath: string }[] };
}

/**
 * Turn a failed API call into a sentence the user can act on. Raw messages are
 * never shown: they are in English and expose routes and status codes.
 */
export const apiErrorMessage = (error: unknown): string => {
	const { name, status, data } = (error ?? {}) as ApiErrorLike;

	// ofetch throws a FetchError without a status when no response came back
	if (!status && name === "FetchError") {
		return "Impossible de joindre le serveur. Vérifiez votre connexion, puis réessayez.";
	}
	if (status === 401) return "Votre session a expiré. Reconnectez-vous.";
	if (status === 403) return "Vous n'avez pas accès à ces données.";
	if (status === 404) {
		return "Élément introuvable. Il a peut-être déjà été supprimé.";
	}
	if (status === 400 || status === 422) {
		const fields = (data?.violations ?? [])
			.map(({ propertyPath }) => FIELD_LABELS[propertyPath])
			.filter(Boolean);

		return fields.length > 0
			? `Valeur refusée, à corriger : ${[...new Set(fields)].join(", ")}.`
			: "Certaines valeurs ont été refusées. Vérifiez votre saisie.";
	}

	return "Le serveur a rencontré un problème. Réessayez dans un instant.";
};

export const isSessionExpired = (error: unknown): boolean =>
	(error as ApiErrorLike | null)?.status === 401;

/**
 * For useAsyncData handlers: Nuxt wraps what they throw and drops the status,
 * so the message has to be written before. Read it from `error.message`.
 */
export const withReadableError = async <T>(request: Promise<T>): Promise<T> => {
	try {
		return await request;
	} catch (e) {
		throw new Error(apiErrorMessage(e), { cause: e });
	}
};

/** Same as apiErrorMessage, for the login form, where a 401 means wrong credentials. */
export const loginErrorMessage = (error: unknown): string =>
	isSessionExpired(error)
		? "Identifiant ou mot de passe incorrect."
		: apiErrorMessage(error);
