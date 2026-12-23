import Link from "next/link";
import { UiCard } from "@/shared/ui";

export default function NotFoundPage() {
  return (
    <main className="flex min-h-screen items-center justify-center bg-[#faf7fc] p-6">
      <UiCard
        title="404 — Halaman Tidak Ditemukan"
        subtitle="Tautan yang Anda buka tidak tersedia atau sudah dipindahkan."
        className="w-full max-w-md"
      >
        <Link
          href="/"
          className="inline-flex items-center justify-center rounded-xl bg-[#241b28] px-4 py-2 text-sm font-medium text-white hover:bg-[#382a3e]"
        >
          Kembali ke Beranda
        </Link>
      </UiCard>
    </main>
  );
}
