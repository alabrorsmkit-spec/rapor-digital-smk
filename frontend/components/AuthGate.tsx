"use client";

import { useRouter } from "next/navigation";
import { useEffect, useState, type ReactNode } from "react";
import { berandaPeran, getSession } from "@/lib/api";
import { Loading } from "./ui";

/**
 * Penjaga rute per area peran: tanpa sesi → /login;
 * sesi tanpa peran yang sesuai → beranda perannya sendiri.
 */
export default function AuthGate({
  peran,
  children,
}: {
  peran: string;
  children: ReactNode;
}) {
  const router = useRouter();
  const [siap, setSiap] = useState(false);

  useEffect(() => {
    const sesi = getSession();
    if (!sesi) {
      router.replace("/login");
      return;
    }
    if (!sesi.roles.includes(peran)) {
      router.replace(berandaPeran(sesi.roles));
      return;
    }
    setSiap(true);
  }, [peran, router]);

  if (!siap) return <Loading teks="Memeriksa sesi…" />;
  return <>{children}</>;
}
