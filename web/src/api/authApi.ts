import api from "./http";

import type {
  ApiMessageResponse,
  LoginPayload,
  LoginResponse,
  MeResponse,
} from "../auth/authTypes";

export async function loginRequest(
  payload: LoginPayload,
): Promise<LoginResponse> {
  const response = await api.post<LoginResponse>(
    "/auth/login",
    payload,
  );

  return response.data;
}

export async function meRequest(): Promise<MeResponse> {
  const response = await api.get<MeResponse>("/auth/me");

  return response.data;
}

export async function logoutRequest(): Promise<ApiMessageResponse> {
  const response = await api.post<ApiMessageResponse>(
    "/auth/logout",
  );

  return response.data;
}

export async function logoutAllRequest(): Promise<ApiMessageResponse> {
  const response = await api.post<ApiMessageResponse>(
    "/auth/logout-all",
  );

  return response.data;
}