import type { ReactNode } from "react";
import { MasterDataProvider } from "@/features/master-data";

export default function MasterDataLayout({
  children,
}: {
  children: ReactNode;
}) {
  return <MasterDataProvider>{children}</MasterDataProvider>;
}
