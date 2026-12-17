import { readonly, ref } from "vue";

export type ToastVariant = "success" | "error" | "info";

export interface ToastInput {
  title: string;
  description?: string;
  variant?: ToastVariant;
}

export interface ToastItem extends ToastInput {
  id: number;
}

export interface FlashToastData {
  title?: string;
  description?: string;
  variant?: ToastVariant;
}

export interface FlashData {
  toast?: FlashToastData;
  success?: string;
  error?: string;
  info?: string;
}

const toasts = ref<ToastItem[]>([]);
let counter = 0;

export function removeToast(id: number) {
  toasts.value = toasts.value.filter((item) => item.id !== id);
}

export function toast({
  title,
  description,
  variant = "success",
}: ToastInput) {
  const id = ++counter;
  toasts.value = [...toasts.value, { id, title, description, variant }];

  if (typeof window !== "undefined") {
    window.setTimeout(() => removeToast(id), 4500);
  }
}

export function useToast() {
  return {
    toasts: readonly(toasts),
    toast,
    remove: removeToast,
  };
}

export function toastFromFlash(flash: FlashData | null | undefined) {
  if (!flash || typeof flash !== "object") {
    return;
  }

  if (flash.toast && typeof flash.toast.title === "string") {
    toast({
      title: flash.toast.title,
      description: flash.toast.description,
      variant: flash.toast.variant ?? "success",
    });

    // Toast terstruktur sudah mewakili pesan flash; jangan tampilkan ganda.
    return;
  }

  const variants: ToastVariant[] = ["success", "error", "info"];

  for (const variant of variants) {
    const message = flash[variant];

    if (typeof message === "string" && message.length > 0) {
      toast({ title: message, variant });
    }
  }
}
