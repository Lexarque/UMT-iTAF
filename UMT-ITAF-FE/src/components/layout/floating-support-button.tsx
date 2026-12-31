"use client";

import { useState, type FormEvent } from "react";
import { LifeBuoy, Send } from "lucide-react";
import { Alert, AlertDescription } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { siteConfig } from "@/config/site";
import { useActiveRole } from "@/hooks/use-active-role";

const MAX_REPORTS_PER_WINDOW = 3;

/**
 * Floating bottom-right Support button (FR-SUP-01).
 * Replaces the removed standalone Help / WhatsApp widget page.
 * Sends a rate-limited issue report email to the System Admin via backend queue.
 */
export function FloatingSupportButton() {
  const { user } = useActiveRole();
  const [open, setOpen] = useState(false);
  const [subject, setSubject] = useState("");
  const [message, setMessage] = useState("");
  const [sentCount, setSentCount] = useState(0);
  const [error, setError] = useState<string | null>(null);
  const [submitted, setSubmitted] = useState(false);

  const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);
    setSubmitted(false);

    if (sentCount >= MAX_REPORTS_PER_WINDOW) {
      setError(
        "Had penghantaran laporan telah dicapai. Sila tunggu sebentar sebelum menghantar laporan baharu."
      );
      return;
    }

    if (!subject.trim() || !message.trim()) {
      setError("Sila isi subjek dan penerangan isu sebelum menghantar.");
      return;
    }

    setSentCount((count) => count + 1);
    setSubmitted(true);
    setSubject("");
    setMessage("");
  };

  return (
    <Dialog
      open={open}
      onOpenChange={(nextOpen) => {
        setOpen(nextOpen);
        if (!nextOpen) {
          setError(null);
          setSubmitted(false);
        }
      }}
    >
      <DialogTrigger
        render={
          <Button
            size="sm"
            className="fixed right-5 bottom-5 z-40 h-9 rounded-lg bg-primary px-3.5 text-xs font-semibold text-primary-foreground hover:bg-primary-hover"
          />
        }
      >
        <LifeBuoy className="size-3.5" />
        <span>Sokongan</span>
      </DialogTrigger>

      <DialogContent className="rounded-lg border border-border sm:max-w-md">
        <DialogHeader>
          <DialogTitle className="text-base font-semibold text-primary">
            Lapor Isu Sistem (Sokongan)
          </DialogTitle>
          <DialogDescription className="text-xs text-muted-foreground">
            Laporan akan dimasukkan ke baris gilir e-mel Pentadbir Sistem (
            {siteConfig.supportEmail}).
          </DialogDescription>
        </DialogHeader>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="space-y-1.5">
            <Label htmlFor="support-reporter" className="text-xs font-medium">
              Pengirim
            </Label>
            <Input
              id="support-reporter"
              value={`${user.name} (${user.email})`}
              disabled
              className="text-xs"
            />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="support-subject" className="text-xs font-medium">
              Subjek Isu
            </Label>
            <Input
              id="support-subject"
              placeholder="Contoh: Ralat semasa menghantar penawaran kursus"
              value={subject}
              onChange={(event) => setSubject(event.target.value)}
            />
          </div>

          <div className="space-y-1.5">
            <Label htmlFor="support-message" className="text-xs font-medium">
              Penerangan Isu
            </Label>
            <Textarea
              id="support-message"
              placeholder="Nyatakan halaman, tindakan yang dilakukan, dan ralat yang dipaparkan..."
              rows={4}
              value={message}
              onChange={(event) => setMessage(event.target.value)}
            />
          </div>

          {error ? (
            <Alert className="border-status-err-fg/30 bg-status-err-bg py-2.5 text-status-err-fg">
              <AlertDescription className="text-xs text-status-err-fg">
                {error}
              </AlertDescription>
            </Alert>
          ) : null}

          {submitted ? (
            <Alert className="border-status-ok-fg/30 bg-status-ok-bg py-2.5 text-status-ok-fg">
              <AlertDescription className="text-xs text-status-ok-fg">
                Laporan isu telah berjaya dimasukkan ke baris gilir (simulasi
                prototaip {sentCount}/{MAX_REPORTS_PER_WINDOW}).
              </AlertDescription>
            </Alert>
          ) : null}

          <DialogFooter className="gap-2">
            <Button
              type="button"
              variant="outline"
              size="sm"
              onClick={() => setOpen(false)}
            >
              Tutup
            </Button>
            <Button
              type="submit"
              size="sm"
              className="bg-primary text-primary-foreground hover:bg-primary-hover"
            >
              <Send className="size-3.5" />
              <span>Hantar Laporan</span>
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  );
}
