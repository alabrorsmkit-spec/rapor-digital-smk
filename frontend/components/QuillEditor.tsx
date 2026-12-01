"use client";

import { useEffect, useRef } from "react";
import type Quill from "quill";
import "quill/dist/quill.snow.css";

/**
 * Editor Quill.js untuk Capaian Kompetensi & Catatan Wali Kelas.
 * HTML hasil editor disanitasi ulang di server (SanitasiHtml),
 * jadi toolbar dibatasi pada format yang diizinkan rancangan.
 */
export default function QuillEditor({
  nilaiAwal,
  onChange,
  placeholder,
}: {
  nilaiAwal: string;
  onChange: (html: string) => void;
  placeholder?: string;
}) {
  const wadahRef = useRef<HTMLDivElement>(null);
  const quillRef = useRef<Quill | null>(null);
  const onChangeRef = useRef(onChange);
  onChangeRef.current = onChange;

  useEffect(() => {
    let batal = false;
    (async () => {
      const { default: QuillCtor } = await import("quill");
      if (batal || !wadahRef.current || quillRef.current) return;
      const q = new QuillCtor(wadahRef.current, {
        theme: "snow",
        placeholder,
        modules: {
          toolbar: [
            ["bold", "italic", "underline"],
            [{ list: "ordered" }, { list: "bullet" }],
            ["clean"],
          ],
        },
      });
      quillRef.current = q;
      if (nilaiAwal) q.root.innerHTML = nilaiAwal;
      q.on("text-change", () => onChangeRef.current(q.root.innerHTML));
    })();
    return () => {
      batal = true;
    };
    // nilaiAwal hanya dipakai saat mount (editor tidak dikendalikan penuh)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  return <div ref={wadahRef} className="bg-white" />;
}
