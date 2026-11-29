import { AuthService } from './services/authService.js';
import { TreeService } from './services/treeService.js';
import { ShopService } from './services/shopService.js';

class App {
    constructor() {
        this.currentUser = null;
        this.trees = [];
        this.shopItems = [];
        this.inventory = [];
        this.timerInterval = null;
    }

    init() {
        this.bindEvents();

        if (AuthService.isAuthenticated()) {
            this.currentUser = AuthService.getUser();
            this.showDashboard();
        } else {
            this.showAuth();
        }
    }

    bindEvents() {
        const tabLogin = document.getElementById('tabLogin');
        const tabRegister = document.getElementById('tabRegister');
        if (tabLogin) tabLogin.addEventListener('click', () => this.switchTab('login'));
        if (tabRegister) tabRegister.addEventListener('click', () => this.switchTab('register'));

        const formLogin = document.getElementById('formLogin');
        const formRegister = document.getElementById('formRegister');
        const btnLogout = document.getElementById('btnLogout');
        const btnOpenPlantModal = document.getElementById('btnOpenPlantModal');

        if (formLogin) formLogin.addEventListener('submit', (e) => this.handleLogin(e));
        if (formRegister) formRegister.addEventListener('submit', (e) => this.handleRegister(e));
        if (btnLogout) btnLogout.addEventListener('click', () => this.handleLogout());
        if (btnOpenPlantModal) btnOpenPlantModal.addEventListener('click', () => this.openPlantModal());

        const btnCancelPlant = document.getElementById('btnCancelPlant');
        const btnConfirmPlant = document.getElementById('btnConfirmPlant');
        if (btnCancelPlant) btnCancelPlant.addEventListener('click', () => this.closePlantModal());
        if (btnConfirmPlant) btnConfirmPlant.addEventListener('click', () => this.handleConfirmPlant());
    }

    switchTab(tab) {
        const formLogin = document.getElementById('formLogin');
        const formRegister = document.getElementById('formRegister');
        const tabLogin = document.getElementById('tabLogin');
        const tabRegister = document.getElementById('tabRegister');

        if (tab === 'login') {
            formLogin.classList.remove('hidden');
            formRegister.classList.add('hidden');
            tabLogin.classList.add('active');
            tabRegister.classList.remove('active');
        } else {
            formLogin.classList.add('hidden');
            formRegister.classList.remove('hidden');
            tabLogin.classList.remove('active');
            tabRegister.classList.add('active');
        }
    }

    showAuth() {
        document.getElementById('authSection').classList.remove('hidden');
        document.getElementById('dashboardSection').classList.add('hidden');
        document.getElementById('userInfo').style.display = 'none';
        if (this.timerInterval) clearInterval(this.timerInterval);
    }

    async showDashboard() {
        document.getElementById('authSection').classList.add('hidden');
        document.getElementById('dashboardSection').classList.remove('hidden');
        document.getElementById('userInfo').style.display = 'flex';

        if (!this.currentUser) {
            this.currentUser = AuthService.getUser();
        }

        if (this.currentUser) {
            const displayName = this.currentUser.name || (this.currentUser.data && this.currentUser.data.name) || 'Jugador';
            document.getElementById('userNameDisplay').textContent = `👤 ${displayName}`;
            document.getElementById('userCoinsDisplay').textContent = this.currentUser.coins ?? 0;
        }

        await this.loadNursery();
        await this.loadShopAndInventory();

        if (this.timerInterval) clearInterval(this.timerInterval);
        this.timerInterval = setInterval(() => this.updateTimers(), 1000);
    }

    showToast(message, type = 'info') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;

        container.appendChild(toast);

