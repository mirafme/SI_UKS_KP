import { createFileRoute, Link } from "@tanstack/react-router";
import { HeartPulse } from "lucide-react";

export const Route = createFileRoute("/dashboard")({
  component: Dashboard,
  head: () => ({ meta: [
    { title: "Dashboard | SI UKS" },
    { name: "description", content: "Dashboard SI UKS, Sistem Informasi Unit Kesehatan Sekolah." },
    { property: "og:title", content: "Dashboard | SI UKS" },
    { property: "og:description", content: "Sistem Informasi Unit Kesehatan Sekolah." },
    { property: "og:type", content: "website" },
    { name: "twitter:card", content: "summary_large_image" },
  ] }),
});

function Dashboard() {
  return (
    <main className="flex min-h-svh items-center justify-center bg-background px-4">
      <div className="w-full max-w-md rounded-lg border border-border/70 bg-card p-8 text-center shadow-soft">
        <HeartPulse className="mx-auto size-10 text-primary" strokeWidth={1.8} aria-hidden="true" />
        <h1 className="mt-4 text-2xl font-bold text-foreground">Dashboard</h1>
        <p className="mt-2 text-sm leading-6 text-muted-foreground">Halaman dashboard sedang disiapkan.</p>
        <Link to="/" className="mt-6 inline-flex h-11 items-center justify-center rounded-[10px] bg-primary px-5 text-sm font-semibold text-primary-foreground transition-colors hover:bg-primary-hover">
          Kembali ke halaman masuk
        </Link>
      </div>
    </main>
  );
}
