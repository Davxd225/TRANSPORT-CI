export type AuthUser = {
  role: string;
  company_name?: string | null;
  companyName?: string | null;
  company?: string | null;
  membership_role?: string | null;
  company_role?: string | null;
  role_hint?: string | null;
};

export type AuthSession = {
  token: string | null;
  user: AuthUser | null;
};