        setTimeout(() => {
            if (toast && toast.parentElement) {
                toast.parentElement.removeChild(toast);
            }
        }, 3200);
    }

    async handleLogin(e) {
        e.preventDefault();
        const email = document.getElementById('loginEmail').value;
        const password = document.getElementById('loginPassword').value;

        try {
            const data = await AuthService.login(email, password);
            this.currentUser = data.user || data.data || AuthService.getUser();
            const userName = this.currentUser ? this.currentUser.name : 'Jugador';
            this.showToast(`¡Bienvenido de nuevo, ${userName}! 🌱`, 'success');
            this.showDashboard();
        } catch (error) {
            this.showAlert(error.message, 'danger');
        }
    }

    async handleRegister(e) {
        e.preventDefault();
        const name = document.getElementById('regName').value;
        const email = document.getElementById('regEmail').value;
        const password = document.getElementById('regPassword').value;

        try {
            const data = await AuthService.register(name, email, password);
            this.currentUser = data.user || data.data || AuthService.getUser();
            const userName = this.currentUser ? this.currentUser.name : name;
            this.showToast(`¡Cuenta creada con éxito! Hola, ${userName} 🎉`, 'success');
            this.showDashboard();
        } catch (error) {
            this.showAlert(error.message, 'danger');
        }
    }

    async handleLogout() {
        await AuthService.logout();
        this.currentUser = null;
        this.showToast('Sesión cerrada correctamente.', 'info');
        this.showAuth();
    }

    async loadNursery() {
        try {
            const response = await TreeService.getTrees();
            this.trees = Array.isArray(response) ? response : (response.data || []);
            this.renderTrees();
        } catch (error) {
            console.error('Error cargando árboles:', error);
        }
    }

    renderTrees() {
        const grid = document.getElementById('treesGrid');
        grid.innerHTML = '';

        if (!Array.isArray(this.trees) || this.trees.length === 0) {
            grid.innerHTML = '<p class="empty-state">No tienes ningún árbol en tu vivero. ¡Haz clic en "+ Plantar Nuevo Árbol" para empezar!</p>';
            return;
        }

        this.trees.forEach(tree => {
            const card = document.createElement('div');
            
            const isSpecial = tree.seed_type_id == 2;
            card.className = `tree-card ${isSpecial ? 'special-tree' : ''}`;

            const isMature = tree.status === 'MATURE';
            const isDead = tree.status === 'DEAD';
            const isHarvested = tree.status === 'HARVESTED';

            const maxCaresPerLevel = isSpecial ? 3 : 5;

            let displayName = tree.name;
            if (!displayName || displayName === 'Árbol NaN') {
                displayName = `Árbol #${tree.id}`;
            }

            card.innerHTML = `
                <div>
                    ${isSpecial ? '<div class="special-badge-tag">⚡ Semilla Especial (3 cuidados/nivel)</div>' : ''}
                    <div class="tree-header">
                        <h3>${displayName}</h3>
                        <span class="status-badge status-${(tree.status || '').toLowerCase()}">${tree.status}</span>
                    </div>
                    <p style="font-size:0.88rem;"><strong>Nivel:</strong> ${tree.level} / 10</p>
                    <p style="font-size:0.88rem;"><strong>Progreso de Cuidados:</strong> ${tree.progress ?? 0} / ${maxCaresPerLevel}</p>
                    <p style="font-size:0.88rem;"><strong>Salud:</strong> ${tree.health}%</p>
                    
                    <div class="health-bar-container">
                        <div class="health-bar-fill" style="width: ${tree.health}%"></div>
                    </div>

                    <div class="timer-box" id="timerBox-${tree.id}">
                        <div class="timer-line">
                            <span>⌛ Próximo deterioro (-20%):</span>
                            <strong id="decayTimer-${tree.id}">24h 00m 00s</strong>
                        </div>
                        <div class="timer-line" id="careTimerContainer-${tree.id}">
                            <span>💧 Enfriamiento de cuidado:</span>
                            <strong id="careTimer-${tree.id}">Disponible</strong>
                        </div>
                    </div>
                </div>

                <div class="tree-actions">
                    ${!isDead && !isHarvested && !isMature ? `
                        <button class="btn btn-primary btn-care" id="btnCare-${tree.id}" data-id="${tree.id}">
                            💧 Cuidar Árbol
                        </button>
                    ` : ''}
                    ${isMature ? `<button class="btn btn-accent btn-harvest" data-id="${tree.id}">🌾 Cosechar (+10 Monedas)</button>` : ''}
                </div>
            `;

            grid.appendChild(card);
        });

        grid.querySelectorAll('.btn-care').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleCareTree(e.currentTarget.dataset.id));
        });

        grid.querySelectorAll('.btn-harvest').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleHarvestTree(e.currentTarget.dataset.id));
        });

        this.updateTimers();
    }

    updateTimers() {
        const now = new Date();

        this.trees.forEach(tree => {
            if (tree.status === 'DEAD' || tree.status === 'HARVESTED') return;

            // 1. Temporizador de Cuidado (60 min)
            const careBtn = document.getElementById(`btnCare-${tree.id}`);
            const careTimerEl = document.getElementById(`careTimer-${tree.id}`);

            if (tree.next_care_at && new Date(tree.next_care_at) > now) {
                const diffMs = new Date(tree.next_care_at) - now;
                const min = Math.floor(diffMs / 60000);
                const sec = Math.floor((diffMs % 60000) / 1000);

                if (careBtn) {
                    careBtn.disabled = true;
                    careBtn.className = 'btn btn-warning btn-care';
                    careBtn.textContent = `⏳ Enfriamiento (${min}m ${sec}s)`;
                }
                if (careTimerEl) {
                    careTimerEl.textContent = `${min}m ${sec}s`;
                    careTimerEl.style.color = '#ef6c00';
                }
            } else {
                if (careBtn) {
                    careBtn.disabled = false;
                    careBtn.className = 'btn btn-primary btn-care';
                    careBtn.textContent = '💧 Cuidar Árbol';
                }
                if (careTimerEl) {
                    careTimerEl.textContent = '¡Listo!';
                    careTimerEl.style.color = '#2e7d32';
                }
            }

            // 2. Temporizador de Deterioro (24h desde el último cuidado o creación)
            const decayTimerEl = document.getElementById(`decayTimer-${tree.id}`);
            const timerBox = document.getElementById(`timerBox-${tree.id}`);

            let lastEventTime = tree.last_cared_at ? new Date(tree.last_cared_at) : 
                               (tree.last_decay_at ? new Date(tree.last_decay_at) : new Date(tree.created_at));

            let nextDecayTime = new Date(lastEventTime.getTime() + (24 * 60 * 60 * 1000));
            let decayDiffMs = nextDecayTime - now;

            if (decayDiffMs > 0) {
                const hours = Math.floor(decayDiffMs / (3600 * 1000));
                const min = Math.floor((decayDiffMs % (3600 * 1000)) / (60 * 1000));
                const sec = Math.floor((decayDiffMs % (60 * 1000)) / 1000);

                if (decayTimerEl) {
                    decayTimerEl.textContent = `${hours}h ${min}m ${sec}s`;
                }

                if (hours < 4 && timerBox) {
                    timerBox.classList.add('warning-decay');
                } else if (timerBox) {
                    timerBox.classList.remove('warning-decay');
                }
            } else if (decayTimerEl) {
                decayTimerEl.textContent = '⚠️ ¡Deterioro!';
            }
        });
    }

    openPlantModal() {
        const modal = document.getElementById('plantModal');
        const inputName = document.getElementById('customTreeName');
        const selectSeed = document.getElementById('seedTypeSelect');
        const stockInfo = document.getElementById('specialSeedStockInfo');

        inputName.value = `Árbol ${this.trees.length + 1}`;

        const specialSeedInv = this.inventory.find(inv => inv.item_id == 3 || (inv.item && inv.item.effect_type === 'SEED'));
        const hasSpecialSeed = specialSeedInv && specialSeedInv.quantity > 0;

        const optionSpecial = document.getElementById('optionSpecialSeed');
        if (optionSpecial) {
            if (hasSpecialSeed) {
                optionSpecial.disabled = false;
                optionSpecial.textContent = `⚡ Semilla Especial (¡Stock disponible: ${specialSeedInv.quantity}!)`;
                if (stockInfo) stockInfo.textContent = `Tienes ${specialSeedInv.quantity} Semilla(s) Especial(es) lista(s) para usar.`;
            } else {
                optionSpecial.disabled = true;
                optionSpecial.textContent = `⚡ Semilla Especial (Sin stock: Comprar en tienda por 15 Monedas)`;
                if (stockInfo) stockInfo.textContent = 'No tienes Semillas Especiales en tu inventario. Puedes adquirirlas en la tienda.';
                selectSeed.value = "1";
            }
        }

        modal.classList.remove('hidden');
    }

    closePlantModal() {
        document.getElementById('plantModal').classList.add('hidden');
    }

    async handleConfirmPlant() {
        const nameInput = document.getElementById('customTreeName').value.trim();
        const seedTypeId = document.getElementById('seedTypeSelect').value;

        const finalName = nameInput || `Árbol ${this.trees.length + 1}`;

        try {
            await TreeService.plantTree(parseInt(seedTypeId), finalName);
            this.showToast(`¡${finalName} fue plantado con éxito! 🌱`, 'success');
            this.closePlantModal();
            await this.loadNursery();
            await this.loadShopAndInventory();
        } catch (error) {
            this.showToast(error.message, 'danger');
        }
    }

    async handleCareTree(treeId) {
        try {
            const result = await TreeService.careTree(treeId);
            this.showToast(result.message || '¡Cuidado aplicado! Salud restaurada y temporizador de 24h reiniciado 💧', 'success');
            await this.loadNursery();
        } catch (error) {
            this.showToast(error.message, 'warning');
        }
    }

    async handleHarvestTree(treeId) {
        try {
            const result = await TreeService.harvestTree(treeId);
            if (result && result.user_coins !== undefined) {
                this.currentUser.coins = result.user_coins;
                document.getElementById('userCoinsDisplay').textContent = result.user_coins;
            }
            this.showToast('¡Árbol cosechado exitosamente! Monedas agregadas a tu saldo 🌾🪙', 'success');
            await this.loadNursery();
        } catch (error) {
            this.showToast(error.message, 'danger');
        }
    }

    async loadShopAndInventory() {
        try {
            const shopRes = await ShopService.getShopItems();
            this.shopItems = Array.isArray(shopRes) ? shopRes : (shopRes.data || []);

            const invRes = await ShopService.getInventory();
            this.inventory = Array.isArray(invRes) ? invRes : (invRes.data || []);

            this.renderShop();
            this.renderInventory();
        } catch (error) {
            console.error('Error cargando tienda/inventario:', error);
        }
    }

    renderShop() {
        const grid = document.getElementById('shopItemsGrid');
        grid.innerHTML = '';

        if (!Array.isArray(this.shopItems) || this.shopItems.length === 0) {
            grid.innerHTML = '<p class="empty-state">No hay ítems en la tienda en este momento.</p>';
            return;
        }

        const userCoins = this.currentUser ? (this.currentUser.coins ?? 0) : 0;

        this.shopItems.forEach(item => {
            const div = document.createElement('div');
            div.className = 'item-card';

            const canAfford = userCoins >= item.price;

            div.innerHTML = `
                <div class="item-card-header">
                    <strong>${item.name}</strong>
                    <span class="item-price-badge">🪙 ${item.price} Monedas</span>
                </div>
                <p class="item-desc">${item.description}</p>
                
                <button class="btn ${canAfford ? 'btn-success' : 'btn-secondary'} btn-buy" 
                        data-id="${item.id}" 
                        ${!canAfford ? 'disabled' : ''}>
                    ${canAfford ? 'Comprar Ítem' : `Monedas Insuficientes (Tienes ${userCoins})`}
                </button>
            `;
            grid.appendChild(div);
        });

        grid.querySelectorAll('.btn-buy').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleBuyItem(e.currentTarget.dataset.id));
        });
    }

    renderInventory() {
        const grid = document.getElementById('inventoryItemsGrid');
        grid.innerHTML = '';

        const activeInventory = this.inventory.filter(inv => inv.quantity > 0);

        if (activeInventory.length === 0) {
            grid.innerHTML = '<p class="empty-state">Tu inventario está vacío. Adquiere ítems en la tienda de arriba.</p>';
            return;
        }

        const activeTrees = this.trees.filter(t => t.status === 'ACTIVE');

        activeInventory.forEach(inv => {
            const div = document.createElement('div');
            div.className = 'item-card';

            const itemName = inv.item ? inv.item.name : `Ítem #${inv.item_id}`;

            let treeOptions = activeTrees.map(t => `<option value="${t.id}">${t.name || 'Árbol #' + t.id}</option>`).join('');

            div.innerHTML = `
                <div class="item-card-header">
                    <strong>${itemName}</strong>
                    <span class="status-badge status-active">Cantidad: ${inv.quantity}</span>
                </div>
                ${activeTrees.length > 0 ? `
                    <div style="display:flex; gap:0.5rem; margin-top:0.5rem;">
                        <select class="form-control" id="selectTreeForItem-${inv.item_id}" style="font-size:0.85rem; padding:0.4rem;">
                            ${treeOptions}
                        </select>
                        <button class="btn btn-primary btn-use-item" data-itemid="${inv.item_id}">
                            🧪 Usar
                        </button>
                    </div>
                ` : '<small style="color:#777; margin-top:0.3rem;">No tienes árboles activos para usar este ítem.</small>'}
            `;
            grid.appendChild(div);
        });

        grid.querySelectorAll('.btn-use-item').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const itemId = e.currentTarget.dataset.itemid;
                const selectEl = document.getElementById(`selectTreeForItem-${itemId}`);
                const treeId = selectEl ? selectEl.value : null;
                if (treeId) {
                    this.handleUseItem(itemId, treeId);
                }
            });
        });
    }

    async handleBuyItem(itemId) {
        try {
            const result = await ShopService.buyItem(itemId, 1);
            if (result && result.user_coins !== undefined) {
                this.currentUser.coins = result.user_coins;
                document.getElementById('userCoinsDisplay').textContent = result.user_coins;
            }
            this.showToast('¡Compra realizada con éxito! El ítem ya está en tu inventario 🛒', 'success');
            await this.loadShopAndInventory();
        } catch (error) {
            this.showToast(error.message, 'danger');
        }
    }

    async handleUseItem(itemId, treeId) {
        try {
            const result = await ShopService.useItem(itemId, treeId);
            this.showToast(result.message || '¡Ítem utilizado sobre el árbol con éxito! ⚡', 'success');
            await this.loadNursery();
            await this.loadShopAndInventory();
        } catch (error) {
            this.showToast(error.message, 'danger');
        }
    }

    showAlert(message, type = 'danger') {
        const alert = document.getElementById('authAlert');
        if (!alert) return;
        alert.className = `alert alert-${type}`;
        alert.textContent = message;
        alert.classList.remove('hidden');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const app = new App();
    app.init();
});
