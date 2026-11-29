import { ApiService } from './apiService.js';

export class ShopService {
    static async getShopItems() {
        try {
            const res = await ApiService.get('/shop/items');
            if (Array.isArray(res) && res.length > 0) return res;
            if (res && Array.isArray(res.data) && res.data.length > 0) return res.data;
        } catch (e) {
            console.warn('Usando catálogo fallback de tienda');
        }

        return [
            {
                id: 1,
                name: '⚡ Acelerador de Riego',
                description: 'Reduce el tiempo de espera de cuidados a 30 minutos durante 2 horas. Elimina el enfriamiento activo actual y restaura +10% de salud.',
                price: 5,
                effect_type: 'ACCELERATOR',
                duration: 120
            },
            {
                id: 2,
                name: '🌧️ Riego Automático',
                description: 'Mantiene la salud del árbol al máximo y hace avanzar sus cuidados automáticamente durante 6 horas sin presionar botones.',
                price: 8,
                effect_type: 'AUTO_WATER',
                duration: 360
            },
            {
                id: 3,
                name: '⚡ Semilla Especial',
                description: 'Te permite plantar un árbol especial que sube de nivel con solo 3 cuidados (en lugar de 5) y entrega 7 Monedas Verdes al cosecharlo.',
                price: 15,
                effect_type: 'SEED',
                duration: null
            }
        ];
    }

    static async buyItem(itemId, quantity = 1) {
        return await ApiService.post('/shop/buy', { item_id: itemId, quantity });
    }

    static async getInventory() {
        return await ApiService.get('/inventory');
    }

    static async useItem(itemId, treeId) {
        return await ApiService.post(`/inventory/${itemId}/use`, { tree_id: treeId });
    }
}
