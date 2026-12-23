"use client";

import { useEffect } from "react";
import Link from "next/link";
import { UiButton, UiCard } from "@/shared/ui";

export default function AppError({
  error,
  reset,
}: {
  error: Error & { digest?: string };
  reset: () => void;
}) {
  useEffect(() => {
    console.error(error);
  }, [error]);

  return (
    <main className="flex min-h-screen items-center justify-center bg-[#faf7fc] p-6">
      <UiCard
        title="Terjadi gangguan pada halaman"
        subtitle="Maaf, sistem mengalami kendala saat memuat halaman ini."
        className="w-full max-w-md"
      >
        <div className="flex flex-wrap gap-3">
          <UiButton type="button" onClick={reset}>
            Coba Lagi
          </UiButton>
          <Link
            href="/"
            className="inline-flex items-center justify-center rounded-xl border border-[#e5dce9] bg-white px-4 py-2 text-sm font-medium text-[#241b28] hover:bg-[#faf7fc]"
          >
            Kembali ke Beranda
          </Link>
        </div>
      </UiCard>
    </main>
  );
}
