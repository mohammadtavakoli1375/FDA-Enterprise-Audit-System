import axios, { AxiosResponse, AxiosError } from 'axios';

// Configure axios defaults
axios.defaults.withCredentials = true;
axios.defaults.baseURL = import.meta.env.VITE_API_BASE_URL || '/api';
axios.defaults.timeout = 10000;

// Request interceptor
axios.interceptors.request.use(
  (config) => {
    // Ensure credentials are always included
    config.withCredentials = true;
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Response interceptor for automatic token refresh
axios.interceptors.response.use(
  (response: AxiosResponse) => {
    return response;
  },
  async (error: AxiosError) => {
    const originalRequest = error.config;
    
    // Check if error is 401 and we haven't already tried to refresh
    if (error.response?.status === 401 && !originalRequest._retry) {
      const errorData = error.response.data as any;
      
      // Check if it's a token expiration error
      if (errorData?.error === 'TOKEN_EXPIRED' || errorData?.error === 'AUTH_FAILED') {
        originalRequest._retry = true;
        
        try {
          // Attempt to refresh token
          const refreshResponse = await axios.post('/api/auth/refresh.php', {}, {
            withCredentials: true,
            _retry: true // Prevent infinite loop
          });
          
          if (refreshResponse.status === 200) {
            // Token refreshed successfully, retry original request
            originalRequest._retry = true;
            return axios.request(originalRequest);
          }
        } catch (refreshError) {
          // Refresh failed, redirect to login or handle as needed
          console.warn('Token refresh failed:', refreshError);
          
          // Optionally redirect to login
          if (typeof window !== 'undefined') {
            window.location.href = '/auth/login';
          }
          
          return Promise.reject(refreshError);
        }
      }
    }
    
    return Promise.reject(error);
  }
);

export default axios;

// Helper function for making authenticated requests
export const apiRequest = {
  get: (url: string, config = {}) => axios.get(url, { ...config, withCredentials: true }),
  post: (url: string, data = {}, config = {}) => axios.post(url, data, { ...config, withCredentials: true }),
  put: (url: string, data = {}, config = {}) => axios.put(url, data, { ...config, withCredentials: true }),
  delete: (url: string, config = {}) => axios.delete(url, { ...config, withCredentials: true }),
};