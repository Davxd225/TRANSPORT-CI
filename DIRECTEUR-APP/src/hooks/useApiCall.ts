import { useState, useCallback } from 'react';
import { ApiError } from '../services/apiClient';

type UseApiCallOptions<Result> = {
  onSuccess?: (result: Result) => void;
  onError?: (message: string) => void;
};

type ApiCallState<Result> = {
  data: Result | null;
  isLoading: boolean;
  error: string | null;
};

export function useApiCall<Args extends unknown[], Result>(
  apiFunction: (...args: Args) => Promise<Result>,
  options: UseApiCallOptions<Result> = {},
) {
  const [state, setState] = useState<ApiCallState<Result>>({
    data: null,
    isLoading: false,
    error: null,
  });

  const execute = useCallback(
    async (...args: Args) => {
      setState({ data: null, isLoading: true, error: null });

      try {
        const result = await apiFunction(...args);
        setState({ data: result, isLoading: false, error: null });
        options.onSuccess?.(result);
      } catch (error) {
        const errorMessage = error instanceof ApiError ? error.message : 'Une erreur est survenue';
        setState({ data: null, isLoading: false, error: errorMessage });
        options.onError?.(errorMessage);
      }
    },
    [apiFunction, options]
  );

  const reset = useCallback(() => {
    setState({ data: null, isLoading: false, error: null });
  }, []);

  return { ...state, execute, reset };
}
