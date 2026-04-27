import { createContext, useContext, useMemo, useState } from "react";
import { getDemoAuth, login as loginWithApi } from "../services/authService";
import {
  clearAuthState,
  loadAuthState,
  persistAuthState,
} from "../services/tokenStore";

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [{ user, tokens }, setAuthState] = useState(() => loadAuthState());

  const setSession = (nextUser, nextTokens) => {
    persistAuthState(nextUser, nextTokens);
    setAuthState({ user: nextUser, tokens: nextTokens });
  };

  const login = async (email, password) => {
    const result = await loginWithApi(email, password);
    setSession(result.user, {
      accessToken: result.accessToken,
      refreshToken: result.refreshToken,
      expiresIn: result.expiresIn,
    });

    return result.user;
  };

  const loginAsDemoRole = (role) => {
    const result = getDemoAuth(role);
    setSession(result.user, result.tokens);
  };

  const logout = () => {
    clearAuthState();
    setAuthState({ user: null, tokens: null });
  };

  const hasAnyRole = (allowedRoles = []) => {
    if (!user?.roles?.length) {
      return false;
    }

    return allowedRoles.some((role) => user.roles.includes(role));
  };

  const value = useMemo(
    () => ({
      user,
      tokens,
      isAuthenticated: Boolean(user && tokens?.accessToken),
      login,
      loginAsDemoRole,
      logout,
      hasAnyRole,
    }),
    [user, tokens]
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error("useAuth must be used within an AuthProvider");
  }

  return context;
}
