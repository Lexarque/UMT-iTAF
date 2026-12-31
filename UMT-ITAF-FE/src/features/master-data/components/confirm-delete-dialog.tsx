"use client";

import { useState } from "react";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";

interface ConfirmDeleteDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  recordLabel: string;
  onConfirm: () => void | Promise<void>;
}

export function ConfirmDeleteDialog({
  open,
  onOpenChange,
  recordLabel,
  onConfirm,
}: ConfirmDeleteDialogProps) {
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const handleConfirm = async () => {
    setSubmitting(true);
    setError(null);
    try {
      await onConfirm();
      onOpenChange(false);
    } catch (err) {
      setError(err instanceof Error ? err.message : "Gagal memadam rekod.");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="rounded-lg border border-border sm:max-w-md">
        <DialogHeader>
          <DialogTitle className="text-base font-semibold text-foreground">
            Sahkan Padam Rekod
          </DialogTitle>
          <DialogDescription className="text-sm text-muted-foreground">
            Rekod <span className="font-semibold text-foreground">{recordLabel}</span>{" "}
            akan dipadam secara lembut (soft delete). Kod yang sama masih boleh
            didaftarkan semula kemudian tanpa ralat kekunci unik (FR-MD-01).
          </DialogDescription>
        </DialogHeader>
        {error ? (
          <Alert className="border-status-err-fg/30 bg-status-err-bg py-2">
            <AlertDescription className="text-xs text-status-err-fg">
              {error}
            </AlertDescription>
          </Alert>
        ) : null}
        <DialogFooter className="gap-2">
          <Button
            type="button"
            variant="outline"
            size="sm"
            disabled={submitting}
            onClick={() => onOpenChange(false)}
          >
            Batal
          </Button>
          <Button
            type="button"
            size="sm"
            disabled={submitting}
            className="bg-destructive text-white hover:bg-destructive/90"
            onClick={() => void handleConfirm()}
          >
            {submitting ? "Memadam..." : "Padam Rekod"}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
