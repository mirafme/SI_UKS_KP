import { createFileRoute } from "@tanstack/react-router";
import { useState, type FormEvent } from "react";
import { Eye, EyeOff } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import loginIllustration from "@/assets/uks-login.jpg";

export const Route = createFileRoute("/")({
  component: Index,
  head: () => ({ meta: [
    { title: "Masuk | SI UKS" },
    { name: "description", content: "Masuk ke SI UKS, Sistem Informasi Unit Kesehatan Sekolah." },
    { property: "og:title", content: "Masuk | SI UKS" },
    { property: "og:description", content: "Sistem Informasi Unit Kesehatan Sekolah." },
    { property: "og:type", content: "website" },
    { name: "twitter:card", content: "summary_large_image" },
  ] }),
});

function Index() {
  const [visible, setVisible] = useState(false);
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [errors, setErrors] = useState<{ username?: string | undefined; password?: string | undefined }>({});
  const [pending, setPending] = useState(false);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const next = {
      username: username.trim() ? undefined : "Nama pengguna wajib diisi.",
      password: password ? undefined : "Kata sandi wajib diisi.",
    };
    setErrors(next);
    if (next.username || next.password) return;
    setPending(true);
    await new Promise((resolve) => setTimeout(resolve, 600));
    setErrors({ password: "Nama pengguna atau kata sandi salah." });
    setPending(false);
  }

  return (
    <main className="grid min-h-svh md:grid-cols-2">
      <aside className="flex flex-col items-center justify-between bg-primary px-8 py-10 text-center text-primary-foreground md:px-12 md:py-14" aria-label="Sistem Informasi UKS">
        <div className="flex flex-1 flex-col items-center justify-center">
          <h1 className="text-2xl font-bold md:text-3xl">Sistem Informasi UKS</h1>
          <p className="mt-3 max-w-sm text-sm leading-6 text-sage">Pencatatan, pencarian, dan penelusuran riwayat layanan siswa.</p>
          <img src={loginIllustration} alt="Kotak pertolongan pertama, obat, dan plester UKS" width={1024} height={1024} className="mt-10 aspect-square w-48 rounded-lg object-cover sm:w-56 md:w-64" />
        </div>
        <footer className="mt-10 space-y-1">
          <p className="text-sm font-semibold">SI UKS v1.0 - Nama Sekolah</p>
          <p className="text-xs text-sage">Server lokal: terhubung</p>
        </footer>
      </aside>

      <section className="flex flex-col items-center justify-center bg-card px-6 py-12 sm:px-12" aria-labelledby="login-heading">
        <div className="w-full max-w-sm">
          <h2 id="login-heading" className="text-2xl font-bold text-foreground">Selamat datang kembali</h2>
          <p className="mt-2 text-sm leading-6 text-muted-foreground">Masuk ke akun SI UKS Anda.</p>
          <form className="mt-8 space-y-5" onSubmit={submit} noValidate>
            <div className="grid gap-2">
              <label htmlFor="username" className="text-sm font-semibold">Username</label>
              <Input id="username" autoComplete="username" placeholder="Masukkan username" value={username} onChange={(e) => { setUsername(e.target.value); setErrors({}); }} aria-invalid={!!errors.username} aria-describedby={errors.username ? "username-error" : undefined} className="h-12 rounded-[10px] bg-card px-3.5 font-mono shadow-none aria-invalid:border-destructive" />
              {errors.username && <p id="username-error" role="alert" className="text-xs leading-5 text-destructive">{errors.username}</p>}
            </div>
            <div className="grid gap-2">
              <label htmlFor="password" className="text-sm font-semibold">Kata sandi</label>
              <div className="relative">
                <Input id="password" type={visible ? "text" : "password"} autoComplete="current-password" placeholder="Masukkan kata sandi" value={password} onChange={(e) => { setPassword(e.target.value); setErrors({}); }} aria-invalid={!!errors.password} aria-describedby={errors.password ? "password-error" : undefined} className="h-12 rounded-[10px] bg-card px-3.5 pr-12 shadow-none aria-invalid:border-destructive" />
                <Button type="button" variant="ghost" size="icon" className="absolute right-1 top-1 size-10 rounded-[10px] text-muted-foreground" onClick={() => setVisible(!visible)} aria-label={visible ? "Sembunyikan kata sandi" : "Lihat kata sandi"} title={visible ? "Sembunyikan kata sandi" : "Lihat kata sandi"} aria-pressed={visible}>{visible ? <EyeOff /> : <Eye />}</Button>
              </div>
              {errors.password && <p id="password-error" role="alert" className="text-xs leading-5 text-destructive">{errors.password}</p>}
              <p className="text-xs leading-5 text-muted-foreground">Lupa kata sandi? Hubungi Kepala UKS.</p>
            </div>
            <Button type="submit" variant="login" className="h-12 w-full text-sm font-semibold" disabled={pending}>{pending ? "Memproses..." : "Masuk"}</Button>
          </form>
        </div>
      </section>
    </main>
  );
}
