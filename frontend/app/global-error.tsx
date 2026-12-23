"use client";

export default function GlobalError({
  reset,
}: {
  error: Error & { digest?: string };
  reset: () => void;
}) {
  return (
    <html lang="id">
      <body className="flex min-h-screen items-center justify-center bg-[#faf7fc] p-6 font-sans">
        <div className="w-full max-w-md rounded-2xl border border-[#eee8f3] bg-white p-6 shadow-sm">
          <h1 className="text-lg font-semibold text-[#241b28]">Kesalahan Sistem</h1>
          <p className="mt-2 text-sm text-[#7b6e80]">
            Aplikasi mengalami gangguan tak terduga. Silakan muat ulang halaman.
          </p>
          <button
            type="button"
            onClick={reset}
            className="mt-4 rounded-xl bg-[#241b28] px-4 py-2 text-sm font-medium text-white hover:bg-[#382a3e]"
          >
            Muat Ulang
          </button>
        </div>
      </body>
    </html>
  );
}
