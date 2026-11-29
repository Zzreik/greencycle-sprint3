import { CONFIG } from '../config.js';

/**
 * Servicio Central de Peticiones HTTP (API Client)
 * Encapsula la lógica de Fetch API y manejo de Tokens Sanctum.
 */
export class ApiService {
    /**
     * Obtiene los encabezados por defecto con token si existe.
     * @returns {HeadersInit}
     */
    static getHeaders() {
        const token = localStorage.getItem(CONFIG.TOKEN_KEY);
        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        };

        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }

        return headers;
    }

    /**
     * Petición genérica HTTP wrapper.
     * @param {string} endpoint 
     * @param {RequestInit} options 
     */
    static async request(endpoint, options = {}) {
        const url = `${CONFIG.API_BASE_URL}${endpoint}`;
        
        const config = {
            ...options,
            headers: {
                ...this.getHeaders(),
                ...options.headers,
            },
        };

        try {
            const response = await fetch(url, config);
            const data = await response.json();

            if (!response.ok) {
                const errorMsg = data.message || data.error || 'Error en la petición';
                throw new Error(errorMsg);
            }

            return data;
        } catch (error) {
            console.error(`[API Error ${endpoint}]:`, error.message);
            throw error;
        }
    }

    static get(endpoint) {
        return this.request(endpoint, { method: 'GET' });
    }

    static post(endpoint, body = {}) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(body),
        });
    }
}
