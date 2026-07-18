import axios from "axios";

type ApiErrorPayload = {
  message?: string;
  errors?: Record<string, string[]>;
};

export function apiErrorMessage(
  error: unknown,
  fallback = "No se pudo completar la operación.",
): string {
  if (axios.isAxiosError<ApiErrorPayload>(error)) {
    const validationErrors = error.response?.data?.errors;

    if (validationErrors) {
      const first = Object.values(validationErrors)
        .flat()
        .find(Boolean);

      if (first) {
        return first;
      }
    }

    return error.response?.data?.message ?? fallback;
  }

  return fallback;
}
