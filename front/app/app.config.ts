export default defineAppConfig({
	ui: {
		colors: {
			primary: "gold",
			secondary: "blue",
			neutral: "zinc",
		},
		modal: {
			slots: {
				close:
					"top-2.5 end-2.5 sm:top-4 sm:end-4 size-11 sm:size-8 justify-center",
			},
		},
		badge: {
			compoundVariants: [
				// On their own tint, badges need one shade more than other text
				{
					color: "primary",
					variant: ["soft", "subtle"],
					class: "text-gold-800",
				},
			],
		},
		button: {
			variants: {
				size: {
					// Large enough for a thumb
					lg: { base: "min-h-11 sm:min-h-9" },
				},
			},
			compoundVariants: [
				{
					color: "neutral",
					variant: "solid",
					class: "bg-neutral-500",
				},
				{
					// White on amber is unreadable: keep the amber, darken the text
					color: "primary",
					variant: "solid",
					class:
						"bg-gold-500 text-gold-950 hover:bg-gold-400 active:bg-gold-400 disabled:bg-gold-500 aria-disabled:bg-gold-500",
				},
			],
		},
	},
});
