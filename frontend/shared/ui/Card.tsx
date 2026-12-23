import type { ReactNode } from "react";

export interface UiCardProps {
  title?: string;
  subtitle?: string;
  children: ReactNode;
  className?: string;
}

export function UiCard({ title, subtitle, children, className = "" }: UiCardProps) {
  return (
    <section
      className={`rounded-2xl border border-[#eee8f3] bg-white p-6 shadow-sm ${className}`}
    >
      {title && (
        <header className="mb-4">
          <h2 className="text-lg font-semibold text-[#241b28]">{title}</h2>
          {subtitle && <p className="mt-1 text-sm text-[#7b6e80]">{subtitle}</p>}
        </header>
      )}
      {children}
    </section>
  );
}
