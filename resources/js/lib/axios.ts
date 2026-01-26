/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */
import axios from 'axios'
import {getCurrentSchoolId } from '@/utils/schoolUtils'


// Create axios instance with default configuration
const axiosInstance = axios.create({
    // baseURL: `${import.meta.env.VITE_APP_URL}`,
    timeout: 10000,
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

// Request interceptor to add CSRF token and other headers
axiosInstance.interceptors.request.use(
    request => {
        // Add CSRF token from meta tag
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        if (token) {
            request.headers['X-CSRF-TOKEN'] = token;
        }

        // Add authorization token if available (for API routes that require auth)
        const accessToken = localStorage.getItem('access_token');
        if (accessToken) {
            request.headers['Authorization'] = `Bearer ${accessToken}`;
        }

        // Add school ID from Inertia page props
        const schoolId = getCurrentSchoolId();
        if (schoolId) {
            request.headers['X-School'] = schoolId;
        }

        return request;
    },
    error => {
        return Promise.reject(error);
    }
);

// Response interceptor for global error handling
axiosInstance.interceptors.response.use(
    response => {
        return response;
    },
    error => {
        // Handle common HTTP errors globally
        if (error.response) {
            switch (error.response.status) {
                case 401:
                    // Unauthorized - redirect to login or handle auth error
                    console.warn('Unauthorized request:', error.response);
                    break;
                case 403:
                    // Forbidden
                    console.warn('Forbidden request:', error.response);
                    break;
                case 404:
                    // Not found
                    console.warn('Resource not found:', error.response);
                    break;
                case 422:
                    // Validation errors
                    console.warn('Validation errors:', error.response.data);
                    break;
                case 500:
                    // Server error
                    console.error('Server error:', error.response);
                    break;
                default:
                    console.error('HTTP error:', error.response);
            }
        } else if (error.request) {
            // Network error
            console.error('Network error:', error.request);
        } else {
            // Other error
            console.error('Error:', error.message);
        }

        return Promise.reject(error);
    }
);

export default axiosInstance;
