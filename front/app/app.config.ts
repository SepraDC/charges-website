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
					class: "bg-neutral-400",
				},
			],
		},
	},
});
