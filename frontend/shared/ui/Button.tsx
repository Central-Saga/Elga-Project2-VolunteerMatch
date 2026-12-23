import type { ButtonHTMLAttributes } from "react";

type ButtonVariant = "primary" | "secondary" | "danger" | "ghost";

export interface UiButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant;
  isLoading?: boolean;
}

const VARIANT_CLASSES: Record<ButtonVariant, string> = {
  primary: "bg-[#241b28] text-white hover:bg-[#382a3e]",
  secondary: "border border-[#e5dce9] bg-white text-[#241b28] hover:bg-[#faf7fc]",
  danger: "bg-red-600 text-white hover:bg-red-700",
  ghost: "bg-transparent text-[#5e5263] hover:bg-[#f4eef8]",
};

export function UiButton({
  variant = "primary",
  isLoading = false,
  disabled,
  className = "",
  children,
  ...props
}: UiButtonProps) {
  return (
    <button
      disabled={disabled || isLoading}
      className={`inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-50 ${VARIANT_CLASSES[variant]} ${className}`}
      {...props}
    >
      {isLoading ? "Memproses..." : children}
    </button>
  );
}
