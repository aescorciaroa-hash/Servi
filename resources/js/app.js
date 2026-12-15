// Punto de entrada del frontend: Alpine.js sobre las vistas Blade de Laravel.
import Alpine from 'alpinejs';

import registerStores from './servigo/stores';
import { siteHeader, locationSelector, startInactivityLock } from './servigo/layout';
import chatBubble from './servigo/chat-bubble';
import promotionCheckout from './servigo/promotion-checkout';
import directory from './servigo/directory';
import businessAdBanner from './servigo/ad-banner';
import interactiveMap from './servigo/map';
import providerProfile, { productCard, availabilityManager, providerDashboard } from './servigo/provider';
import chatView from './servigo/chat-view';
import walletRecharge from './servigo/wallet';
import paymentGateway from './servigo/payment-gateway';
import { registerContactDirective } from './servigo/contact';
import heroCarousel from './servigo/hero-carousel';
import schedulePicker from './servigo/schedule-picker';
import { registerOfflineMode } from './servigo/offline';

window.Alpine = Alpine;

registerStores(Alpine);
registerContactDirective(Alpine);

Alpine.data('siteHeader', siteHeader);
Alpine.data('locationSelector', locationSelector);
Alpine.data('chatBubble', chatBubble);
Alpine.data('promotionCheckout', promotionCheckout);
Alpine.data('directory', directory);
Alpine.data('businessAdBanner', businessAdBanner);
Alpine.data('interactiveMap', interactiveMap);
Alpine.data('providerProfile', providerProfile);
Alpine.data('productCard', productCard);
Alpine.data('availabilityManager', availabilityManager);
Alpine.data('providerDashboard', providerDashboard);
Alpine.data('chatView', chatView);
Alpine.data('walletRecharge', walletRecharge);
Alpine.data('paymentGateway', paymentGateway);
Alpine.data('heroCarousel', heroCarousel);
Alpine.data('schedulePicker', schedulePicker);

Alpine.start();

startInactivityLock();

registerOfflineMode();
