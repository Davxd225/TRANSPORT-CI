import { create } from 'zustand';
import { persist } from 'zustand/middleware';
import { tokenManager } from '../services/apiClient';
import { isWebAdmin, requireWebAdmin } from '../services/roleUtils';

export const useAuthStore = create(
  persist(
    (set, get) => ({
      user: null,
      isAuthenticated: false,
      isLoading: false,
      error: null,

      login: async (identifier, password) => {
        set({ isLoading: true, error: null });
        try {
          const response = await fetch('/api_mobile/login.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              Accept: 'application/json',
            },
            body: JSON.stringify({
              email: identifier.trim(),
              identifier: identifier.trim(),
              password,
              pin: password,
            }),
          });

          const data = await response.json();

          if (data.success && data.token && data.user) {
            // Vérifier que l'utilisateur a un rôle admin/company pour le dashboard web
            requireWebAdmin(data.user);
            await tokenManager.setToken(data.token);
            tokenManager.setUser(data.user);
            set({ user: data.user, isAuthenticated: true, isLoading: false });
          } else {
            set({
              error: data.message || 'Échec de la connexion',
              isLoading: false,
            });
          }
        } catch (error) {
          set({
            error: error.message || 'Erreur lors de la connexion',
            isLoading: false,
          });
        }
      },

      logout: () => {
        tokenManager.clearSession();
        set({ user: null, isAuthenticated: false, error: null });
      },

      setUser: (user) => {
        if (user) {
          tokenManager.setUser(user);
        }
        set({ user, isAuthenticated: !!user });
      },

      clearError: () => set({ error: null }),

      initFromStorage: () => {
        const user = tokenManager.getUser();
        const token = tokenManager.getToken();
        if (user && token) {
          set({ user, isAuthenticated: true });
        }
      },
    }),
    {
      name: 'transportci-web-auth',
      partialize: (state) => ({ user: state.user, isAuthenticated: state.isAuthenticated }),
    }
  )
);
