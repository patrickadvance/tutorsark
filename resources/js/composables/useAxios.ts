import axios from '@/lib/axios';
import type { AxiosResponse } from 'axios';

/**
 * Composable for making API calls with consistent error handling
 */
export const useAxios = () => {
    /**
     * Make a GET request
     */
    const get = async <T = any>(url: string): Promise<T> => {
        const response: AxiosResponse<T> = await axios.get(url);
        return response.data;
    };

    /**
     * Make a POST request
     */
    const post = async <T = any>(url: string, data?: any): Promise<T> => {
        const response: AxiosResponse<T> = await axios.post(url, data);
        return response.data;
    };

    /**
     * Make a PUT request
     */
    const put = async <T = any>(url: string, data?: any): Promise<T> => {
        const response: AxiosResponse<T> = await axios.put(url, data);
        return response.data;
    };

    /**
     * Make a PATCH request
     */
    const patch = async <T = any>(url: string, data?: any): Promise<T> => {
        const response: AxiosResponse<T> = await axios.patch(url, data);
        return response.data;
    };

    /**
     * Make a DELETE request
     */
    const del = async <T = any>(url: string): Promise<T> => {
        const response: AxiosResponse<T> = await axios.delete(url);
        return response.data;
    };

    return {
        get,
        post,
        put,
        patch,
        delete: del,
        // Expose the axios instance for advanced usage
        axios,
    };
};
