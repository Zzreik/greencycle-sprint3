import { ApiService } from './apiService.js';

export class TreeService {
    static async getTrees() {
        return await ApiService.get('/trees');
    }

    static async plantTree(seedTypeId = 1, name = 'Mi Árbol') {
        return await ApiService.post('/trees', { seed_type_id: seedTypeId, name });
    }

    static async careTree(treeId) {
        return await ApiService.post(`/trees/${treeId}/care`);
    }

    static async harvestTree(treeId) {
        return await ApiService.post(`/trees/${treeId}/harvest`);
    }
}
