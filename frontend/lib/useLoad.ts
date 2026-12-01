"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { ApiError } from "./api";

/** Muat data async sekali (dan saat deps berubah) dengan status muat/gagal. */
export function useLoad<T>(fn: () => Promise<T>, deps: unknown[] = []) {
  const [data, setData] = useState<T | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const fnRef = useRef(fn);
  fnRef.current = fn;

  const reload = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      setData(await fnRef.current());
    } catch (e) {
      setError(e instanceof ApiError || e instanceof Error ? e.message : "Terjadi kesalahan");
    } finally {
      setLoading(false);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, deps);

  useEffect(() => {
    void reload();
  }, [reload]);

  return { data, error, loading, reload, setData };
}

/** Jalankan aksi tulis lalu tangani pesan sukses/gagal secara seragam. */
export function useAksi() {
  const [pesan, setPesan] = useState<{ jenis: "sukses" | "gagal"; teks: string } | null>(null);
  const [sibuk, setSibuk] = useState(false);

  const jalankan = useCallback(
    async <T,>(fn: () => Promise<T>, sukses?: string): Promise<T | null> => {
      setSibuk(true);
      setPesan(null);
      try {
        const hasil = await fn();
        if (sukses) setPesan({ jenis: "sukses", teks: sukses });
        return hasil;
      } catch (e) {
        setPesan({
          jenis: "gagal",
          teks: e instanceof Error ? e.message : "Terjadi kesalahan",
        });
        return null;
      } finally {
        setSibuk(false);
      }
    },
    []
  );

  return { pesan, setPesan, sibuk, jalankan };
}
