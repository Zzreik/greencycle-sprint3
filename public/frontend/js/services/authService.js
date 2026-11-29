import { ApiService } from './apiService.js';
import { CONFIG } from '../config.js';

export class AuthService {
    static async login(email, password) {
        const response = await ApiService.post('/login', { email, password });
        if (response.token) {
            localStorage.setItem(CONFIG.TOKEN_KEY, response.token);
            const userObj = response.user || response.data || response;
            if (userObj) {
                localStorage.setItem(CONFIG.USER_KEY, JSON.stringify(userObj));
            }
        }
        return response;
    }

    static async register(name, email, password) {
        const response = await ApiService.post('/register', { name, email, password });
        if (response.token) {
            localStorage.setItem(CONFIG.TOKEN_KEY, response.token);
            const userObj = response.user || response.data || response;
            if (userObj) {
                localStorage.setItem(CONFIG.USER_KEY, JSON.stringify(userObj));
            }
        }
        return response;
    }

    static async logout() {
        try {
            await ApiService.post('/logout');
        } catch (e) {
            console.warn('Error durante logout:', e);
        } finally {
            localStorage.removeItem(CONFIG.TOKEN_KEY);
            localStorage.removeItem(CONFIG.USER_KEY);
        }
    }

    static isAuthenticated() {
        return !!localStorage.getItem(CONFIG.TOKEN_KEY);
    }

    static getUser() {
        const userStr = localStorage.getItem(CONFIG.USER_KEY);
        try {
            return userStr ? JSON.parse(userStr) : null;
        } catch (e) {
            return null;
        }
    }
}
