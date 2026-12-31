"use client";

import { useState, type FormEvent } from "react";
import { useRouter } from "next/navigation";
import { BarChart3, Lock, Mail, ShieldCheck } from "lucide-react";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { siteConfig } from "@/config/site";

/**
 * UI-01: Institutional Sign In (UC-01, NFR-05).
 * Two-column split layout with Ocean Navy left summary panel and crisp BM login form.
 */
export default function LoginPage() {
  const router = useRouter();
  const [email, setEmail] = useState("ahmad.razak@umt.edu.my");
  const [password, setPassword] = useState("••••••••••••");
  const [remember, setRemember] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);

    if (!email.trim() || !email.includes("@")) {
      setError("Sila masukkan alamat e-mel rasmi UMT yang sah.");
      return;
    }

    if (!password.trim()) {
      setError("Sila masukkan kata laluan anda.");
      return;
    }

    router.push("/dashboard");
  };

  return (
    <div className="grid min-h-screen w-full lg:grid-cols-2">
      {/* Left Brand Panel */}
      <section className="flex flex-col justify-between bg-primary p-10 text-primary-foreground lg:p-14">
        <div className="flex items-center gap-3">
          <span className="flex size-10 items-center justify-center rounded-lg border border-white/20 bg-white/10">
            <BarChart3 className="size-5 text-white" />
          </span>
          <div>
            <p className="text-sm font-bold tracking-tight">
              {siteConfig.shortName} {siteConfig.version}
            </p>
            <p className="text-xs text-white/75">{siteConfig.institution}</p>
          </div>
        </div>

        <div className="max-w-md space-y-4">
          <h1 className="text-3xl font-bold leading-tight tracking-tight">
            Sistem Jaminan Pengajaran dan Ramalan Bersepadu
          </h1>
          <p className="text-sm leading-relaxed text-white/80">
            Satu portal bersepadu bagi penawaran kursus, kawalan beban
            pengajaran, penjadualan waktu Ahad–Khamis bebas pertembungan,
            penukaran bilik, ramalan permintaan program, serta analitik
            eksekutif AI.
          </p>
        </div>

        <div className="grid grid-cols-3 gap-4 border-t border-white/15 pt-6 text-xs">
          <div>
            <p className="font-semibold text-white tabular">8 Peranan</p>
            <p className="text-white/65">RBAC Bersepadu</p>
          </div>
          <div>
            <p className="font-semibold text-white">Ahad–Khamis</p>
            <p className="text-white/65">Jadual Bebas Konflik</p>
          </div>
          <div>
            <p className="font-semibold text-white">MyNemo</p>
            <p className="text-white/65">Integrasi API (PED)</p>
          </div>
        </div>
      </section>

      {/* Right Sign In Form */}
      <section className="flex items-center justify-center bg-background p-8 lg:p-14">
        <div className="w-full max-w-sm space-y-6">
          <div className="space-y-1.5">
            <h2 className="text-xl font-bold tracking-tight text-foreground">
              Log Masuk Staf
            </h2>
            <p className="text-sm text-muted-foreground">
              Sila log masuk menggunakan e-mel rasmi Universiti Malaysia
              Terengganu.
            </p>
          </div>

          <form onSubmit={handleSubmit} className="space-y-4" noValidate>
            <div className="space-y-1.5">
              <Label htmlFor="login-email" className="text-xs font-medium">
                E-mel Staf
              </Label>
              <div className="relative">
                <Mail className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                <Input
                  id="login-email"
                  type="email"
                  autoComplete="email"
                  value={email}
                  onChange={(event) => setEmail(event.target.value)}
                  className="h-9 pl-9"
                  aria-invalid={error?.includes("e-mel") ? true : undefined}
                />
              </div>
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="login-password" className="text-xs font-medium">
                Kata Laluan
              </Label>
              <div className="relative">
                <Lock className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                <Input
                  id="login-password"
                  type="password"
                  autoComplete="current-password"
                  value={password}
                  onChange={(event) => setPassword(event.target.value)}
                  className="h-9 pl-9"
                  aria-invalid={
                    error?.includes("kata laluan") ? true : undefined
                  }
                />
              </div>
            </div>

            <div className="flex items-center justify-between">
              <label className="flex items-center gap-2 text-xs text-muted-foreground">
                <Checkbox
                  checked={remember}
                  onCheckedChange={(checked) => setRemember(Boolean(checked))}
                />
                <span>Kekalkan sesi saya</span>
              </label>
              <span className="text-xs font-medium text-primary">
                Tetap semula kata laluan
              </span>
            </div>

            {error ? (
              <Alert className="border-status-err-fg/30 bg-status-err-bg py-2.5">
                <AlertDescription className="text-xs text-status-err-fg">
                  {error}
                </AlertDescription>
              </Alert>
            ) : null}

            <Button
              type="submit"
              className="h-9 w-full bg-primary text-sm font-semibold text-primary-foreground hover:bg-primary-hover"
            >
              Log Masuk ke UMT-iTAF
            </Button>
          </form>

          <div className="flex items-center gap-2 rounded-md border border-border bg-primary-tint px-3 py-2 text-xs text-primary">
            <ShieldCheck className="size-4 shrink-0" />
            <span>
              Sesi tamat tempoh secara automatik selepas tempoh tidak aktif
              (NFR-05).
            </span>
          </div>

          <p className="text-center text-[11px] text-muted-foreground">
            Dilindungi oleh {siteConfig.institution} · Pusat Digital (PED)
          </p>
        </div>
      </section>
    </div>
  );
}
