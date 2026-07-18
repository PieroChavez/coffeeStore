export type AuthUser = {
  id: number;
  name: string;
  username: string | null;
  email: string | null;
  phone: string | null;
  is_active: boolean;
  last_login_at: string | null;
  roles: string[];
  permissions: string[];
};

export type LoginPayload = {
  login: string;
  password: string;
  device_name: string;
};

export type LoginResponse = {
  success: boolean;
  message: string;
  data: {
    token: string;
    token_type: string;
    user: AuthUser;
  };
};

export type MeResponse = {
  success: boolean;
  message: string;
  data: {
    user: AuthUser;
  };
};

export type ApiMessageResponse = {
  success: boolean;
  message: string;
};