"use client";

import {
  createContext,
  useContext,
  useSyncExternalStore,
  type ReactNode,
} from "react";
import { createPortal } from "react-dom";

const RightRailContext = createContext<HTMLDivElement | null>(null);

export function RightRailProvider({
  container,
  children,
}: {
  container: HTMLDivElement | null;
  children: ReactNode;
}) {
  return (
    <RightRailContext.Provider value={container}>
      {children}
    </RightRailContext.Provider>
  );
}

const emptySubscribe = () => () => {};

/**
 * Renders a full-height right-side rail flush against the topbar, right edge,
 * and bottom edge of the application shell (matching the enterprise wireframe).
 */
export function RightRailPortal({ children }: { children: ReactNode }) {
  const container = useContext(RightRailContext);
  const isClient = useSyncExternalStore(
    emptySubscribe,
    () => true,
    () => false
  );

  if (!isClient || !container) {
    return null;
  }

  return createPortal(children, container);
}
