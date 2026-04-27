const USER_KEY = "sams.auth.user";
const TOKEN_KEY = "sams.auth.tokens";

function safeParse(value, fallback) {
  try {
    return value ? JSON.parse(value) : fallback;
  } catch {
    return fallback;
  }
}

export function loadAuthState() {
  return {
    user: safeParse(localStorage.getItem(USER_KEY), null),
    tokens: safeParse(localStorage.getItem(TOKEN_KEY), null),
  };
}

export function persistAuthState(user, tokens) {
  localStorage.setItem(USER_KEY, JSON.stringify(user));
  localStorage.setItem(TOKEN_KEY, JSON.stringify(tokens));
}

export function clearAuthState() {
  localStorage.removeItem(USER_KEY);
  localStorage.removeItem(TOKEN_KEY);
}

export function getAccessToken() {
  const state = loadAuthState();
  return state.tokens?.accessToken ?? null;
}
