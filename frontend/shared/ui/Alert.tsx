export interface UiAlertProps {
  tone?: "info" | "success" | "error";
  message: string;
}

const TONE_CLASSES = {
  info: "border-blue-200 bg-blue-50 text-blue-800",
  success: "border-emerald-200 bg-emerald-50 text-emerald-800",
  error: "border-red-200 bg-red-50 text-red-800",
};

export function UiAlert({ tone = "info", message }: UiAlertProps) {
  return (
    <div role="alert" className={`rounded-xl border px-4 py-3 text-sm ${TONE_CLASSES[tone]}`}>
      {message}
    </div>
  );
}
