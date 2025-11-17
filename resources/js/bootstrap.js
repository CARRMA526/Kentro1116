import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

window.axios.interceptors.response.use(
  r => r,
  error => {
    const status = error?.response?.status;
    if (status === 419) {
      window.location = '/login'; 
      return; // corta la cadena
    }
     if (status === 403) {
      window.location = '/dashboard';
      return;
    }
    return Promise.reject(error);
  }
);