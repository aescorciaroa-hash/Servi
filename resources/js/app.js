// Punto de entrada del frontend: Alpine.js sobre las vistas Blade de Laravel.
import Alpine from 'alpinejs';

import registerStores from './servigo/stores';
import { siteHeader, locationSelector, cartDrawer, facturaCard, startInactivityLock } from './servigo/layout';
import chatBubble from './servigo/chat-bubble';
import promotionCheckout from './servigo/promotion-checkout';
import directory from './servigo/directory';
import businessAdBanner from './servigo/ad-banner';
import interactiveMap from './servigo/map';
import providerProfile, { productCard, availabilityManager, providerDashboard, orderPaymentReview } from './servigo/provider';
import registerBusiness from './servigo/register-business';
import chatView from './servigo/chat-view';
import deliveryPanel from './servigo/delivery';
import heroCarousel from './servigo/hero-carousel';
import { registerOfflineMode } from './servigo/offline';

window.Alpine = Alpine;

registerStores(Alpine);

Alpine.data('siteHeader', siteHeader);
Alpine.data('locationSelector', locationSelector);
Alpine.data('cartDrawer', cartDrawer);
Alpine.data('facturaCard', facturaCard);
Alpine.data('chatBubble', chatBubble);
Alpine.data('promotionCheckout', promotionCheckout);
Alpine.data('directory', directory);
Alpine.data('businessAdBanner', businessAdBanner);
Alpine.data('interactiveMap', interactiveMap);
Alpine.data('providerProfile', providerProfile);
Alpine.data('productCard', productCard);
Alpine.data('availabilityManager', availabilityManager);
Alpine.data('providerDashboard', providerDashboard);
Alpine.data('orderPaymentReview', orderPaymentReview);
Alpine.data('registerBusiness', registerBusiness);
Alpine.data('chatView', chatView);
Alpine.data('deliveryPanel', deliveryPanel);
Alpine.data('heroCarousel', heroCarousel);

Alpine.start();

startInactivityLock();

registerOfflineMode();
