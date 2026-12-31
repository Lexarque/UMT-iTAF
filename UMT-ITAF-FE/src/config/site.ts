export const siteConfig = {
  name: "UMT-iTAF v2.0 — Sistem Jaminan Pengajaran dan Ramalan Bersepadu",
  shortName: "UMT-iTAF",
  version: "v2.0",
  institution: "Universiti Malaysia Terengganu",
  campus: "UMT Kuala Nerus",
  description:
    "Platform bersepadu bagi penawaran kursus, penjadualan waktu, tempahan dan penukaran bilik, beban pengajaran pensyarah, ramalan permintaan program, serta analitik eksekutif AI.",
  defaultSessionLabel: "Sesi 2026/2027 · Semester 1",
  supportEmail: "admin-itaf@umt.edu.my",
  apiUrl: process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1",
  useMockApi: process.env.NEXT_PUBLIC_USE_MOCK_API !== "false",
} as const;
