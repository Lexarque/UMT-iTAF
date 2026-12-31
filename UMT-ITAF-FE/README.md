# UMT-ITAF-FE (v2.0 Frontend)

Modular Next.js (App Router + TypeScript) + shadcn/ui + Tailwind CSS v4 frontend for the remastered **UMT Integrated Teaching Assurance and Forecasting System (UMT-iTAF) v2.0**.

## Tech Stack

- **Framework:** Next.js 16 (App Router, TypeScript)
- **UI Kit:** shadcn/ui (Base UI primitives + Lucide icons)
- **Styling:** Tailwind CSS `4.3.3` (pinned exact version per SPMP/SRS)
- **Typography:** `Inter` only (with `.tabular` / `tabular-nums` for codes, rooms, and hours)
- **Theme:** Deep Ocean Navy (`#0B3B4F`), Academic Teal (`#0D9488`), Cool Slate (`#F4F6FA`), sharp 2–6px radii, crisp border focus (no glowing halo shadows)

## Dual-Language Baseline (NFR-01)

- **Code, folders, routes, types, and API contracts:** English
- **User-facing UI labels, menus, and official terms:** Bahasa Melayu (centralized in `src/config/` and `src/lib/constants.ts`)

## Folder Structure

```text
src/
├── app/
│   ├── (auth)/login/              # UI-01: Institutional Sign In
│   ├── (dashboard)/               # Authenticated AppShell layout
│   │   ├── dashboard/             # UI-02: Executive Dashboard & AI Insights (UC-07)
│   │   ├── course-offerings/      # UI-03: Course Offerings & Approvals (UC-03)
│   │   ├── timetable/             # UI-04: Automated Timetabling & Constraints (UC-04)
│   │   ├── rooms/                 # UI-05: Room Bookings & Swaps (UC-05)
│   │   ├── forecasting/           # UI-06: Programme Demand Forecasting (UC-08)
│   │   ├── admin/                 # UI-07: Admin Settings, Access Matrix & Ref Data (UC-01)
│   │   ├── lecturer/              # UI-08: Lecturer Portal & Appointment Letters (UC-06)
│   │   ├── master-data/           # UC-02: PTJ, Staff, Programmes, Courses, Rooms, MQA
│   │   ├── reports/               # UC-09: Reports & Async Exports
│   │   ├── audit-logs/            # UC-01: Read-Only Audit Logs
│   │   └── integrations/          # UC-09: MyNemo & HR API Clients (PED)
│   ├── globals.css                # Design system tokens
│   ├── layout.tsx                 # Root layout (Inter font, lang="ms")
│   └── page.tsx                   # Redirects to /login
├── components/
│   ├── ui/                        # Atomic shadcn/ui primitives
│   ├── layout/                    # AppShell, Sidebar, Topbar, FloatingSupportButton
│   └── shared/                    # StatusBadge, PageHeader, ModulePlaceholder
├── features/                      # Feature-sliced domain modules (components/hooks/services)
├── config/                        # site.ts, roles.ts (unified RBAC), navigation.ts
├── hooks/                         # Shared React hooks & ActiveRoleProvider
├── lib/                           # api-client.ts, constants.ts, formatters.ts, utils.ts
├── services/                      # API / mock service boundary
└── types/                         # English domain & auth TypeScript interfaces
```

## Getting Started

```bash
cp .env.example .env.local
npm install
npm run dev
```

## Verification Commands

```bash
npm run lint
npx tsc --noEmit
npm run build
```

## Architectural Rules

1. Keep pages in `src/app/` thin — compose components exported from `src/features/<domain>/`.
2. Route all network calls through `src/services/` and `src/lib/api-client.ts` (10s fail-fast timeout, NFR-08).
3. Reuse `src/components/ui/` and `src/components/shared/` instead of raw duplicated HTML elements.
4. Keep user-facing text in Bahasa Melayu and all code/identifiers in English (NFR-01).
5. Use synthetic/anonymized data only for prototype development (NFR-10).
