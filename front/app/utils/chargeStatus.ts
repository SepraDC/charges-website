import type { Charge } from "../@type/Charge";

export type ChargeStatus = "paid" | "late" | "upcoming";

/** A charge is late from the day after its due day, and never without one. */
export const getChargeStatus = (
	charge: Pick<Charge, "state" | "dayOfWithdrawal">,
	today = new Date().getDate(),
): ChargeStatus => {
	if (charge.state) return "paid";

	return charge.dayOfWithdrawal && charge.dayOfWithdrawal < today
		? "late"
		: "upcoming";
};
