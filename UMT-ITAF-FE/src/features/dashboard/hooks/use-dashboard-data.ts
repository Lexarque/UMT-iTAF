"use client";

import { useCallback, useEffect, useState } from "react";
import { ApiError } from "@/lib/api-client";
import {
  fetchDashboardSnapshot,
  generateExecutiveInsight,
} from "../services/dashboard-api";
import type { AiGenerationMeta, DashboardSnapshot } from "../types";

const BUTTON_COOLDOWN_SECONDS = 15;

export function useDashboardData() {
  const [selectedSessionId, setSelectedSessionId] = useState<number | null>(
    null
  );
  const [selectedUnitId, setSelectedUnitId] = useState<number | null>(null);
  const [snapshot, setSnapshot] = useState<DashboardSnapshot | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const [isGenerating, setIsGenerating] = useState(false);
  const [aiError, setAiError] = useState<string | null>(null);
  const [lastMeta, setLastMeta] = useState<AiGenerationMeta | null>(null);
  const [lastWasCached, setLastWasCached] = useState(false);
  const [cooldownSec, setCooldownSec] = useState(0);
  const [simulateFallback, setSimulateFallback] = useState(false);

  const [reloadTick, setReloadTick] = useState(0);

  useEffect(() => {
    let active = true;

    fetchDashboardSnapshot({
      sessionId: selectedSessionId,
      unitId: selectedUnitId,
      roleScope: "DEAN",
    })
      .then((data) => {
        if (!active) {
          return;
        }
        setSnapshot(data);
        if (selectedSessionId === null) {
          setSelectedSessionId(data.session.id);
        }
        setError(null);
        setLastMeta(null);
        setLastWasCached(false);
        setAiError(null);
      })
      .catch((err) => {
        if (!active) {
          return;
        }
        setError(
          err instanceof ApiError
            ? err.message
            : "Gagal memuatkan data papan pemuka daripada pelayan API."
        );
      })
      .finally(() => {
        if (active) {
          setIsLoading(false);
        }
      });

    return () => {
      active = false;
    };
  }, [selectedSessionId, selectedUnitId, reloadTick]);

  const handleSetSessionId = useCallback((id: number | null) => {
    setIsLoading(true);
    setSelectedSessionId(id);
  }, []);

  const handleSetUnitId = useCallback((id: number | null) => {
    setIsLoading(true);
    setSelectedUnitId(id);
  }, []);

  const reload = useCallback(() => {
    setIsLoading(true);
    setReloadTick((prev) => prev + 1);
  }, []);

  useEffect(() => {
    if (cooldownSec <= 0) {
      return;
    }
    const timer = window.setInterval(() => {
      setCooldownSec((prev) => (prev <= 1 ? 0 : prev - 1));
    }, 1000);
    return () => window.clearInterval(timer);
  }, [cooldownSec]);

  const handleGenerateInsight = useCallback(async () => {
    if (isGenerating || cooldownSec > 0 || !snapshot) {
      return;
    }
    setIsGenerating(true);
    setAiError(null);
    setSimulateFallback(false);

    try {
      const result = await generateExecutiveInsight({
        sessionId: snapshot.session.id,
        unitId: selectedUnitId,
        roleScope: "DEAN",
      });
      setSnapshot((prev) =>
        prev
          ? {
              ...prev,
              insight: result.insight,
              aiQuota: result.aiQuota,
            }
          : prev
      );
      setLastMeta(result.meta);
      setLastWasCached(result.wasCached);
      setCooldownSec(BUTTON_COOLDOWN_SECONDS);
    } catch (err) {
      setAiError(
        err instanceof ApiError
          ? err.message
          : "Gagal menjana rumusan AI. Sila cuba sebentar lagi."
      );
    } finally {
      setIsGenerating(false);
    }
  }, [cooldownSec, isGenerating, selectedUnitId, snapshot]);

  return {
    snapshot,
    selectedSessionId,
    selectedUnitId,
    setSelectedSessionId: handleSetSessionId,
    setSelectedUnitId: handleSetUnitId,
    isLoading,
    error,
    reload,
    isGenerating,
    aiError,
    lastMeta,
    lastWasCached,
    cooldownSec,
    simulateFallback,
    toggleSimulateFallback: () => setSimulateFallback((prev) => !prev),
    handleGenerateInsight,
  };
}
