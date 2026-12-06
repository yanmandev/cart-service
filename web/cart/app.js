// Страница корзины: состав и условия хранятся в браузере, весь расчёт — на сервере (POST /api/cart/calculate).
(() => {
    'use strict';

    const { createApp, reactive, ref, computed, watch, onMounted } = Vue;

    const API = '/api';
    const STORAGE_KEY = 'cart-service:cart';
    const RECALC_DELAY_MS = 250;

    const money = new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 });

    // Запрос к API: разворачивает конверт {success, status, data}.
    async function request(path, options = {}) {
        const response = await fetch(API + path, {
            ...options,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...options.headers },
        });
        const body = await response.json().catch(() => null);

        if (!body) {
            throw new Error(`Сервер ответил ${response.status} без данных`);
        }

        return body;
    }

    function loadSaved() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY)) ?? {};
        } catch {
            return {};
        }
    }

    createApp({
        setup() {
            const saved = loadSaved();

            const products = ref([]);
            const settings = ref({ deliveryTypes: [], bonusThreshold: 0, registeredCustomerDiscountPercent: 0 });
            const loadError = ref('');

            const items = ref(Array.isArray(saved.items) ? saved.items : []);
            const deliveryType = ref(saved.deliveryType ?? 'standard');
            const registeredCustomer = ref(saved.registeredCustomer ?? false);
            const promoCode = ref(saved.promoCode ?? '');
            const promoInput = ref(saved.promoCode ?? '');
            const newItem = reactive({ productId: '', quantity: 1 });

            const result = ref(null);
            const errors = ref([]);
            const loading = ref(false);

            const productById = computed(() => Object.fromEntries(products.value.map((p) => [p.id, p])));

            // Товары в выпадающем списке сгруппированы по продавцу.
            const productGroups = computed(() => {
                const groups = new Map();
                for (const product of products.value) {
                    const id = product.legalEntity.id;
                    if (!groups.has(id)) {
                        groups.set(id, { id, name: product.legalEntity.name, products: [] });
                    }
                    groups.get(id).products.push(product);
                }
                return [...groups.values()];
            });

            const legalEntityNames = computed(() => Object.fromEntries(
                products.value.map((p) => [p.legalEntity.id, p.legalEntity.name]),
            ));

            const categoryNames = computed(() => Object.fromEntries(
                products.value.filter((p) => p.promotion).map((p) => [p.promotion.categoryId, p.promotion.categoryName]),
            ));

            const bonusReached = computed(() => result.value && result.value.totals.goods >= settings.value.bonusThreshold);
            const bonusProgress = computed(() => {
                if (!result.value || !settings.value.bonusThreshold) {
                    return 0;
                }
                return Math.min(100, (result.value.totals.goods / settings.value.bonusThreshold) * 100);
            });
            const deliveryCanBeFree = computed(
                () => settings.value.deliveryTypes.find((d) => d.type === deliveryType.value)?.canBeFree ?? false,
            );

            const rub = (value) => (value === undefined || value === null ? '' : `${money.format(value)} ₽`);
            const productName = (id) => productById.value[id]?.name ?? id;
            const legalEntityName = (id) => legalEntityNames.value[id] ?? id;
            const deliveryName = (type) => settings.value.deliveryTypes.find((d) => d.type === type)?.name ?? type;

            function discountLabel(discount) {
                switch (discount.type) {
                    case 'category_promotion':
                        return `Акция «${categoryNames.value[discount.source] ?? discount.source}»`;
                    case 'registered_customer':
                        return 'Покупатель';
                    case 'promo_code':
                        return `Промокод ${discount.source}`;
                    default:
                        return discount.type;
                }
            }

            // Ошибки позиций приходят с ключами вида items.1.quantity — подписываем их названием товара.
            function errorMessages(fieldErrors, sentItems) {
                return Object.entries(fieldErrors).flatMap(([field, messages]) => {
                    const index = field.match(/^items\.(\d+)/)?.[1];
                    const item = index === undefined ? null : sentItems[Number(index)];

                    return messages.map((message) => (item ? `${productName(item.productId)}: ${message}` : message));
                });
            }

            function addItem() {
                const quantity = Math.max(1, Math.trunc(Number(newItem.quantity) || 1));
                const existing = items.value.find((item) => item.productId === newItem.productId);

                if (existing) {
                    existing.quantity += quantity;
                } else {
                    items.value.push({ productId: newItem.productId, quantity });
                }

                newItem.productId = '';
                newItem.quantity = 1;
            }

            function removeItem(index) {
                items.value.splice(index, 1);
            }

            function applyPromo() {
                promoCode.value = promoInput.value;
            }

            function clearPromo() {
                promoCode.value = '';
                promoInput.value = '';
            }

            // Пересчёт: последовательные изменения склеиваются, ответ на устаревший запрос отбрасывается.
            let timer = null;
            let requestId = 0;

            function scheduleRecalc() {
                clearTimeout(timer);
                timer = setTimeout(recalc, RECALC_DELAY_MS);
            }

            async function recalc() {
                if (!items.value.length) {
                    result.value = null;
                    errors.value = [];
                    return;
                }

                const id = ++requestId;
                loading.value = true;

                try {
                    const body = await request('/cart/calculate', {
                        method: 'POST',
                        body: JSON.stringify({
                            items: items.value,
                            deliveryType: deliveryType.value,
                            registeredCustomer: registeredCustomer.value,
                            promoCode: promoCode.value || null,
                        }),
                    });

                    if (id !== requestId) {
                        return;
                    }

                    if (body.success) {
                        result.value = body.data;
                        errors.value = [];
                    } else {
                        errors.value = body.data.errors
                            ? errorMessages(body.data.errors, items.value)
                            : [body.data.message ?? `Ошибка ${body.status}`];
                    }
                } catch (e) {
                    if (id === requestId) {
                        errors.value = [`Не удалось связаться с сервером: ${e.message}`];
                    }
                } finally {
                    if (id === requestId) {
                        loading.value = false;
                    }
                }
            }

            watch([items, deliveryType, registeredCustomer, promoCode], () => {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({
                    items: items.value,
                    deliveryType: deliveryType.value,
                    registeredCustomer: registeredCustomer.value,
                    promoCode: promoCode.value,
                }));
                scheduleRecalc();
            }, { deep: true });

            onMounted(async () => {
                try {
                    const [productsBody, settingsBody] = await Promise.all([request('/products'), request('/settings')]);
                    products.value = productsBody.data;
                    settings.value = settingsBody.data;

                    // Товары из сохранённой корзины, которых больше нет в каталоге, убираем.
                    items.value = items.value.filter((item) => productById.value[item.productId]);
                    recalc();
                } catch (e) {
                    loadError.value = `Не удалось загрузить каталог: ${e.message}`;
                }
            });

            return {
                products, settings, loadError, items, deliveryType, registeredCustomer, promoCode, promoInput, newItem,
                result, errors, loading, productById, productGroups, bonusReached, bonusProgress, deliveryCanBeFree,
                rub, productName, legalEntityName, deliveryName, discountLabel,
                addItem, removeItem, applyPromo, clearPromo,
            };
        },
    }).mount('#app');
})();
